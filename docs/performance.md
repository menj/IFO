# Performance deployment and verification

Initial asset-delivery improvements shipped in 1.24.0. Version 1.26.4 addresses the subsequent document-latency finding from 15 December 2026 (629 ms server response, no text compression, estimated 68 KiB savings). These are single-report observations, not sitewide performance measurements.

## Deploy safely

1. Back up the database and files. Deploy to staging with the same plugins, server and theme settings as production.
2. Activate or update IFO, then visit the WordPress dashboard as an administrator. Responsive AVIF portrait and WebP logo variants are generated once per release in uploads/ifo-responsive-VERSION. WordPress must have GD or Imagick with AVIF and WebP support and writable uploads. Visitors never trigger resizing. Original images are retained.
3. If generation failed or files were removed, run:
   
       wp eval 'print_r( ifo_generate_responsive_assets() );'

   The expected widths are 480/768/1024 for portrait, 240/360 for cutout and 128/256/384 for logo. Inspect the output and verify the URLs return 200.
4. Regenerate missing image sizes for existing Media Library attachments from WP-CLI after taking a backup:

       wp media regenerate --only-missing --yes

   For a large library, use selected attachment IDs or run in batches. New imports generate these sizes automatically. No reimport of books or original text is necessary.
5. Check Appearance > IFO Options > Performance. Responsive images, minified CSS, stock homepage CSS and bundled hero preload are enabled by default. Font preload is optional and disabled by default. Disable individual optimisations if staging reveals a regression. The existing default biography link migrates on read; custom labels and URLs are preserved.
6. After CSS edits, run:

       node tools/minify-css.js
       node tools/minify-css.js --check

   Commit both source and generated CSS. The editor uses the readable source. The frontend falls back to the source if the minified file is missing. The smaller homepage bundle removes explicitly identified inner-page sections only, and is used exclusively when the stock homepage, header and footer templates are unmodified. Custom templates use the full bundle. Compare screenshots before enabling on production.

## Apache/cPanel

See apache-performance.conf.example for a conservative static asset policy. Have the host review before adding it above the WordPress block in the site's .htaccess, or apply equivalent virtual-host rules. Do not overwrite existing security, redirects, error handling or cache rules. HTTP/2 is a virtual-host/server setting (mod_http2 with supported TLS and MPM), not a theme option. Enable HTTP/3 only where supported.

Check actual response headers and negotiated protocol using curl with HTTP/2 support. Verify gzip/Brotli on HTML and CSS, appropriate cache headers on theme assets, and no public caching of authenticated, contact, preview, error or maintenance responses. Use server-level page caching with invalidation and exclusions, not unconditional caching of PHP output. Profile TTFB, PHP OPcache and database performance separately.

### Document response checklist (v1.26.4)

- In cPanel → Software → Optimize Website, select **Compress the specified MIME types**, use `text/html text/plain text/css text/javascript application/javascript application/json application/ld+json application/xml text/xml image/svg+xml`, then save. The interface requires mod_deflate. On LiteSpeed, nginx or another reverse proxy, have the host enable equivalent negotiated gzip/Brotli at the serving layer. Prefer the host's existing compression configuration over stacking competing filters.
- Test the final HTML document and representative CSS, JS and ARD JSON with GET (not HEAD alone). Use a curl build supporting the negotiated algorithms and HTTP/2:

      curl --http2 --compressed -sS -D - -o /dev/null -w 'HTTP %{http_version} | status %{http_code} | TTFB %{time_starttransfer}s | transferred %{size_download} bytes\n' https://ismailfaruqi.com/

  Expect status 200, a suitable `Content-Encoding` (e.g. gzip or br), correct `Vary: Accept-Encoding` handling, and HTTP/2 or HTTP/3 if supported. Repeat without `--compressed` to compare an identity response. The Chrome document-latency insight expects server response at or below 600 ms; curl TTFB additionally includes connection setup, so compare repeated measurements from the same location. Lighthouse is the final acceptance test.
- Ask the host to check PHP OPcache, database/object-cache performance and anonymous full-page cache HIT/MISS behaviour. Exclude signed contact forms, authenticated users, previews, search, errors, maintenance, REST and ARD responses as appropriate. Use explicit content-change invalidation; do not cache every PHP response or introduce PHP output-buffer compression in the theme.
- The theme now queues book-file detection and stalled-update recovery through an on-demand, throttled WordPress single cron event rather than scanning the catalogue on public document requests. Administrators can still check immediately by opening the dashboard or using Run update. On hosts with DISABLE_WP_CRON, ensure a real server cron runs WordPress due events (e.g. `wp cron event run --due-now` in the site directory). Full-page caches may also prevent visitor-triggered cron scheduling; dashboard checks/manual sync remain available. This is not a claim of measured latency savings.

## Tracking and ARD

Compare the two Google tag IDs in the report with Site Kit, analytics and tag-manager settings. Confirm pageviews are counted once, consent and AdSense continue to work, and no required scripts are removed. The theme cannot safely deduplicate tags inserted by independent plugins without knowing their configuration.

Since v1.26.3, IFO advertises a genuine read-only JSON resource catalogue, not an MCP server or autonomous agent. Check both /.well-known/ard.json and /?ifo_ard=1, the rel="ard" discovery link and the upstream ARD v0.91 validator. Respect site visibility and keep protected/unlisted resources excluded. Disable ARD in IFO Options if the resource catalogue is not wanted.

## Acceptance checklist

- Compare mobile and desktop screenshots of the homepage, books, chapters, archives, Arabic content, footer, navigation, contact form, login and editor. Check smoke and cutout portraits and custom uploaded logos/portraits.
- Inspect srcset, sizes, currentSrc, intrinsic dimensions and network status on mobile and desktop. Ensure no duplicate font/image requests and that the main portrait is not lazy-loaded.
- Confirm all scholarly text, translations, author credits, links, schema, canonical URLs and Rank Math integration are unchanged.
- Run PHP lint, PHPCS, JavaScript syntax checks and the disposable WordPress smoke test. Run at least three mobile and desktop Lighthouse measurements on staging and compare medians after cold and warm loads. Target mobile performance 90+, LCP <= 2.5s and SEO 100, without claiming these before measurement.
