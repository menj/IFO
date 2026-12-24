=== Ismail Faruqi Online ===
Contributors: menj
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.4
Stable tag: 1.27.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Child theme of Twenty Twenty-Five for ismailfaruqi.com, built from the 2024 design file (ifo-2024.psd).

== Installation ==

1. Make sure Twenty Twenty-Five is installed (it does not need to be active).
2. Upload the current ifo theme ZIP under Appearance → Themes → Add New → Upload Theme, then activate it.
3. Activation imports the site content from content/seed.json (see below) and, if permalinks are plain, sets the 2024 structure /%category%/%postname%/.
4. Go to Appearance → IFO Options to set the front-page text, images and colours, and add the YouTube link for the video section.

== Performance ==

Appearance → IFO Options → Performance controls responsive images, minified styles, the stock homepage stylesheet and resource preloading. Small variants of the bundled images are generated once after an administrator visits the dashboard. Regenerate missing sizes for existing media via WP-CLI. See docs/performance.md for server configuration and staging verification.

== Page navigation ==

The built-in WP TOC generates one table of contents for pages with at least two matching headings. Use [wp_toc] for explicit placement. The Reading Tools panel controls the heading levels and appearance. The minimum for posts and books is separate. Page options can disable automatic placement on an individual page.

== Addresses ==

As on the 2024 site: posts at /articles/<post>/, /in-the-press/<post>/ …; categories at /articles/, /reviews/, /in-the-press/, /obituary/ (no /category/ base: Rank Math's "Strip Category Base" removes it, and the theme turns that on); books at /books/<book>/<chapter>/; the two theses at /theses/<thesis>/<chapter>/, with their own shelf at /theses/.
The theme makes no redirects itself. All redirects run through Rank Math: see "Redirects" below.

== Books ==

Books is its own section in wp-admin. A top-level item is a book (cover = featured image; author, year, publisher, ISBN and a source note in the "Book and chapter details" box). An item with a book chosen as Parent is a chapter; set its order under Page Attributes and its label (e.g. "Chapter VII") in the details box.
A book can also carry a PDF ("PDF of the book" field), which adds a "Read the book (PDF)" button.
Book pages show the cover, details, a "Begin reading" button and the contents; chapter pages show the book link, label, previous/next chapter and a link back to the contents. Book and Chapter structured data is added to both. /books/ lists all books; the Master's and Ph.D. theses are listed at /theses/ instead. A book page shows the synopsis first, then any "Note on the text" (edition, transliteration), set apart in a smaller face. Publication year, publisher, subtitle and ISBN follow the bibliography in ifo_book_publication() (inc/books.php). Drop caps appear only in articles and chapters.

== Structured data ==

Every page carries schema.org data as one JSON-LD graph: Organization and WebSite (with a site-search SearchAction); the page itself (WebPage, CollectionPage for archives and /books/, SearchResultsPage, ContactPage where the contact form is, ItemPage for books and chapters); a BreadcrumbList; and what the page is about: Article for posts (guest author, categories, tags), Book and Chapter for books (authors, year, publisher, ISBN, cover, PDF, chapters in order), an ItemList of what an archive lists, a VideoObject for the front-page video and for videos saved by the old theme, and a Person for the hero.

With Rank Math's Schema module on, Rank Math describes the site, the pages, articles and breadcrumbs, and the theme adds to Rank Math's own graph only what Rank Math does not produce: Book, Chapter, ItemList, VideoObject and the hero Person. It never replaces Rank Math's entities; it fills a page's mainEntity or about only when Rank Math left them empty, and a Book or Chapter set up in Rank Math wins over the theme's. Set the Schema Type of Books to "None" under Rank Math → Titles & Meta → Books, so books are not also described as articles. With Yoast, AIOSEO or SEOPress the theme prints only those same theme-only entities. Switch the markup off under IFO Options → Structured Data.

== Content seed ==

content/seed.json holds the site's pages, posts, categories and image list. content/media/ holds the images.

On activation (and from IFO Options → Content → Import seed content) the theme:
* creates missing categories (articles, in-the-press, obituary, reviews);
* copies the images into the top of the uploads folder under their own names and adds them to the Media Library;
* creates every page, post, book and chapter whose slug is not already on the site, keeping the original dates, excerpts and guest-author fields, assigning categories and recording former slugs for redirects;
* rewrites /wp-content/uploads/ links in the content to the restored images, sets featured images, and leaves links to unknown files untouched.

Items that already exist are skipped, so it is safe to run again. A draft with the same slug (such as WordPress's starter Privacy Policy page) is replaced. The untouched "Hello world!" post and "Sample Page" are moved to the trash. Turn the automatic import off under IFO Options → Content.

Seed format: { "source", "generated", "categories": [{ "slug", "name" }], "media": [{ "file", "title", "alt", "aliases": [] }], "pages": [{ "slug", "title", "content", "excerpt", "date", "date_gmt", "modified", "menu_order", "comment_status", "featured", "meta": {} }], "posts": [{ …as pages, plus "categories": [slugs], "tags": [names], "old_slugs": [] }], "books": [{ "slug", "title", "excerpt", "content", "subtitle", "authors", "year", "publisher", "isbn", "source", "featured", "chapters": [{ "slug", "title", "label", "content", …, "old_slugs": [] }] }] }

== Where things are edited ==

* Appearance → IFO Options
  - General: emblem, pennant on/off, header quote.
  - Front Page: hero (Arabic and Latin name, introduction, button, portrait), works grid (six items), video feature (YouTube link, title, text), search band.
  - Footer: about text, email, phone, contact person, copyright line ({year} is replaced with the current year).
  - Colours: four ready-made schemes plus eleven individual colours. They also replace the block-editor palette.
  - Security: application passwords, XML-RPC, generator tag, file editors, username discovery. All on by default.
  - Legacy Content: clean-up of Newspaper / WPBakery shortcodes, Newspaper featured videos.
  - Content: seed status, automatic import on activation, manual import.
* Site Editor: menus in the header and footer template parts, and the order of front-page sections. Each section is a block in the "Ismail Faruqi Online" category, so it can be moved or removed.

== Templates ==

front-page, single, archive, search, index, home, single-ifo_book (books and chapters) and archive-ifo_book (/books/) are provided. Pages and the 404 page use the Twenty Twenty-Five templates with this theme's header and footer.

== Book files (chapter text) ==

Chapter text can be published from files instead of being typed into the editor.

Where the files go (first match wins):
* wp-content/uploads/ifo-books/<book-slug>/ (recommended: survives theme updates)
* wp-content/themes/ifo/content/books/<book-slug>/ (shipped with the theme)

Each book folder needs a book.json listing its parts and chapters in order:
{ "book": "christian-ethics", "chapters": [
  { "slug": "introduction", "title": "Introduction", "pdf_page": 14 },
  { "part": "Part One: What is the Ethic of Jesus?" },
  { "slug": "the-jewish-background-jewish-ethic", "title": "The Jewish Background: Jewish Ethic", "label": "Chapter I", "pdf_page": 63 },
  …
] }
"part" entries start a part heading in the contents ("" ends it). "pdf_page" is the page of the book's PDF where the chapter starts. "file" is optional. A chapter with no file yet is listed in the contents and links to its page in the PDF; it is published as soon as its file appears. A book's PDF can ship with the theme: set its "PDF of the book" to theme:content/books/<book>/<file>.pdf.

File names: NN-<slug>.json, where NN is the chapter's position in book.json counting chapters only (01, 02, 03 …), e.g. 02-introduction.json. A "file" entry in book.json overrides the name. English translations use NN-<slug>.en.json. Every chapter file contains one UTF-8 JSON object: { "format": "markdown", "content": "Exact chapter text" }. The format field describes the markup inside the JSON string; accepted values are markdown, text and html. Only JSON chapter records are imported. Legacy uploaded overrides must first be migrated with tools/json_chapters.py; the importer will not replace a custom legacy source with a bundled file.

Content markup inside the JSON content string (UTF-8):
* markdown: blank line between paragraphs (line breaks inside a paragraph are joined, except after a line ending in two spaces, which keeps its break); # or ## section heading, ### subsection, #### minor heading, ##### and ###### further levels; "> " quotations; *italic*, **bold**, [link](url); "-" or "1." lists (a numbered list starts at the number of its first item, so a list item set apart as its own paragraph keeps its number). Books and articles that bear directly on each other link both ways (a "Related articles" list on the book's main page, "Related book" at the end of the article); the pairs are in content/related.json. Chapter-and-verse Bible references, English and Arabic, link to the verse on The Bible Exposed (thebible.exposed) as the page is shown; the setting is under IFO Options → Features → Bible references.
* text: the same paragraph, heading and quotation rules, but no other formatting: asterisks, underscores and HTML are shown as typed.
* html: kept as it is. Block markup (<!-- wp:… -->) stays editable as blocks; other HTML becomes a Classic block.
* Footnotes (markdown and text): mark the place with [^1] (any label) and give the note on its own line as "[^1]: text". Notes are numbered in the order they are given, as in a printed book, and listed under "Notes" at the end of the chapter, with links both ways. A note the text never refers to (some printed notes have no marker) is still listed, without a link back.
The importer does not change the wording: no spelling, hyphen or punctuation correction is applied.

Importing is automatic and immediate: when the theme is activated or updated, or its book files change (a deploy, or files uploaded to wp-content/uploads/ifo-books/), the books are imported in the background, one at a time. There is no hourly schedule. While it runs, a notice with a progress bar shows on every admin screen and an item in the admin bar counts the books; when it finishes, the notice reports what was published. A book whose page is missing gets it from the site content seed first. The Run update and Import book files buttons start it by hand. A chapter is created when its file appears, updated when the file changes, and skipped when unchanged (a hash of the file is stored). A chapter edited on the site is not overwritten unless "Also replace chapters edited on the site" is ticked. Chapters are never deleted. The Content tab shows the actual manifest chapter count, live synchronization states, searchable collapsible books and optional JSON source filenames. Import activity reports are shown only for the current source revision. Clear reports deletes report records, not posts. Historical chapter copies in content/seed.json are retained for recognizing older imports but are not used to overwrite manifest-managed chapters.

Until its file is present, a chapter is listed in the book's contents with a link to its page in the PDF ("PDF, p. 63"). Each imported chapter of a book with a PDF links to its page in the original scan. Books and chapters carry Book/Chapter structured data, and a meta description from the opening paragraphs when no SEO plugin is active. Without an SEO plugin the other pages get one too (inc/meta.php), with a canonical link on the home page and archives.

== Built-in features (replace plugins) ==
Guest authors, abstract box, typography (justify, drop cap), citations, end mark, `((footnotes))`, unlisted posts, hreflang, private login address, Reorder (Reorder under each post type: manual order per category, taking over the ReOrder Post Within Categories plugin and its data), Wikipedia previews, reading time, readable search addresses, a "last updated" line with a lock for the modified date, and a `[contact-form-7]` compatibility shortcode are part of the theme. Options: Appearance → IFO Options (Authors & Posts, Typography, Reading Tools, Security). Per-page settings: the "Page options" box. Settings of the old plugins are imported once; after that the plugins can be deactivated. Wikipedia previews contact wikipedia.org only when a reader opens a card.

== Contact form ==

The IFO Contact Form block (used on the Contact page) emails messages to the address set under IFO Options → Footer → Contact form, or the admin email. Nothing is stored. Spam is held back by a hidden trap field, a signed time token and a limit of 5 messages an hour per visitor. Make sure the server can send mail (an SMTP plugin is advisable).

== Redirects ==

All redirects are made in Rank Math (Redirections module); the theme makes none. Once Rank Math and Redirections are active, the theme adds its standing 301s there automatically, once (existing sources are skipped), and turns on Auto Post Redirect and Strip Category Base: /journal/…, /news/… and /category/journal|news/… → /in-the-press/…; the old " biography.html" address → /biography/; old theme images → the logo. The list is in errors/rank-math-redirects.md. ?author=N gets a 404.

== Featured images ==

Every article and chapter has a featured image. Seeded articles bring their own (photographs from Pexels, credited in the caption); a chapter without one shows its book's cover, and any other article without one the theme's default portrait image. An image set by hand always wins.

== Pull quotes ==

Every article and chapter has one line of its text set apart in a frame, in the colour scheme's accent. The lines are chosen in `content/pullquotes.json`; a text without one gets a fitting sentence of its own. Page options can choose another line, several, or none, and Appearance → IFO Options has the switches for the whole site. The Pullquote block uses the same design, and a text that contains one gets no other.

== End mark ==

Articles and chapters end with the theme's end mark: an engraved-line portrait of al Faruqi in a seal ring, tinted with the colour scheme's accent. Another image or a symbol can be chosen under Appearance → IFO Options. The End mark block or `[endmark]` places it by hand; JSON-LD for the mark is optional.

== Citations ==

`[cite]` shows a "Cite this as" box (also the Citation block). `[cite mode="inline"]` gives a parenthetical citation; `[cite mode="bibliography" post_id="123"]` a numbered reference, listed by `[cite_bibliography]` with backlinks. Counts of copies and exports can be switched on under Appearance → IFO Options; they are anonymous totals.

== Credits ==

* Fonts, all SIL Open Font License, self-hosted: Bebas Neue (Dharma Type), Montserrat (Julieta Ulanovsky), Marcellus (Brian J. Bonislawsky), Reem Kufi (Khaled Hosny, Santiago Orozco), Amiri (Khaled Hosny), Alegreya (Juan Pablo del Peral, Huerta Tipográfica).
* Artwork from the Ismail Faruqi Online 2024 design file.
* WP TOC 1.1.0 (MENJ, GPL-3.0-or-later; based on work by Ikram Hawramani, MIT), bundled in `inc/vendor/wp-toc/`. Its own stylesheet is replaced by `css/toc.css`.
* Wikipedia Preview (Wikimedia Foundation, MIT), bundled in `js/vendor/` and `css/vendor/`.
* Minimalist Social & Platform Icons Pack (GPL), in `assets/icons/social/`. LinkedIn and Scribd icons by Font Awesome (https://fontawesome.com), CC BY 4.0.

== Biography and historical quotation ==

The header defaults to Stanley Brice Frost’s exact sentence from his 1967 foreword to Christian Ethics. The quotation uses the bundled Alegreya italic font, balanced lines, existing palette accents and a distinct Montserrat attribution. Its attribution links to the published foreword where available. On upgrade only the previous stock quotation is replaced; custom text is retained. The Biography timeline switch under Appearance → IFO Options → General controls a chronological, sourced list rendered after the biography. Its canonical JSON record is content/biography.json. The timeline groups 24 dated events into four periods. The theme displays the revised biography for an exact match of the previous bundled copy. It leaves the saved page, local edits, timestamps and URLs intact.

== Hero actions ==

The Biography and Donate buttons sit in a left-aligned responsive row below the hero introduction. The Donate button uses the selected scheme's gold accent and defaults to the owner-specified PayPal.Me destination. Both label and link are editable in Appearance → IFO Options → Front page. Clear the donation label or link to hide it. Payment links must use HTTPS or a local site path.

The hero buttons use original Bebas Regular when installed on the visitor's system or supplied by the site owner as `ifo-fonts/Bebas-Regular.otf` inside the WordPress uploads base directory (normally `wp-content/uploads/`). The theme detects the file without issuing requests for missing assets. Otherwise the bundled, OFL-licensed Bebas Neue is used. The uploaded original Bebas v1.100 is not redistributed by this theme; see https://bebasfont.com/ for the designer's terms and confirm web-serving rights before hosting it. Only the hero actions use this font selection. Both buttons have distinct hover and keyboard focus colours, a subtle lift and arrow movement, pressed feedback, and reduced-motion support.

== Agentic Resource Discovery ==

The public site publishes an ARD v0.91 manifest at `/.well-known/ard.json`, with an explicit `<link rel="ard">` pointing to `/?ifo_ard=1` for hosts that reserve the well-known directory or use plain permalinks. Both routes return the same application/json document. The actual resource is an inline read-only catalogue of selected public pages, books, theses and posts (titles and URLs only). It does not advertise an MCP server, an agent, a search registry or a write API. Protected, unlisted and explicitly noindex records are excluded. Disable Agentic Resource Discovery under Appearance → IFO Options → Structured data; it also respects WordPress's site visibility setting. No robots, existing redirects or server configuration are changed. If a host blocks `/.well-known/ard.json` before WordPress, the explicit link remains the supported discovery route. CI validates HTTP responses and the actual manifest using the upstream ARD v0.91 validator pinned by Lighthouse (03063a3c15a16ddf26e9772211b73fec1883590a). An ARD pass is not a promise of AI search ranking or citations.

== Document latency ==

Book-file change detection and stalled-update recovery are queued as a throttled, on-demand single cron event for public requests; administrators retain immediate dashboard and manual checks. The host must run WordPress cron events. Configure HTTP compression, HTTP/2 and appropriate anonymous page caching at the server level; the theme does not change .htaccess or use PHP output compression. See docs/performance.md for the exact cPanel and curl verification steps.

== Bibliography ==

The categorised bibliography is bundled in content/seed.json and rebuilt from tools/content/pages/bibliography.html. On a public request for a recognised earlier edition, the theme renders the current bibliography before WordPress processes blocks and the built-in TOC. This requires no public database writes. On the first eligible dashboard visit, the theme backs up the old page and updates it in place. A locally edited page is never overwritten automatically. Appearance → IFO Options → Content → Bibliography offers a separate confirmed update after reviewing the existing page. The page ID, slug, creation date, title, status and other content remain intact. WordPress revisions and the protected _ifo_bibliography_previous_content meta retain the previous text. Clear the site cache after updating.
