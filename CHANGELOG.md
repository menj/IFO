# Changelog

## 1.12.1 — 2026-12-08

### Fixed
- *The Ethics of Reason and the Ethics of Life* checked against a scan of al-Faruqi's original typescript (Indiana University Libraries); the text had come from a retyped PDF. Where the two differ, the typescript now decides:
  - Quotations had been brought into line with the works quoted, chiefly the King James Bible ("pray to thy Father", "give to the poor", "do mortify", "ye mete"); they are back to what al-Faruqi typed. A clause supplied from the Bible that the typescript does not have ("to confound the wise; and God hath chosen the weak things of the world") is removed.
  - Other repairs the typescript contradicts are undone (e.g. "maintained", not "asserted"; "North or East"; "relaxation of the limits"; "I will repay thus saith the lord"; "whom it can be thankful").
  - Words the retyped PDF dropped or changed are restored ("Oh, no!", "until", "real", "had joined"), with the handwritten corrections in the typescript ("as it does seem", "all these things").
  - "immates" and "SABACHTANI" are listed as misspellings in the typescript itself. The new readings are in `tools/ethics_of_reason/fixes11.py` and `tools/sources/fixes.json`.

## 1.12.0 — 2026-12-08

### Added
- Stanley Brice Frost’s Foreword to *Christian Ethics* (1967) as an article of its own, credited to him as guest author, from the scan of the book (pp. v–vi). It is not part of al-Faruqi’s text, so the book itself leaves it out. The repairs and the one printed misspelling (“befel”) are listed in `tools/sources/fixes.json`, and the unrepaired reading is in `tools/sources/`.
- Hendrik Kraemer’s Preface to *Christian Ethics* likewise becomes an article of its own, credited to him, and leaves the book. The book’s chapter files are renumbered from `01-acknowledgements.md`; their entries in `tools/sources/fixes.json` and `tools/christian_ethics/manual_text.json` follow, and the Preface’s repairs are listed under the article.
- `tools/make_seed.py`: an article added through `posts_add` can carry author meta (a guest author).

### Changed
- The *Christian Ethics* book page says the book is now given in full and links to the Foreword and the Preface.
- A site that already has the book keeps its Preface chapter page; delete it by hand, or start from a fresh install.

### Fixed
- *Christian Ethics*: French and German accents the OCR had lost or misread are restored from the scan (*d’être* for *d’étre* in eleven places, *Brontë’s*, *grossièreté*, *Händel*, *Rivière*, *Willkür*, *d’Étude*), and the printed *Vergegewärtigung* is corrected. The book prints its Arabic terms without marks, so it has none to restore.

## 1.11.0 — 2026-12-08

### Added
- *The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung* (Islamabad: National Hijra Council, 1985) in full, from a scan of the first edition: its three chapters, with the run-in headings of the second set apart as sections, and the 31 endnotes at the end of the chapter that refers to them. The book page gets an introduction and the cover.
  - The scan's own text layer was merged word by word with a second reading by Tesseract, and every doubtful word checked against the page images. Each repair is listed in `tools/sources/fixes.json`, with the misspellings of the printed book listed apart.
  - `tools/hijrah/` holds the scripts, and `tools/sources/the-hijrah/` the unrepaired text.

### Changed
- The transliteration marks printed in *Al Tawhid*, *Islam and the Problem of Israel* and *The Hijrah* (macrons and dots below, as in *Qur’ān*, *Muḥammad*, *ṣalāt*) are restored. The OCR had dropped them. Each is taken from the scan, not supplied from elsewhere, and each change is listed in `tools/sources/fixes.json` under keys ending in “(transliteration)”. `tools/diacritics/` holds the scripts.

## 1.10.0 — 2026-12-07

### Added
- *Islam and the Problem of Israel* (London: Islamic Council of Europe, 1980) in full, from the scan of the 2003 edition (Kuala Lumpur: The Other Press): all ten chapters, with their lettered and numbered sections and the book’s one footnote. Chapters IX, *Islam and Judaism*, and X, *Islam and Zionism*, are new to the site. Chapters I–VIII replace the text carried over from the old site, which had lost about three hundred words of Chapter IV and many characters elsewhere.
  - The scan’s own OCR was checked against a second reading with Tesseract and against the old site’s text, with the page images deciding. Each repair is listed in `tools/sources/fixes.json`, with the misspellings of the printed book listed apart.
  - `tools/problem_of_israel/` holds the scripts, and `tools/sources/islam-and-the-problem-of-israel/` the unrepaired text.
  - Chapter titles follow the book’s contents: *Aperçu of Jewish History…*, *The Emancipation and Its Aftermath*, *Zionism: The European Jew’s Counsel of Despair*.
  - The book page gets an introduction and the cover of the 2003 edition.

### Fixed
- Chapters created by the content seed can now be replaced by their book file. The seed marks the chapters it writes, and a chapter seeded before this release counts as unedited while its modified date is still the seed’s. A chapter edited on the site is still kept unless “Also replace chapters edited on the site” is ticked.
- The covers of *On Arabism*, *On Justifying the Good* and *The Ethics of Reason and the Ethics of Life* were missing from the seed’s media list, so a new site created those books without their covers.

## 1.9.0 — 2026-12-07

### Added
- *The Ethics of Reason and the Ethics of Life (Kantian and Nietzschean Ethics)*, al-Faruqi's M.A. thesis (Indiana University, May 1949), in full: the list of abbreviations and the two parts on Kant and on Nietzsche, with their 87 footnotes, and the title page as cover.
  - The PDF is a retyping of the typescript with many misreadings. 748 repairs restore the text from the context and from the works it quotes; each is listed in `tools/sources/fixes.json`, with the misspellings of the thesis itself listed apart. A few passages that cannot be restored with certainty are left as they are.
  - `tools/ethics_of_reason/` holds the scripts, and `tools/sources/the-ethics-of-reason-and-the-ethics-of-life/` the unrepaired text.

## 1.8.0 — 2026-12-07

### Added
- Structured data (schema.org JSON-LD) on every page, in one connected `@graph`:
  - Organization (name, logo, public email and phone from the footer) and WebSite (with a site-search SearchAction).
  - The page itself:
    - WebPage on the front page, posts and pages.
    - CollectionPage on archives and /books/.
    - SearchResultsPage on search results.
    - ContactPage wherever the contact form appears.
    - ItemPage on books and chapters.
  - A BreadcrumbList for every page except the front page.
  - Article for posts. It carries the guest author; posts from the old site without one are credited to the site. It also carries categories, tags, image and word count.
  - Book and Chapter for books:
    - Authors as separate Person entities. Isma'il and Lois Lamya' al-Faruqi each keep one identity across the site.
    - Subtitle, year, publisher, ISBN, cover, summary.
    - The PDF as a MediaObject.
    - The chapters in order.
  - An ItemList of what an archive, the blog or search results list.
  - A VideoObject for the front-page video and for featured videos saved by the old Newspaper theme.
  - A Person for the hero (name, Arabic name, portrait, introduction).
- Rank Math: while its Schema module is on, Rank Math owns the site, page, article and breadcrumb entities. The theme only adds Book, Chapter, ItemList, VideoObject and the hero Person to Rank Math's own graph, through `rank_math/json_ld`. It links them to Rank Math's page entity, fills that page's `mainEntity` or `about` only where Rank Math left them empty, and never replaces anything Rank Math outputs. A Book or Chapter set up in Rank Math takes precedence over the theme's. With Yoast, AIOSEO or SEOPress the theme prints only those same theme-only entities.
- IFO Options → Structured Data: an on/off switch, and a note saying which mode is in use.

### Changed
- Book and Chapter data moves from `inc/books.php` to `inc/schema.php`. It is now part of the page graph and has more fields. The `ifo_book_schema` filter still switches it off.
- The opening-paragraph summary used for book meta descriptions is now `ifo_text_summary()`, shared with the structured data. The old theme's video lookup is now `ifo_legacy_video_url()`.

## 1.7.1 — 2026-12-07

### Security
- Book structured data (JSON-LD): `<`, `>` and `&` in titles and book fields are now escaped, so a title cannot close the `<script>` element it is printed in.
- Featured video from the old theme (`td_post_video`): stored data is decoded without creating PHP objects (no object injection through post meta).
- Book files: the automatic import check on admin pages now runs only for users who can manage theme options. Before, logged-out requests to `admin-post.php` could also start it.
- IFO Options: the tab named in the page address is checked before it is used as a selector.

## 1.7.0 — 2026-12-07

### Added
- *On Justifying the Good* (Ph.D. dissertation, Indiana University, 1952): the full text of all ten sections (Abstract, Preface, Chapters I–VII and the Bibliography), with their 330 footnotes, taken from the microfilmed typescript. The microfilm vendor's line at the foot of every page is left out. The author's handwritten corrections on the typescript are followed. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/on-justifying-the-good/`. Misspellings typed in the dissertation itself are corrected too (spelling only), and listed apart. The footnotes are numbered page by page in the typescript and through each chapter on the site. The two-column bibliography is transcribed from the page images.
- The book's entry in the content seed (`on-justifying-the-good`, with its title page as the cover), so the importer creates its page.
- `tools/justifying_good/`: the OCR conversion and repair scripts for the typescript (footnote rule, raised note numbers, underlining read as italics, the PDF's own text layer as a second reading), with the section headings and the corrections checked against the page images.

### Changed
- Book files: a numbered list starts at the number of its first item, so a list item set apart as its own paragraph ("2. …") keeps its printed number instead of restarting at 1. This also corrects the numbered sections in *Al Tawhid* (chapters X, XIII and XV) and *Christian Ethics*.
- Book files: in Markdown, a line ending in two spaces keeps its line break (used for the bibliography and the formula legends).
- The book converter version is raised, so existing chapters are rendered again with these rules.

## 1.6.0 — 2026-12-07

### Added
- *On Arabism: ‘Urubah and Religion* (Djambatan, 1962): the full text of all eight sections (Acknowledgement, Preface, Chapters One to Six), with their 656 notes, taken from the scanned PDF. The Arabic script is left out. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/on-arabism/`. Misspellings printed in the book itself are corrected too (spelling only), and listed apart. Chapter Four prints notes 53–57 twice; the site numbers its notes in sequence, so its notes from the second run on are five higher than in print (said on the book's page). Three printed notes with no marker in the text (Chapter Three, note 117; Chapter Five, notes 10 and 11) are listed without a link back.
- The book's entry in the content seed (`on-arabism`, with its title page as the cover), so the importer creates its page.
- `tools/on_arabism/`: the page splitting, OCR conversion and repair scripts, with the section headings and the corrections checked against the page images.

### Changed
- Book files: `#####` and `######` headings give h5 and h6 (they were capped at h4), for the deeply divided chapters of *On Arabism*.

## 1.5.1 — 2026-12-06

### Changed
- *Christian Ethics*: the misspellings printed in the book ("Chirstianity", "Isreal", "Rienhold" and about ninety more) are corrected, spelling only, and a further seventeen OCR slips are repaired ("te freedom", "brute foree", "New Y ork", and the Introduction's note 2, "Wid: 21.", which the page prints as "Ibid., 2:1."). Both are listed in `tools/sources/fixes.json`, the misspellings apart.
- *Al Tawhid*, chapter XI: the misnumbered heading "IV. Ethics of Consumption" is corrected to V, as in the book's contents.
- `AGENTS.md`: printed misspellings and misnumbered headings are corrected from now on; wording and grammar stay as published.

### Added
- *Al Tawhid: Its Implications for Thought and Life*: the full text of the second edition (1992), all seventeen sections (Introduction to the Second Edition, Preface, Chapters I–XIII, References, Glossary of Terms of Foreign Origin), with their 393 notes, taken from the scanned PDF. The Arabic of the Quranic verses in the notes is left out; their English renderings and references are kept. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/al-tawhid/`. Misspellings printed in the book itself are corrected too (spelling only), and listed apart.
- The book's entry in the content seed (`al-tawhid`, with its cover), so the importer creates its page.
- `tools/al_tawhid/`: the OCR conversion and repair scripts, including the removal of the Arabic lines from the page images, with the manual corrections checked against the page images.

## 1.5.0 — 2026-12-06

### Added
- Book files import automatically: the book folders are checked every hour (WP-Cron) and on admin visits, so new or changed chapter files, including those shipped in a theme update, are imported in the background. A book whose page is missing is first created from the content seed, with its cover. Chapters edited on the site are never replaced. Switch: IFO Options → Content → Import automatically (on by default).
- The Content tab says whether the last book import was manual or automatic.

## 1.4.1 — 2026-12-06

### Added
- *Christian Ethics* (1967): the full text of all eleven sections (Preface, Acknowledgements, Introduction, Chapters I–VII, Epilogue), with their notes, taken from the scanned PDF. OCR repairs are listed in `tools/sources/fixes.json`; the unrepaired OCR output is in `tools/sources/christian-ethics/`.
- `tools/christian_ethics/`: the OCR conversion and repair scripts, with the manual corrections checked against the page images.

### Changed
- Book files: footnotes are numbered in the order they are given, as printed, and a note that the text never refers to is listed without a link back (it was dropped before). Existing chapters re-render on the next import.

## 1.4.0 — 2026-12-05

### Added
- Book files importer: chapters from Markdown, plain-text or HTML files in `wp-content/uploads/ifo-books/<book>/` or the theme's `content/books/<book>/`, ordered by a `book.json` with parts, labels and PDF start pages. Footnotes with `[^n]`; headings, quotations, emphasis, links and lists; wording left untouched.
- Duplicate prevention: chapters matched by book and slug; file hash stored; unchanged files skipped; chapters edited on the site kept unless forced; converter version re-renders when the converter changes.
- Runs on theme activation and from IFO Options → Content, which shows each chapter's state.
- Contents of books with a `book.json` follow its parts and order; chapters without text yet link to their page in the PDF.
- Chapter pages link to their page in the original scan.
- Meta description for books and chapters when no SEO plugin is active.
- *Christian Ethics*: `book.json` with all eleven sections of the 1967 table of contents and their PDF pages, ready for the text files.

## 1.3.0 — 2026-12-05

### Added
- Restored 2024 texts: *Toward Islamic English*, Chapter I "What Is Islamic English?"; *Islam and the Problem of Israel*, Chapter VIII "Zionism as Politics" and the 2024 Chapter VII (with footnotes and tags); article "A Comparison of the Islamic and Christian Approaches to Hebrew Scripture"; the 2024 Contact page with FAQ.
- *Christian Ethics* (1967) as a book with cover, details, and contents linked to the pages of the scanned PDF at `/wp-content/pdf/books/`.
- Book field "PDF of the book" with a "Read the book (PDF)" button; the shelf marks books available as PDF.
- IFO Contact Form block: name, email, subject, optional message; emailed (Reply-To the sender), never stored; trap field, signed time token (cache-safe) and 5-per-hour limit. Recipient and thank-you text under IFO Options → Footer.
- Tags on books and chapters.
- Styles for footnotes, source notes, FAQ (details) and PDF contents.

### Notes
- Characters lost when the 2024 texts were copied (Arabic honorifics, transliteration marks) are restored; every repair is listed in `tools/sources/fixes.json`. Qur'an references link to corpus.quran.com; Bible references link to thebible.exposed.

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
