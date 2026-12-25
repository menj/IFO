# Upgrading

## Updating the theme on a site

1. Build the zip from the repository root (see `README.md` → Packaging), or download it from the release.
2. In WordPress, go to Appearance → Themes → Add New → Upload Theme and upload the zip. When asked, choose **Replace current with uploaded**.
3. Open the dashboard once as an administrator. On that first visit the theme finishes its own upgrade:
   - **Books:** the book update publishes any changed book files, with a progress indicator.
   - **Addresses:** the address rules are rebuilt (`ifo_flush_rewrites`), for example for `/theses/`.
   - **Featured images:** articles imported before they had images get them (once). The default image is added to the Media Library.
   - **Rank Math:** if Rank Math and its Redirections module are active, the standing redirects are added (once), and Auto Post Redirect and Strip Category Base are turned on.
4. Clear any page cache (host cache, CDN, caching plugin).

Your content, settings (Appearance → IFO Options) and Media Library are never overwritten. The seed import skips anything that already exists.

## Things to know when upgrading from earlier versions

- **v1.26.5 — Categorised bibliography:** Visit the dashboard after deployment. If the existing bibliography matches the previous seed exactly, the new edition replaces only that page's content. If the page has local changes, review it under Appearance → IFO Options → Content → Bibliography and explicitly approve the targeted update. The previous content is backed up in a protected post meta field and ordinary revisions when enabled. Do not enable the global replace-existing seed option merely to update this page.

- **v1.25.0 — JSON chapter migration:** The bundled chapters and translations are now JSON, and the Content tab is a full-width catalogue dashboard. Existing imported posts are recognized by their previous hashes without republishing matching text. Older saved reports are hidden unless they match the current revision. Use Run update and refresh the dashboard for the current report. If you have custom legacy chapter files in uploads, back up that folder and run `python3 tools/json_chapters.py --migrate /path/to/wp-content/uploads/ifo-books` before syncing; verify the generated JSON. Unconverted custom overrides are blocked, not overwritten. Old files left by an in-place FTP deployment are ignored in the theme's bundled content folder; prefer a clean theme replacement.

- **Redirects are now Rank Math's job.** The theme no longer makes any redirect. This affects:
  - Journal/News → In The Press
  - `/category/` stripping
  - the old-slug guesser
  - `?s=` → pretty search
  - the rules in the `.htaccess` snippet

  Install Rank Math and turn on its Redirections module. The theme then adds its list automatically. The “Redirect Journal and News” and “Strip category base” options are gone. If you copied the old `.htaccess` snippet into your server config, remove its legacy rules.
- **Theses** moved from `/books/<thesis>/` to `/theses/<thesis>/`. No redirect is added. If you want one, add it in Rank Math.
- **`?author=N`** now returns a 404 instead of redirecting.
- **Image formats.** Theme images are now AVIF (photographs) and WEBP (graphics). A child theme or custom CSS that pointed at the old `.png` or `.webp` names in `assets/img/` must be updated. `site-icon.png` and `screenshot.jpg` are unchanged.
- **Pull quotes** are on by default for articles and chapters. To change that, go to Appearance → IFO Options; for one page, use Page options.
- **End mark** is on by default and shows the engraved portrait. To change it, go to Appearance → IFO Options.

## Forcing a step to run again

Each one-off upgrade step records that it has run in an option. Delete that option (for example with WP-CLI, `wp option delete <name>`), then open the dashboard again:

| Option | Step |
|---|---|
| `ifo_featured_backfill` | Give imported articles their featured images |
| `ifo_default_featured` | Re-add the default featured image |
| `ifo_rm_redirects` | Re-add the Rank Math redirects |
| `ifo_thesis_rules`, `ifo_taxonomy_v2`, `ifo_rm_seo` | Rebuild the address rules for `/theses/` |
