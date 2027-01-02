# Single source of truth

Where each kind of information lives, and which copy wins. If you change something, change it at its source. Every other copy is generated from that source or follows it.

| What | Source of truth | Derived / follows |
|---|---|---|
| Book text (chapters) | `content/books/<book>/NN-<slug>.json` (UTF-8 `{format, content}`); English translations in `NN-<slug>.en.json` | The `ifo_book` chapter posts. The book update (`inc/book-update.php`) republishes them whenever the files change. |
| Book contents, labels, parts, PDF pages | `content/books/<book>/book.json` | The chapter order and labels on the site |
| Book publication details (subtitle, year, publisher, ISBN) | `ifo_book_publication()` in `inc/books.php` | It overrides the post meta of the same name; `content/seed.json` and `tools/seed_overrides.json` are kept matching |
| Book synopsis and "Note on the text" | `tools/content/<book>/contents.html` | The `books[].content` field in `content/seed.json` |
| Articles, reviews, notices, pages | `tools/seed_overrides.json` + `tools/content/` → `content/seed.json` (built by `tools/make_seed.py`) | Imported posts. Once a post is imported, edits made in WordPress win: the import skips items that already exist. |
| Images that ship with the content | `content/media/` + `tools/media.json` (alt text, caption/credit, source page, old names) | The `media` list in `content/seed.json`, and Media Library attachments |
| Pull quotes | `content/pullquotes.json` | Read on display, never stored in posts. Page options (`_ifo_pullquote`) override it. The smoke test checks every line against its text |
| Featured images | the `featured` field of each item in `content/seed.json` | Set on import, and once on existing sites (`ifo_featured_backfill`). Chapters fall back to the book cover and articles to `assets/img/default-featured.webp` (`inc/featured-fallback.php`). An image set by hand wins. |
| Repairs to source texts | `tools/sources/fixes.json` (OCR repairs; printed misspellings under keys ending “(printed misspellings)”) | — |
| Theme settings | the `ifo_options` option, edited under Appearance → IFO Options (tabs) | Colour-scheme custom properties printed inline |
| Feature defaults | `inc/feature-options.php` | — |
| Redirects | Rank Math → Redirections. The theme makes none. The standing list is in `inc/rank-math-redirects.php` (added once, `ifo_rm_redirects`) and is documented in `errors/rank-math-redirects.md` | — |
| Category base stripping | Rank Math's “Strip Category Base” | `ifo_strip_category_base()` reads it |
| Theses (`/theses/`) | `ifo_book_kind()` (inc/books.php): a kind containing “thesis” | `inc/theses.php` (addresses, shelf, nav) |
| Styles / scripts | `css/` and `js/`, enqueued from PHP | Inline output is limited to generated data |
| Release version | `style.css` (Version) = `readme.txt` (Stable tag) = the top heading of `CHANGELOG.md` | The zip name |
| Rules for contributors and AI assistants | `AGENTS.md` | `CLAUDE.md` includes it |
| Rank Math focus keywords | `content/seo.json` (written into Rank Math by `inc/seo.php`) |
| Related reading (books ↔ articles) | `content/related.json` (shown by `inc/related.php`) |
| Bible reference links | `inc/scripture-links.php` (book names and chapter counts); the address is the `bx_base` option |

All deployable seeded textual content is JSON. Editorial inputs in `tools/` are never imported directly. Manifest-managed chapters take priority over historical copies in `content/seed.json`; the latter remain for comparing existing imported posts. The chapter importer never silently falls back from an unmigrated custom upload override to bundled text.

The front page quotations are in `content/quotations.json`: sentences copied word for word from al Faruqi's own works on the site (`text`, with *asterisks* around the highlighted words, `work`, `path`). Only his own view, never a position he reports or another speaker's words; the smoke test checks each against its source.

The restored header quotation and biography timeline use `content/biography.json` as the canonical editorial record. Preserve historical wording, include source references for dated events (where a source supports only part of an entry, put its key in brackets, such as `[cv]`, straight after those words in the description), write the sources in MLA style in alphabetical order (`*italics*`, `{linked title}`), and keep the saved biography intact. Photographs are listed there too (`photo` on an event, one record or a list, `photos` for the Gallery below the timeline, the first one shown large), with their files in `assets/img/biography/`; captions state only what the source or the owner confirms. Historical source discrepancies are recorded in the JSON editorial note.

The bibliography's editorial HTML is `tools/content/pages/bibliography.html`, referenced by `tools/seed_overrides.json` and bundled in `content/seed.json`. Source rows, the historical page, category coverage and discrepancies are retained in `tools/sources/bibliography/`. `inc/bibliography.php` upgrades only the exact previous seed; manually edited pages remain authoritative unless a bibliography-only update is approved.
