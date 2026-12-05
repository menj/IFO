# Changelog

## 1.2.0 — 2026-12-05

### Added
- Books section (`ifo_book`, hierarchical): books with cover, author, year, publisher, ISBN and source note; chapters as children with a label and order. Book page with details, "Begin reading" and contents; chapter page with breadcrumb, label, featured image and previous/contents/next links; `/books/` shelf. Book and Chapter structured data.
- 2024 addresses: `/%category%/%postname%/` on activation (when permalinks are plain); categories without the `/category/` base (skipped while Rank Math strips it); `/category/x/` → `/x/` redirects; 404 fallback to a post, page or chapter with that current or former slug.
- Seed: categories assigned (Articles 15, Journal 6, Obituary 4, Reviews 4); *Islam and the Problem of Israel* (1980) as a book with chapters I–VII; "The Essence of Islamic Civilization" at its 2024 slug; former slugs kept for redirects. `tools/seed_overrides.json` holds these choices.
- Works grid links only items that exist; the rest show as text until restored.

### Changed
- Front-page, header and footer defaults now carry the 2024 site's wording: header quote, hero introduction, "Al-Faruqi's Works & Tribute" with the six 2024 items, "Every Muslim is a Scientist", search band and footer About text.
- Menus follow the 2024 order: Home, Journal, Articles, Books, Reviews, Obituary; footer "Site Menu" and "Explore".
- News → Journal redirect now covers `/news/…` as well as `/category/news/…`, including posts.
- The Books category is gone; books live in the Books section.
- Footer email no longer has a default.
- Video text is shown full width when no video link is set.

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
