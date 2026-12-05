# Changelog

## 1.1.0 — 2026-12-05

### Added
- Content seed: `content/seed.json` (7 pages, 36 posts, 5 categories) and `content/media/` (16 web-sized images from the uploads backup).
- Automatic import on theme activation, plus IFO Options → Content tab with status, switch and manual import (optional overwrite).
- Image links in imported content are pointed at the restored files; resized-copy links keep their display size; featured images are set.
- IFO Post Author block: shows the guest author (Custom Guest Authors fields) or the WordPress author; nothing for restored posts without one. Used in the post byline.
- Pretty permalinks (`/%postname%/`) on activation when permalinks are plain.

### Changed
- WordPress's untouched "Hello world!" post and "Sample Page" are trashed on activation; a draft page with a seed slug is replaced.

## 1.0.0 — 2026-12-05

First release, rebuilt from the 2024 design file as a Twenty Twenty-Five child theme (the earlier Newspaper 7 build was lost).

### Added
- Header with gold-edged pennant emblem, header quote and pill menu over colour-adaptive light streaks.
- Front page sections as server-rendered blocks: Hero, Works Grid, Video Feature, Search Band.
- Footer with two menus, About column (email obfuscated) and round emblem.
- Archive, search and blog templates with an excerpt list; single post template with a date and category byline.
- Appearance → IFO Options with tabs: General, Front Page, Footer, Colours, Security, Legacy Content.
- Four colour schemes (Classic navy and gold, Emerald, Maroon, Graphite) plus custom colours, driven by CSS custom properties that also override the editor palette.
- Girih pattern panels, gold chain borders and header lights drawn as masks, so they follow the colour scheme.
- Click-to-load YouTube player (youtube-nocookie.com, nothing loads before play).
- Security switches, all on by default: application passwords off, XML-RPC off, generator tag hidden, file editors off, username discovery blocked.
- Clean-up of leftover Newspaper / WPBakery shortcodes and Newspaper featured-video meta.
- 301 redirect from /category/news/ to /category/journal/ (News renamed Journal).
- Self-hosted fonts: Montserrat, Marcellus, Reem Kufi, Amiri.
