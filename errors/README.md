# Error and maintenance pages

Static pages for the server, not part of the WordPress theme proper: they have to work when PHP, WordPress or the database do not. Upload this folder to `public_html/errors/` and add `htaccess-snippet.txt` to `public_html/.htaccess`.

| File | Used for |
|---|---|
| `403.html` | Access denied |
| `404.html` | Fallback if WordPress cannot render its own 404 (the theme's `templates/404.html` is the normal one) |
| `500.html` | Internal server error |
| `502.html`, `503.html`, `504.html` | Bad gateway, unavailable, timeout |
| `maintenance.html` | Planned maintenance (HTTP 503 with `Retry-After`) |
| `errors.css`, `logo.webp` | Shared styles (the theme's classic navy and gold) and the emblem |

Every page is `noindex`, has no scripts, and loads only `errors.css`, `logo.webp` and, optionally, the Marcellus font from the theme folder, and the pages read fine without them.

## What the logs showed

From the December 2026 access, error and security logs:

- **A three-day outage.** From 4 December, 6,087 of about 11,600 HTTPS requests to the main site got a generic 500 (the host's default page), including `/robots.txt`, `/favicon.ico`, feeds and oEmbed. The PHP error log gives the cause: `wp-content/plugins/wp-perf-shield/wp-perf-shield.php` has a **merge-conflict marker (`<<`) on line 21**, a parse error on every request, and WP-Optimize then fatals in its shutdown handler (`is_user_logged_in()` undefined). The same parse error is in the older `error_log` from 4 October. The errors were still being logged on 8 December. This is why `500.html` is plain static HTML with no dependencies.
- **The outage is five weeks long, not three days.** The November and December access logs (31 October to 4 December 2026, 222,603 HTTPS requests) show 84,961 responses of 500, every day of the period, 80,620 of them the same 2,704-byte page; the home page alone returned 500 to 40,022 requests. Only 10,410 requests got 200, most of them the static PDFs, which do not pass through PHP. The PHP error log of 16–17 October has the same two errors, 3,547 parse errors from `wp-perf-shield` and 2,980 WP-Optimize fatals, so the site has been down since mid-October. **No error in any log comes from this theme**: the only `themes/ifo/` requests are for images of the old theme (`images/logo.jpg`, `avatar.jpg`, `logo2.jpg`), hot-linked from other sites; redirect them to the current logo in Rank Math (see `rank-math-redirects.md`). Fix on the server: delete `wp-content/plugins/wp-perf-shield/` (or remove the conflict markers), then deactivate WP-Optimize's unused-CSS option or the plugin.
- **Likely compromise, to be checked first.** The older `error_log` shows `wp-content/plugins/wishlistbuilder/xokybu.php` running `eval()`'d code (August), a typical backdoor pattern. `wp-admin/includes/schema.php` is missing from the WordPress core files, which breaks `wp core update`. The security log shows plugins (Wordfence, td-composer, broken-link-checker) auto-deleted in April. Treat the site as compromised until the files are verified against clean copies, and rotate the passwords and keys.
- **Automated clients, not visitors.** 2,809 requests got 403 (mostly Google Apps Script and ChatGPT-User fetching `/`), 1,660 got 401, and scanners probing `.env`, `.git`, `wp-config.php` and PHP shells produced most of the 399 404s. So the 403 and 404 pages say nothing about the server, the path or the reason.
- **Real visitors' 404s** were few: `/bibliography/` (during the outage), `/%20biography.html`, `/kontakt`, `/impressum`, `/contactus`. The 404 page offers search and the main sections, and the biography address is redirected in Rank Math (see `rank-math-redirects.md`).
- 12 502s, 5 timeouts (408) and 108 400s (mostly `autodiscover.xml`) were seen; the 502/504 pages cover the first two.
- The staging site gets only 404s, all scanner traffic.

## Maintenance mode

`touch public_html/maintenance.flag` turns it on and removing the file turns it off. Edit the allowed address in the snippet first so you can still reach the site.

## Checking after upload

```bash
curl -sI https://ismailfaruqi.com/errors/500.html
curl -sI https://ismailfaruqi.com/no-such-page/   # 404 from WordPress
```

With `maintenance.flag` present, `curl -sI https://ismailfaruqi.com/` should show `HTTP/2 503` and `Retry-After: 3600`. The snippet is untested on the live server (no Apache here), so confirm those headers before relying on it.
