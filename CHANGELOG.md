# Changelog

## 1.33.11 — 2027-01-02

- Biography timeline: a source number can stand straight after the words it supports. The Jerusalem, McGill, Karachi and Chicago entries now show which part their source covers.
- Biography timeline: source numbers are gold eight-pointed stars close to the text, and pointing at one shows its source. The source list, now headed Works Cited, is in MLA style and alphabetical order, restyled to match, and opens by itself when a number is followed.
- Site Map: each section takes the full width, with its entries in two even columns; Arabic titles run from the right in the Arabic font; the heading of the Pages section is visible again.
- Lists of links on the site map, contents lists and the biography timeline are no longer justified, which opened gaps between words in narrow columns.
- Footnotes in the books and articles: clicking a number leads to its note, with a button back to the text. On wide screens, where the note also stood in the margin, the click did nothing visible. Phones still show the note in a panel.
- Contents box: redrawn to match the site map, with a heading bar, a row for each entry without underlines, the section being read marked in gold, and headings printed in capitals set smaller.

## 1.33.10 — 2027-01-02

- Biography: details from his curriculum vitae added to the text and timeline (McGill, Karachi, Syracuse, visiting professorships, offices held and universities advised), with sources for the McGill, Karachi and Chicago entries.
- Biography: new timeline entry for his plans of 1974 in Malaysia and the Philippines; the Jerusalem entry of 1942 cites his visa application.
- Biography: his studies at al-Azhar are dated 1954–1957, as in his curriculum vitae.

## 1.33.9 — 2027-01-02

- Biography: the "Photograph" button names the card it opens and reports it as open while the pointer shows it; the small card no longer runs past a narrow column.
- `tools/md_to_article.py`: an article whose only note is the star note no longer gets an empty list.

## 1.33.8 — 2027-01-02

- Biography: fuller text on his parents, schooling, languages, graduate studies, teaching and citizenship; timeline entries added for 1968 and 1969, and the birth, Beirut, Harvard and wedding entries extended.
- The current Biography text now also shows where the saved page has the words of an earlier stock version but slightly different markup. Pages edited on the site are still left alone.

## 1.33.7 — 2027-01-02

- Biography: the birth entry names his parents, Ibrahim Adham and Raifah al Faruqi.

## 1.33.6 — 2027-01-02

- Biography: source list revised; entries cite university, immigration and court records and published works.

## 1.33.5 — 2027-01-02

- Biography: the wedding entry is headed Lakeside, Montana, as the newspaper report of 1951 has it.

## 1.33.4 — 2027-01-02

- Biography: the 1951 newspaper clipping of the wedding, beside the portrait of Lois Lamya' al Faruqi, and the photograph from his 1974 passport application. An entry can now hold more than one photograph.

## 1.33.3 — 2027-01-02

- Biography: three entries added (departure for Italy, 1952; permanent residence, 1963; United States citizenship, 1973) and the 1951 marriage entry extended, from the immigration, court and newspaper records. Differences between sources on his arrival in 1948 and the place of the wedding are noted in `content/biography.json`.

## 1.33.2 — 2027-01-02

- Biography: photographs in the timeline appear when the pointer rests on their entry, as a card over the page. Each entry with one has a small "Photograph" button, which opens it by tap or keyboard. The Gallery is unchanged.

## 1.33.1 — 2027-01-02

- Biography: a newspaper photograph of al Faruqi with Anwar Ibrahim at a seminar in Kuala Lumpur, beside the 1983 entry, with its printed caption.

## 1.33.0 — 2027-01-01

- Ten more works by al Faruqi, in full: "'Original Sin' in the Apostolic Fathers", "The Living Reality of Faith", "Islamic Ideals in North America", "Rights of Non-Muslims under Islam", "Islam and Zionism", "The Islamic Critique of the Status Quo of Muslim Society", "The Islamic Faith and the Problem of Israel and Jerusalem", "The Self in Mu‘tazilah Thought", "Islamization of Knowledge: Problems, Principles and Prospective" and the foreword to *Trialogue of the Abrahamic Faiths*. Also the 1986 *New Straits Times* interview. Repairs are listed in `tools/sources/fixes.json`.
- Summaries, with full references, of five studies of al Faruqi by Kenneth Cragg, John L. Esposito, Mona Abaza, Imtiyaz Yusuf and Damir Mukhetdinov. They are listed under "Articles about Al Faruqi" on the Articles page.
- In The Press: summaries of a 1981 *Eugene Register-Guard* interview and of the 1986 *Inquiry* report on the killings.
- Bibliography: links to the new texts, and nine entries added.
- The decorated first letter goes to the first paragraph of the text, not to a note by the site above it.
- New tool `tools/md_to_article.py`, described in `README.md`.

## 1.32.0 — 2027-01-01

- The front page quotation changes every three days, through 40 sentences taken word for word from al Faruqi's books and articles on the site (`content/quotations.json`). Each names its work and links to the chapter or article.
- IFO Options → Front Page: how often it changes (never, 1, 3, 7 or 30 days), a tick box for each quotation, and a field for your own.
- Longer quotations are set smaller.
- The pull quote of "Dialogue On The Nature of Islamic Da'wah" was a sentence spoken by another participant; it is now one of al Faruqi's.

## 1.31.1 — 2027-01-01

- Books left without a cover by an earlier import get the one bundled with the theme, at the next visit to wp-admin. Covers already set are kept.
- Breadcrumbs, and the breadcrumb data for search engines, say "Theses" on the Theses page, the theses and their chapters.
- Front page introduction: a saved copy of the theme's earlier text now says al Faruqi "co-founded" the International Institute of Islamic Thought. An introduction of the owner's own is not touched.

## 1.31.0 — 2026-12-31

- New Books tab in Appearance → IFO Options, with two switches for each book and thesis. "On the site" hides a book and its chapters from the Books and Theses pages, the front page, search, related reading and sitemaps, and marks them noindex; direct links still open and nothing is deleted. "Front page" removes a book from the front page only. "On the site" is the same setting as Unlisted in the editor.
- The front page shows "See all books" on every screen when a book is left off it.
- Sharper covers for *Al Tawhid* and *Christian Ethics*. Sites using the earlier covers change over at the next visit to wp-admin; a cover chosen by the owner is kept.
- Bibliography: covers beside *The Cultural Atlas of Islam*, *Islamization of Knowledge* and *Trialogue of the Abrahamic Faiths*, opening larger when clicked. They are listed in `content/bibliography-covers.json`.
- Unlisting a book now unlists its chapters too.

## 1.30.1 — 2026-12-31

- Biography: the photographs below the timeline are now a "Gallery", a dark panel matching the timeline's banner, with one large picture and the others in a level row beneath it.

## 1.30.0 — 2026-12-31

- Biography: five archive photographs. The 1980 inauguration of the Global Congress of the World's Religions in Miami is a new entry in the timeline with its photograph, a portrait of Lois Lamya' al Faruqi stands beside the marriage in 1951, and three more are in a "Photographs" section below the timeline. Each opens larger when clicked. They are listed in `content/biography.json` and kept in `assets/img/biography/`.
- Biography timeline: no more wide gaps between words on phones.

## 1.29.4 — 2026-12-26

- Home page introduction: al Faruqi "co-founded" the International Institute of Islamic Thought, matching the biography.

## 1.29.3 — 2026-12-26

- The logo pennant no longer covers the breadcrumbs on tablets.
- The introduction on the Books and Theses pages lines up with the heading.
- The header menu box has equal space on both sides.
- More space between the Obituaries heading and its banner.
- A chapter's cover is a small plate beside its title.
- "al Faruqi" without a hyphen in bylines, excerpts and the contact page.

## 1.29.2 — 2026-12-26

- Night reading removed: the site has one light design.

## 1.29.1 — 2026-12-26

- "On the Ethics of the Brethren of Purity", note 71: a copying error "Vol. IH]" corrected to "Vol. III", as printed.

## 1.29.0 — 2026-12-26

- Scholarly design layer (`css/scholar.css`, `js/scholar.js`, `inc/scholar.php`), in the colours of the selected scheme:
  - Reference numbers in small gold brackets. Notes appear in the right margin on wide screens and in a bottom panel on narrower ones, replacing the dark hover box.
  - The Notes list is a single ruled column with its numbers in the margin; lists that start above 1 are numbered correctly.
  - Gold link underlines, arrows in the bibliography, centred section headings, quieter block quotes, squarer corners and a gold double rule under the header.
  - On articles and book pages: a reading progress line, a return button after following a note, and Marcellus instead of Bebas Neue for headings.

## 1.28.3 — 2026-12-25

- Pull quotes for "Islam as Culture and Civilization" and "Science and Traditional Values in Islamic Society".

## 1.28.2 — 2026-12-25

- Bibliography: the 1982 "Islam as Culture and Civilization" and the 1968 "Science and Traditional Values in Islamic Society" entries link to the articles on the site.

## 1.28.1 — 2026-12-25

- New articles: "Islam as Culture and Civilization" (Islam and Contemporary Society, 1982) and "Science and Traditional Values in Islamic Society" (Science and the Human Condition in India and Pakistan, 1968), in full with notes, source lines and tags.

## 1.28.0 — 2026-12-25

- Front page redesigned so that every section shares one style: headings in Marcellus over a short gold rule, soft panels with a hairline and a gold rollover, and even spacing. All colours come from the selected colour scheme.
  - A quotation from "Essence of Islamic Civilization" opens the works band. The text, highlighted words, source and link are in Appearance → IFO Options → Front Page; an empty text hides it.
  - Theses and published works are separate groups: two wide cards for the theses, then the books in rows of five, drawn as bound books, with "Read" on rollover and keyboard focus. Small screens show the first six books and a link to all of them.
  - The first heading is now "Books & Theses". The old default saved in the options is replaced once; a heading of your own is kept.
  - The video is smaller and level with its text; the YouTube badge, the caption over the player and the chain border are gone.
  - The search band has a faint girih ground in place of the side panels.
- Header menu: a plain dark bar with a hairline. Footer: gold Marcellus headings and justified About text. Both apply to every page.
- The hero buttons use Montserrat; the optional uploaded Bebas font is no longer loaded.
- Packaging: the zip's folder is `IFO`, the name of the installed theme folder, so an upload replaces it.

## 1.27.0 — 2026-12-24

- Pull quotes: every article and chapter has one line of its text set apart in a frame. It is drawn in the theme's own terms: hairlines and large quotation marks in the colour scheme's accent, the line in Alegreya italic (Amiri for Arabic, with the frame mirrored), and a plain ruled version in print.
  - Each line was chosen by hand and is the text's own words (`content/pullquotes.json`). Arabic chapters have one in the Arabic and one in the English translation. Lists of references, glossaries and short site notices have none.
  - A new article, or one edited since its line was chosen, gets a fitting sentence from its own text. Stored texts are not changed.
  - Page options: another line, several lines, or none. Appearance → IFO Options has the switches for the whole site, above End mark.
  - The Pullquote block has the same design, on the site and in the editor. A text that contains one gets no other.
- *Al Tawhid*: nine scan errors repaired ("a/ tawḥīd" for "al tawḥīd"). *On Justifying the Good*: two ("up&n", "Thea").

## 1.26.41 — 2026-12-24

Fixes from an SEO audit of the live site.

- Articles added to the theme now reach sites that already exist. Until now only new books did, so the bibliography linked to four articles that gave a 404. On the first dashboard visit after the update, the six missing ones are added (the Niebuhr, Brethren of Purity and History of Religions articles, the Izutsu review, and the foreword and preface to *Christian Ethics*). Each is offered once: one you delete is not added again, and older articles you removed are left alone.
- Bibliography: "Read on IFO" links to articles go straight to the article's address on the site instead of through a redirect, and a link is left out when the article is not there.
- Structured data (Rank Math): articles name their real author (the guest author, or al Faruqi for "Articles by al Faruqi") instead of the WordPress account; other texts and pages name the site.
- Search titles: the keyword is put in front only when the title does not contain it, chapters carry the book's name, and the site name is added only where the whole fits in 60 characters.
- Meta descriptions start at a whole sentence; some had started in the middle of a word. Descriptions changed by hand in Rank Math are not touched.
- Proper descriptions for the front page, book list, article, review, press, obituary and news lists, and the site map.
- Article pages have one `<h1>`; the hidden second one is gone.
- *On Arabism*: seven scan errors repaired ("1s" for "is", a stray colon).

## 1.26.40 — 2026-12-24

- *The Great Asian Religions: An Anthology* (New York: Macmillan, 1969): Part Four, "Islam", the part by al Faruqi, is published in full as a book of seven chapters: his Introduction and Chapters 26–31 (Knowledge, Religion and Religions, The Moment of Islām in the History of Revelation, God, Man, Society). The other three parts, by the other compilers, are not included.
  - The text, its italics and its transliteration marks were read from the scan and checked page by page. Every repair and every corrected misprint is listed in `tools/sources/fixes.json`; the scripts are in `tools/great_asian_religions/`.
  - The bibliography entry links to it ("Read on IFO").

## 1.26.39 — 2026-12-24

- Bible references: a chapter alone ("Jhn 1", "Rom 5") is now linked on a page that has no chapter-and-verse reference. Such pages were skipped.
- Coding-standard fixes in the Reorder, citation and Bible-link code; `tools/validate_bibliography.py` knows the "Works on al Faruqi" section.

## 1.26.38 — 2026-12-24

- Bibliography page restyled as a printed reference list (new `css/bibliography.css`, loaded on that page only): section headings in Marcellus under a gold hairline; subheadings in small tracked capitals with a gold rule; entries in Alegreya with a hanging indent, no bullets and dotted separators; "Read on IFO" links as small capitals with an arrow. Colours come from the colour scheme.

## 1.26.37 — 2026-12-24

- Bibliography: a new section, "Works on al Faruqi", with sixteen entries taken from Fathi Hasan Malkawi's bibliography (*Islāmiyyat al-Maʿrifah*, 2013): four theses, a book and two chapters, eight articles (among them six from the 2011 *AJISS* issue on al Faruqi) and Malkawi's own list. It is grouped under Theses, Books and chapters, Articles and Bibliographies, in the same reference style as the rest of the page, and appears in the page's table of contents. Every work by al Faruqi that Malkawi lists was already on the page.

## 1.26.36 — 2026-12-24

The rest of ReOrder Post Within Categories, now in the theme (its `_rpwc2` order data was already read).

- Taxonomies: choose which can be ordered (IFO Options → Authors & Posts → Reorder); a Reorder screen appears under each post type that uses them. The plugin's choices are taken over once.
- Each term: "Use this order on the site" (switch it off while preparing an order) and "Also in lists sorted another way". The plugin's per-term switches are taken over once.
- The order now reaches the theme's own category lists (Articles by / about al Faruqi, In the Press, Reviews …) and Query Loop blocks of one category, not only the main archive query.
- New posts not yet placed appear at the top or at the bottom (option).
- Select several posts to move them together: to the top, the bottom, or a position; dragging a selected post carries the others. Reset order forgets a term's order.
- Previous/next post links follow the order (option); a post sent to the bin leaves every order.

## 1.26.35 — 2026-12-19

- Breadcrumbs name the theme's Montserrat explicitly, the same face as the main menu.

## 1.26.34 — 2026-12-19

- Breadcrumbs redesigned: a slim full-width band with a gold hairline, small uppercase type, gold slash separators, bronze links and the current page in bold navy, trimmed with an ellipsis rather than wrapping.

## 1.26.33 — 2026-12-19

- Bibliography: the Niebuhr entry links to the article ("Read on IFO").

## 1.26.32 — 2026-12-19

- Breadcrumbs: the trail lines up with the left edge of the site shell, as the logo and page content do, instead of sitting centred in a narrow column.

## 1.26.31 — 2026-12-19

- Niebuhr article: the journal's editorial note (signed S.B.F.) is now printed above the article, as in the original.

## 1.26.30 — 2026-12-19

- New article: Isma'il al Faruqi, "On the Significance of Niebuhr's Ideas of Society" (Canadian Journal of Theology 7, no. 2, April 1961, pp. 99–107), with its thirty-four notes. Text read from the scan; italics, dashes and accents restored from the page images; OCR repairs listed in `tools/sources/fixes.json`. The editor's prefatory note is not reproduced.

## 1.26.29 — 2026-12-19

- Tags: the three newest posts carry the same "ismail al faruqi" tag as the older ones, still six at most.

## 1.26.28 — 2026-12-19

- Tags: every older post now has lowercase, search-minded tags, six at most.

## 1.26.27 — 2026-12-19

- Tags: the Numen article, the Izutsu review and the Brethren of Purity article carry up to six lowercase, search-minded tags each.

## 1.26.26 — 2026-12-19

- Bibliography: the Muslim World series entry now lists 50 (3): 193–198 (section IV), with its DOI; four instalments.

## 1.26.25 — 2026-12-19

- Bibliography: the Muslim World series entry links to the article, sections IV and V.

## 1.26.24 — 2026-12-19

- New article: Isma'il al Faruqi, "On the Ethics of the Brethren of Purity", sections IV and V (The Muslim World 50, no. 3, July 1960, pp. 193–198, and no. 4, October 1960, pp. 252–258), with notes 64–93. Text read from the scans; transliteration marks and italics restored from the page images; OCR repairs and printed misspellings listed apart in `tools/sources/fixes.json`.

## 1.26.23 — 2026-12-19

- New review: Isma'il al Faruqi on Toshihiko Izutsu, The Structure of the Ethical Terms in the Koran (Islamic Studies 1, no. 2, June 1962, pp. 148–154), with its Arabic quotations. Text read from the scan; transliteration marks and italics restored from the page images; OCR repairs and printed misspellings listed apart in `tools/sources/fixes.json`.
- Bibliography: the review is listed among the journal articles, with a link to it.

## 1.26.22 — 2026-12-18

- New article: Isma'il al Faruqi, "History of Religions: Its Nature and Significance for Christian Education and the Muslim-Christian Dialogue" (Numen 12, no. 1, January 1965, pp. 35–65), Part I, with its thirty-one notes, four of them Prof. Charles H. Long's critical notes. Text read from the scan, italics restored from the page images; OCR repairs and printed misspellings listed apart in `tools/sources/fixes.json`. The instalment ends "To be continued".
- Bibliography: the Numen entry links to the article ("Read Part I on IFO").

## 1.26.21 — 2026-12-18

Bible references: more abbreviations, and chapters alone.

- Abbreviations: every abbreviation also works without its full stop ("Rom 3:23", "Jn 1:1"), and the short forms in common use are added: Jn, Jhn, Joh, Mt, Mk, Lk, Gn, Dt, Ps, Psa, Pss, Isa, Is, Jas, Phlm, Rv and the rest (SBL, Chicago and older works).
- Chapters alone are linked to the chapter: "Jhn 1", "Psalm 23", "Romans 8–9" (to its first chapter), "Luke 15 and 16", "Acts 2, 4". Names that are also words or people (Mark, Job, John, Acts …) are linked only when no lower-case word follows, so "Mark 10 times" stays plain.
- A chapter and verse printed with a hyphen, which shows as a range that runs backwards ("II Samuel 11-3, 27", "2 Corinthians 11-2" in Christian Ethics), goes to the verses.

## 1.26.20 — 2026-12-18

- Bible references: "and" and "&" carry on a reference like a comma: "John 8:44 and 47" links 47 to John 8:47, "John 8:44, 45, and 47" links all three, "John 8:44 and 9:2" links 9:2.

## 1.26.19 — 2026-12-18

- Bible references: a further verse after a comma is linked to the same chapter: "John 8:44, 47" links 47 to John 8:47, "Matt. 5:3, 7, 9" links each verse, and ranges ("47-48") too. The same in Arabic after "،" or "و" (يوحنا ٨: ٤٤، ٤٧). A number followed by a book name ("John 3:16, 2 Peter 1:1") is still read as the next book.

## 1.26.18 — 2026-12-17

- Citation box: the style picker is only as wide as the chosen style's name (no gap after "APA"), set in ink with a gold caret and underline, and joined to the label by a gold point.

## 1.26.17 — 2026-12-17

- Citation box set like a journal's "How to cite" note: no card, a gold hairline above and a rule below, a small tracked label, the style picker and Copy / Export as small capitals, and the citation itself in Alegreya with a hanging indent. The reference list uses Alegreya too.

## 1.26.16 — 2026-12-17

- Citation box restyled to the theme: Montserrat controls with the theme's 6px corners in place of pills; the chosen style in the royal button colour; the theme's radius; no hard-coded white, so the box, menu and citation follow every colour scheme.

## 1.26.15 — 2026-12-17

- Redirects: every 301 goes through Rank Math. WordPress's old-slug redirect is switched off, and the theme no longer seeds `_wp_old_slug`; the former slugs of The Essence of Islamic Civilization and of the Islam and the Problem of Israel chapters are in the Rank Math list instead (list version 3). With Rank Math off, only WordPress's canonical redirects remain.
- End mark: switched on once for articles and chapters (an imported Endmark setting had left it off); chapters are in the default post types.

## 1.26.14 — 2026-12-17

The rest of CitePress and Endmark, now in the theme.

- Citations: `[cite mode="bibliography"]` places a numbered reference (`post_id` cites another page, `page` adds a page number); repeat citations of one work share its number. `[cite_bibliography]` (also `[citepress_cite_bibliography]`) lists them, with backlinks to each mark in the text; attributes `style`, `heading`, `heading_tag`, `numbered`, `link_back`. Without a list on the page the mode prints the full citation. The list's default style is set in IFO Options.
- Citations: the Citation block (`citepress/block`), so pages saved with the plugin keep their boxes.
- Citations: optional counts of copies and exports, per page and style, shown under IFO Options → Citations. Anonymous totals in post meta; no table, no visitor records. Off by default.
- End mark: the End mark block (`endmark/endmark`), and optional JSON-LD describing the mark (`WebPageElement` or `CreativeWork`; filter `endmark_schema_payload` still applies).

## 1.26.13 — 2026-12-17

Review fixes (CodeAnt).

- Bible references: the Arabic names of the New Testament books from Acts to Revelation are recognised; "1  John" with two spaces still goes to 1 John; Persian digits are matched as well as Arabic-Indic ones; an Arabic reference followed by a further digit is not cut short; a `>` inside a quoted attribute no longer splits a tag; Arabic reference links carry `lang="ar" dir="rtl"`; each link tells screen readers it opens in a new tab; the book tables are built once per request.
- Related reading: a book with a single related article is headed "Related article".
- Table of contents: footnote numbers are also kept out of headings written in capitals (`<H2>`).

## 1.26.12 — 2026-12-17

- Bible references in books and articles link to the verse on The Bible Exposed (`https://thebible.exposed/bible/<book>/<chapter>/#v<verse>`): English references (Genesis 6:2-4, 1 Corinthians 13:4, a following run such as "; 5:1-3") and the Arabic ones in the two Arabic works (سفر التكوين ، ٣٢ : ٢٨). The links are added as the page is shown; the stored text is unchanged. Text in links, headings and code is left alone, and a chapter beyond the book's last is not linked. Switch it off, or change the address, under IFO Options → Features → Bible references (`inc/scripture-links.php`).

## 1.26.11 — 2026-12-17

- Books and articles link to each other where they bear directly on one another: an article ends with the book it belongs with, and the book's main page lists the articles (*Christian Ethics* and its foreword, preface and "Islam and Christianity: Diatribe or Dialogue?"; *Al Tawhid* and its synopsis and "The Essence of Islamic Civilization"; *Islam and the Problem of Israel* and its review; *Particularism in Hebrew Scripture* and "A Comparison of the Islamic and Christian Approaches to Hebrew Scripture"; *The Hijrah* and the two essays on da'wah). The pairs are kept in `content/related.json`.

## 1.26.10 — 2026-12-17

- Home page: the portrait in the hero sits further right, towards the edge of the page, clear of the introduction.

## 1.26.9 — 2026-12-16

- Group 24 biography milestones into four periods, with dated references and links to the works. Correct the earlier biography for unchanged copies without updating the database.
- Link Lois Lamya al Faruqi once in the marriage entry. Keep the other Wikipedia links under Further reading.
- Use WP TOC on the Site Map and keep numbers in headings while excluding footnote markers. Handle literal percent signs in section links.
- Respect local bibliography whitespace edits, reject mismatched deployments and check again after backing up. Link the Numen continuation on JSTOR and mark the two Arabic book titles for right-to-left reading.
- Keep an interrupted book in the import queue. Suppress paragraph pop-ups when translations are misaligned and respect chapter passwords.
- Preserve manual Rank Math fields, improve reading time counts and exclude unlisted posts from explicit lists.
- Allow keyboard navigation into the video player and restore focus when it closes.

## 1.26.8 — 2026-12-16

- Correct the chapter title to “The Ummah and Its Civilizational Crisis”.
- Link twelve verified WorldCat numbers and add journal, book and reprint DOIs. Link both parts of the Numen article and the original Listening and Zygon records.
- Show the current bibliography immediately for recognised earlier copies, including the 47-entry journal list. The dashboard still backs up and updates the saved page. Preserve local edits and use the theme’s single WP TOC.

## 1.26.7 — 2026-12-16

- Use the built-in WP TOC on all pages with two or more matching headings. Explicit placements inherit the theme’s folding settings.
- Align the footer paragraph with its heading, centre the emblem and link the default About text to About, Biography, Bibliography and Articles.
- Generate the bibliography’s 13 section links with the theme’s built-in collapsible WP TOC.
- Add four Arabic articles by al Faruqi and “Meta-Religion” to the bibliography. Link existing citations to journal archives, individual instalments and reprints. Preserve local edits during the bibliography update.

## 1.26.6 — 2026-12-16

- Remove public editorial commentary from the bibliography while retaining categories and citation details. Upgrade the unchanged previous edition automatically.

## 1.26.5 — 2026-12-15

### Changed
- Reconcile the historical bibliography with all 137 supplied citation rows, grouped into 130 records across 13 publication categories. Retain editions and translations, separate editorial roles and related responses, add available internal text links, and document uncertain or conflicting details. Preserve the original source and reconciliation record in tools/sources/bibliography.
- Update the known unchanged bibliography in place on the first administrator visit. Keep locally edited pages intact unless a separate bibliography-only action is explicitly confirmed. Preserve the previous content privately and use a fingerprint to prevent replacing changes made after review.
- Validate category coverage, reproducibility and the guarded page update in CI. No other seeded pages or scholarly texts are changed.

## 1.26.4 — 2026-12-15

### Changed
- Move visitor-triggered book-file checks and stalled-update recovery into a throttled, on-demand WordPress cron event instead of scanning the catalogue during the document request. Retain immediate admin and manual checks and the existing import safeguards.
- Avoid checking the catalogue fingerprint for already dismissed or expired update notices. Add regression tests for scheduling, coalescing and unchanged import state.
- Document server-level compression, HTTP/2 and TTFB validation; do not alter hosting configuration, response caching, crawler policies or scholarly content.

## 1.26.3 — 2026-12-15

### Added
- Publish a real, read-only ARD v0.91 scholarly resource catalogue at the well-known path and a permalink-independent advertised query alias. Exclude protected, unlisted and explicitly noindex records; respect site visibility and add a Structured data on/off switch.
- Validate the live disposable WordPress endpoint against Lighthouse's pinned upstream conformance tool and schema, plus HTTP and privacy regression checks. No changes to crawl policy, redirects, design or payment links.

## 1.26.2 — 2026-12-15

### Changed
- Align the homepage hero actions with the introduction, reduce the excessive vertical gap and wrap actions on narrow screens. Preserve the portrait, colours, text and page layout.
- Add a gold Donate button with the owner-specified PayPal.Me link, editable label and destination, hide-on-empty behaviour, and accessible decorative icons. Validate secure destinations and add regression checks.
- Use Bebas Regular for hero CTA typography when locally installed or supplied in the site's uploads directory, with the bundled Bebas Neue fallback. Add distinct hover, focus and pressed states, arrow motion and reduced-motion support without JavaScript.
- Regenerate both production stylesheets.

## 1.26.1 — 2026-12-15

### Changed
- Refine the header quotation with the existing self-hosted Alegreya italic, balanced right-aligned lines, palette-aware quotation marks and a separate, legible Montserrat attribution. Retain the current colours, text, link behaviour and compact mobile header.
- Regenerate both production stylesheets and retain the plain site-tagline fallback.

## 1.26.0 — 2026-12-15

### Added
- Restore Stanley Brice Frost’s exact quotation from the 1967 foreword to Christian Ethics as the default header quote, with linked attribution and a one-time migration of the previous stock text.
- Add a sourced, responsive biography timeline covering 1921–1986, with links to the two theses and Christian Ethics when published. The canonical content lives in `content/biography.json`; the existing biography is not rewritten.
- Add a General settings toggle for the timeline and regression tests for the default quote, migration, citations and biography-only rendering.

### Preserved
- Current colour schemes, typography, homepage layout and scholarly texts.

## 1.25.0 — 2026-12-15

### Changed
- All bundled chapter and translation records use JSON, with exact original text preserved. Legacy upload overrides must be converted before a bundled file may replace them.
- Content tab uses the available admin width, live JSON chapter counts, searchable and collapsible book lists, compact sync indicators, actions and revision-aware logs.
- Preserve matching source hashes and post dates during migration. Existing manual edits and chapters are retained; no automatic trashing.
- Seed book manifests are the canonical chapter source; historical copies in the site seed are no longer competing imports.
- Full seed reports and aggregate book reports no longer get replaced by partial runs. Stale reports and notices are not displayed as current.

## 1.24.0 — 2026-12-15

### Changed
- Responsive AVIF portraits and WebP logos, with responsive attachment markup, smaller catalogue covers and safe fallback to originals.
- Minified stylesheets and a smaller, stock-template-only homepage stylesheet. Custom templates and the editor keep full styles.
- Selective homepage portrait preloading, optional font preloading and a Performance options tab.
- Descriptive default biography anchor text and lowercase `al Faruqi` in the theme’s own voice. Preserve source texts, stored custom copy and URLs.
- Deployment documentation for image regeneration, compression, HTTP/2, caching and Google tag/ARD verification.

### Tests
- Extend the existing WordPress smoke tests and check generated CSS in CI.

## 1.23.2 — 2026-12-13

### Changed

- Site map redesigned again, in the style of a portal site map: a masonry of blocks (one for each book, thesis, subject and the pages), each with a navy bar in the header's colours, a gold kicker, an entry count and a ruled link list with gold chevrons or chapter numbers.

## 1.23.1 — 2026-12-13

### Changed

- The site map page is redesigned to match the theme: section pills at the top, Marcellus headings with a gold rule and entry counts, each book and thesis as a card with its numbered chapters, and articles and pages in tidy multi-column lists.

## 1.23.0 — 2026-12-12

### Added

- Google's SEO Starter Guide applied to every page. Rank Math keeps the say wherever it is active: the theme fills a field only when Rank Math has nothing for it, and adds what Rank Math does not offer.
- Breadcrumb list under the header on every page (not the home page, the 404 page, or books and chapters, which draw their own). Uses Rank Math's breadcrumbs when that module is on. New block *IFO Breadcrumbs*.
- HTML site map at `/sitemap/` (page created once; new block *IFO Site Map*): books and chapters, theses, articles by subject, pages. Linked from the footer and the 404 page, next to the core XML sitemap.
- robots.txt keeps crawlers out of search-result pages; search results and the 404 page carry `noindex` (Rank Math's own settings win when it is active).
- A description on every kind of page: author and date archives are covered, and each page of a paged list has its own. With Rank Math active, the theme's description is used only where Rank Math's is empty.
- Canonical links on author, date and posts-page archives and on every page of a paged list.

### Changed

- Chapter titles read "Chapter — Book" so they are unique (Rank Math: only when the chapter has no title of its own).
- "Continue reading" links name the post they lead to, for search engines and screen readers.
- The hero portrait has alt text; a featured image without alt text takes the post's title.
- The 404 page links to the home page and the site map.

## 1.22.4 — 2026-12-12

### Fixed

- *Toward Islamic English*, chapters C–D.4: transliteration marks checked against the scanned pages and set as printed (for example `QUR’AN`, `SHARI‘AH`, `Muhammad` where the scan prints no mark, and `AL ḌUḤĀ`, `AL ẒUHR`, `AL ‘AṢR` where it does). The source itself is inconsistent, so each occurrence follows its own page.
- *Toward Islamic English*, chapter C: the printed misspelling *tabwīn* is corrected to *tanwīn* and listed in `tools/sources/fixes.json`.

## 1.22.3 — 2026-12-11

### Fixed

- No drop cap on reference chapters (bibliographies, references, indexes, glossaries and lists), which open with an entry rather than prose. Prefaces, abstracts and chapters keep theirs.
- No drop cap when the opening paragraph starts with an enumerator, such as a) i) (1) A. IV. or 2. (as in *Toward Islamic English*, D.3); books and articles alike.

## 1.22.2 — 2026-12-11

### Added

- Without an SEO plugin, every page now has a meta description (from the post's Rank Math description, excerpt or text; the category's description; the site's tagline) and archives and the home page a canonical link, following Google's SEO Starter Guide. With Rank Math active it does nothing. The home page title names the site's subject when there is no tagline.

### Changed

- *The Hijrah* takes its full title, *The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung*, everywhere (front page, shelf, book page, browser title); the second part is no longer shown as a subtitle. Existing sites are retitled once.
- Articles page: article titles are `h3` under the "Articles by" and "Articles about" `h2` headings, so the heading outline nests properly.
- Front page: the Theses, Books and Writings and tribute headings are set much larger.

## 1.22.1 — 2026-12-11

### Changed

- The front page no longer sets the Arabic books apart under "Arabic studies": they are listed with the other books.

## 1.22.0 — 2026-12-11

### Added

- *Particularism in Hebrew Scripture* (Arabic): sections 8 and 9, on the Exile and the return, proofread against the scan, with their English translations. The book is now complete.

## 1.21.0 — 2026-12-11

### Fixed

- Book glossary tables (*Toward Islamic English*) no longer run off the page: long Arabic phrases wrap, and the columns have fixed widths.

### Added

- Headings (h1–h6) set in Bebas Neue (SIL Open Font License, `assets/fonts/bebas-neue-*`), with Reem Kufi as the fallback for Arabic headings.

### Changed
- *On Justifying the Good*: the bibliography is set in MLA style (9th edition), one work per entry in alphabetical order, the author repeated as three hyphens, with a hanging indent (`.ifo-reference-list`). Its wording is unchanged; two printed misspellings are corrected (Reinterment, Schilpp). Editor, translator and abbreviations shortened (ed., trans.); page ranges added where verified (Frankena, Meckler); publisher and year added to 41 book entries, each checked against library catalogues and contemporary reviews. Entries whose edition could not be identified (classical and medieval texts, Mill, Nietzsche’s single titles, Scheler, *Le Thomisme*, *De Veritate*) and six journal articles are left as the typescript gives them. The two Scheler entries that named Philippe Müller’s study are merged into one entry under Müller.

## 1.20.0 — 2026-12-10

### Added
- Rank Math SEO for every article, book and chapter: a focus keyword (from `content/seo.json`, each checked to occur in its text), an SEO title that opens with the keyword, and a meta description taken from the sentence that holds it. Written into Rank Math's fields on the first dashboard visit after each theme update; anything edited by hand in Rank Math is kept (`inc/seo.php`). Keywords are chosen to occur in the page's address as well as its text where possible; a post's own featured image gets the keyword in its alt text.
- The Arabic chapters of *Particularism in Hebrew Scripture* and *Contemporary Sects in Judaism* have Arabic addresses that carry their keywords (for example `/books/particularism-in-hebrew-scripture/الصهيونية/`); the old `section-N` and `chapter-N` addresses redirect there through Rank Math. The files keep their names (`book.json` gives each a `file`).

### Fixed
- `IFO_VERSION` in `functions.php` still read 1.18.0.

### Changed
- The front page groups Al Faruqi's works into Theses, Books and Arabic studies; only theses carry a label.
- Categories reorganised: Articles, Reviews, In the Press, Obituaries and a new Site News (the site announcements move there). Articles is the default category and Uncategorized is removed. Every tag is lower case, set in small capitals on the site, and the articles and reviews carry topic tags (`inc/taxonomy.php`, runs once on the first dashboard visit).
- Posts → Reorder redesigned: category tabs with counts, a numbered list, arrow buttons and Alt+↑/↓ as well as dragging, and a save bar that shows unsaved changes.
- The number of chapters is no longer shown on the front page, the Books and Theses shelves or a book's details.
- The two Arabic studies no longer carry Kamil al-Sharif's foreword: it is removed from *Contemporary Sects in Judaism* and *Particularism in Hebrew Scripture* (files, contents and synopsis). The book update moves a chapter dropped from `book.json` to the trash, if it was published from a file.

### Content
- *Particularism in Hebrew Scripture* (Arabic): sections 1 to 7, proofread against the scan, with their English translations.

## 1.19.0 — 2026-12-10

### Added
- Every article and chapter has a featured image: a chapter without one shows its book's cover, an article without one the theme's default image (`assets/img/default-featured.webp`, added to the Media Library once) (`inc/featured-fallback.php`). An image set by hand wins.
- End mark: an engraved-line portrait of Al Faruqi in a double seal ring (`assets/img/endmark-faruqi.webp`, used as a CSS mask and tinted with the colour scheme's accent) closes articles by default, sized to the text and set on the baseline. The end mark is now on by default with the kind set to Image; a chosen image or a symbol still replaces it under Appearance → IFO Options.
- Rank Math redirects added automatically: once Rank Math and its Redirections module are active, the theme adds its standing redirects there (once; existing sources are skipped) and turns on Auto Post Redirect (`inc/rank-math-redirects.php`).

### Removed
- The theme's own stripping of `/category/` from category addresses and its option: Rank Math's Strip Category Base alone controls it, and the theme turns that on with the redirects.
- All redirects made by the theme: Journal/News → In The Press, `/category/…` → stripped base, a category's bare address, the old-slug guesser, `?s=` → pretty search address, and the two in the `.htaccess` snippet. Redirects are made in Rank Math; the list to set up is in `errors/rank-math-redirects.md`. `?author=N` now gets a 404 instead of a redirect. The “Redirect Journal and News to In The Press” option is gone.

### Changed
- Theme images: photographs are now AVIF (portrait, cut-out portrait, memorial, header lights) and drawn graphics lossless WEBP (girih patterns, chain, book icon). `site-icon.png` and `screenshot.jpg` stay as they are, the formats browsers and WordPress expect for a favicon and a theme screenshot. Stray screenshots at the repository root removed.
- Documentation: new `SSOT.md` (where each kind of information lives) and `UPGRADING.md` (updating a site, one-off steps); `readme.txt` and `README.md` brought up to date: theses, Rank Math redirects, book notes, end mark.
- The two Arabic studies keep their first publication (Institute of Higher Arabic Studies, Cairo, 1964 and 1968) as their date; the synopsis says so, and the note on the text names the 1988 second edition the text follows. The note on *Contemporary Sects in Judaism* no longer calls its translation in preparation.
- Table of contents on wide screens: the box in the left margin now always starts level with the top of the text, on every page, instead of beside whichever heading it was inserted before; it then follows the reader as before.
- Books: subtitle, first publication year, publisher and ISBN now follow the owner's bibliography (*‘Urubah and Religion* 1962, Djambatan; *Christian Ethics* 1968, McGill University Press and Djambatan; *Islam and the Problem of Israel* 1980, Islamic Council of Europe, ISBN 983954134X; *The Hijrah* 1981, ABIM; *Al Tawhid* 1982, IIIT Kuala Lumpur; *Divine Transcendence* 1983, ABIM; *Toward Islamic English* 1986, IIIT; the two Arabic studies 1964 and 1968, Institute of Higher Arabic Studies, Cairo). Set in code (`ifo_book_publication()`), so sites that imported the books earlier show them too; synopses and excerpts that named the old dates follow.
- Book pages: a Language row on every book (English where none is set); a thesis's page is headed “Thesis” and its breadcrumb leads to Theses.
- Theses: the Master's and Ph.D. theses now live at `/theses/` (shelf) and `/theses/<slug>/`, with a Theses link in the header and footer menus; they are left off the `/books/` shelf (`inc/theses.php`).
- Drop caps now appear only in articles and book chapters, never on a book's description page.
- Book pages: the editorial note on the text (edition, transliteration, numbering) is back, set apart from the synopsis as a “Note on the text” in a smaller sans face with a gold rule (`.ifo-book-note`).
- Table of contents: on screens too narrow for the left-margin sidebar, the contents box now sits flush with the left edge of the text instead of centred in the column.

### Content
- Featured images for all 29 articles, reviews and notices that had none, chosen to suit each text from Pexels (free licence; the photographer is credited in each image's caption and the source page kept in `tools/media.json`), saved as WEBP in `content/media/`. Sites that imported the articles earlier receive them once, the first time an administrator opens the dashboard, unless an image was already set by hand.
- *Contemporary Sects in Judaism* (Arabic): Chapter VIII, the conclusion, proofread against the scan, with its English translation.
- *Divine Transcendence and Its Expression* (Kuala Lumpur: Muslim Youth Movement of Malaysia, 1983) in full, from a scan of the booklet: its three chapters with their lettered and numbered sections, and the 45 endnotes at the end of the chapter that refers to them. The book page gets a synopsis, a note on the text and the cover. Repairs and corrected misprints are listed in `tools/sources/fixes.json`.
- *Contemporary Sects in Judaism* (Arabic): the foreword by Kamil al-Sharif, proofread against the scan, with its English translation for the pop-up and the full-translation panel.

## 1.18.0 — 2026-12-10

### Added
- Table of contents on long texts, built by the bundled WP TOC library (`inc/vendor/wp-toc/`): a linked list of the sections before the first heading of any post, page or book chapter with three or more headings, anchors on each heading, and schema.org data. Styled in the colour scheme by `css/toc.css` (the library's own stylesheet is not loaded); can be folded. Settings under Appearance → IFO Options → Reading Tools (post types, minimum headings, heading levels, position, title, folding); “No table of contents on this page” in Page options; `[wp_toc]` places it by hand. Footnote markers are left out of the entries.

### Changed
- Articles and reviews show the year they were first published (Source details → Year), not the date they were put online; where no year is recorded they show no date. The same year is used in “How to cite” and the Google Scholar `citation_publication_date` tag; undated texts are cited “n.d.” and get no Scholar date.

### Added (print)
- Print version (`css/print.css`, loaded for print only): the text alone on A4 in a serif face, justified, with a heading line naming the site, the page's address and the date of printing, page numbers, headings kept with their paragraphs, the notes in small type and “How to cite” as a plain reference. Menus, header, footer, buttons, the contents box and chapter navigation are left out.

### Added (translations)
- English translations for chapters in Arabic or another language: a file beside the chapter with `.en` before the extension (`01-introduction.en.md`), one English paragraph or heading for each in the original. The importer stores it with the chapter and reports when the paragraph counts differ. Selecting text in a paragraph (or tapping it) opens a card with the original and its English and a link to the whole translation, which follows the chapter in a fold-out section (`inc/translations.php`, `js/translation.js`, `css/translation.css`). Settings under Reading Tools → Translations.

### Changed (reading design)
- Long texts (articles, reviews, book chapters) are set in Alegreya, a self-hosted book face (SIL OFL) with the marks of transliteration; their section headings are bold Alegreya in bronze. Switch: Reading Tools → Typography → “Serif type for long texts”.
- New drop cap, now the default: the first letter, or an opening quote mark, in the eight-pointed star of the site's emblem, gold on navy.
- On wide screens the table of contents sits in the left margin and stays in view, marking the section being read (`js/toc.js`).
- Notes are a reference section: a large heading, two columns on wide screens, hanging superscript numbers, ragged-right type. Book notes, which had lost their numbers, are numbered again.

### Added (article heading)
- Articles and reviews open with a two-panel heading (`ifo/article-hero`, in `templates/single.html`): the featured picture, or the site's star pattern when there is none, beside a navy panel with the year of first publication ◆ journal ◆ kind, the title in Alegreya, a gold rule, the authors, “First published”, a “How to cite” button that goes to the citation, and buttons to copy the link and follow the feed. Stacks on phones; plain black on white in print. Other posts keep the ordinary title and byline.

### Added (profiles and icons)
- Profiles (Reading Tools → Profiles): Al Faruqi's records elsewhere (VIAF, ISNI, WorldCat, Wikidata, Wikipedia, Goodreads …) and the site's own accounts, one address per line. Shown as a row of icons under “About” in the footer (block `ifo/profiles`); his records are also given to search engines as the `sameAs` of his Person node.
- Share buttons for X, Facebook, WhatsApp and Telegram in the article heading.
- Icons from the Minimalist Social & Platform Icons Pack (GPL; two from Font Awesome Free, CC BY 4.0), in `assets/icons/social/`, printed inline in the scheme's colours.

### Fixed
- On Arabism is no longer labelled “Thesis”.

### Removed
- The “This chapter in the original scan (PDF, page …)” link under chapter titles.

## 1.17.0 — 2026-12-10

### Changed
- PHP 8.4 or later is required (style.css, readme.txt, composer.json, PHPCS `testVersion`; CI lints on 8.4 and 8.5). On an older PHP the theme loads nothing and shows a notice in the dashboard instead of failing part-way.
- Books in another language carry a **Language** field (`ifo_book_lang`, a code such as `ar`), shown as “Language: Arabic” on the book page and “Arabic · 1988” on its card, in place of “Type: Arabic edition”. Its PDF button reads “Read the book in Arabic (PDF)”.
- Languages are declared throughout: Arabic headings, subtitles and contents entries carry `lang`, links to the Arabic PDF carry `hreflang="ar"` and `type="application/pdf"`, and the book's structured data gives `inLanguage: ar`.
- Hreflang is always on: every page lists itself in its language and as `x-default`, besides any translations entered in Page options. The “Hreflang links” switch is gone.
- The theme stylesheet is printed after WordPress's global styles. Their link rule is as specific as the theme's classes, so on some WordPress versions button labels took the button's own colour and the home headings went dark on dark.

### Added
- Footnote numbering styles from Footnotes Made Easy: 1 2 3, 01 02 03, a b c, A B C, i ii iii, I II III and symbols (*, **, ***). Chosen for the site (Appearance → IFO Options → Footnotes, read from the plugin's saved settings) and for each post (Page options; the plugin's `footnote_style` field). The note list shows the same marks as the text.
- Wikipedia Preview's editor tools, bundled from the plugin: the “Wikipedia Preview” button that marks a word, and the post panel that turns link detection on or off (`wikipediapreview_detectlinks`, registered as the plugin did).
- Book types for the theses: *On Justifying the Good* is a Ph.D. thesis and *The Ethics of Reason and the Ethics of Life* a Master's thesis.

### Fixed
- Wikipedia Preview: ordinary links to Wikipedia are previewed by default, as with the plugin (switched on once for sites that had saved it off); a post can turn it off. The `[wiki]` shortcode now carries the attribute the library looks for, so its previews open.
- Articles page: the list was empty on the live site and could exhaust PHP memory. The author byline of a post with no guest author called the display-name filter, which called the byline again, without end. The author's name is now read directly.
- Articles were not split into “by” and “about” Al Faruqi, and the Obituary timeline was not sorted by year: WordPress hands the query filter the Post Template block, not the Query block with the class. The lists now mark their query (`ifoList`) and the filter reads it from block context.
- An article without a picture no longer squeezes its title into the picture column.
- Wikipedia Preview never loaded: its library and stylesheet were never committed. Added from the plugin (1.17.1, MIT), and the plugin's per-post “detect links” switch is honoured.
- A fresh install with no uploads folder could not copy the seed images; the folder is now created.

## 1.16.1 — 2026-12-10

### Added
- Two books by Isma'il Al Faruqi in their Arabic editions (Maktabat Wahbah, Cairo, 2nd ed., 1988), English translations in preparation: *An Analytical Study of the Growth of Particularism in Hebrew Scripture* (أصول الصهيونية فى الدين اليهودى) and *Contemporary Sects in Judaism* (الملل المعاصرة فى الدين اليهودى). Each has a book page with its cover, an introduction, the PDF of the Arabic text and a contents list under the printed Arabic headings, each entry opening the PDF at its page. They are published by the book update on activation or deploy.
- `theme:` links: a stored link such as `theme:content/books/<book>/<file>.pdf` points to a file shipped with the theme, wherever the theme is installed. Used for the PDFs of the two Arabic books.

### Changed
- Contents titles, part headings and book subtitles set their own text direction, so Arabic headings read right to left on English pages.

## 1.16.0 — 2026-12-10

### Changed
- Books are published as soon as the theme is activated or updated, or its book files change (a deploy, or files uploaded to `wp-content/uploads/ifo-books/`). The hourly check is gone and its schedule is removed. The update works through the books one at a time in the background; if the host blocks background requests, the indicator's own status requests carry it on.
- The “Import automatically” switch is gone: importing always follows activation, updates and file changes. The 1.15.10 one-time publish is folded into this.

### Added
- Progress indicator while books are updated: a notice with a progress bar and the book being imported on every admin screen, and an “Updating books 3/8” item in the admin bar (front end too). When it finishes, the notice reports the new book pages and chapters published, until dismissed. Coloured from the active scheme; `js/book-update.js`, `css/book-update.css`.

## 1.15.10 — 2026-12-10

### Fixed
- *The Ethics of Reason and the Ethics of Life* and *The Hijrah* shipped with the theme but had no page on sites where automatic import was saved as off. Books whose page is missing are now created and imported once, in the background, after the update, whatever that switch says; after that the switch decides again. Chapters edited on the site are not replaced.

## 1.15.9 — 2026-12-10

### Changed
- The homepage works grid is built from the site on every install: books with their covers, oldest first, then a card for each section (Articles, Reviews, In The Press, Obituary) with its count. Sites that had saved the hand-typed list are switched over once; after that, “Build the grid from the site” in Appearance → IFO Options decides.

## 1.15.8 — 2026-12-10

### Fixed
- Lightbox2's files were never committed (the `vendor/` rule in `.gitignore` caught `css/vendor` and `js/vendor`), so every page requested a missing stylesheet and script. The files are now bundled, with the MIT licence; `.gitignore` ignores only the root `vendor/`.
- The menu links Articles, Reviews, In The Press and Obituary gave “Page not found” when the category base is not stripped (switch off, or Rank Math handling it). A bare `/<category>/` address, and its `/page/N/`, now redirects to the category.
- `style.css` gave the version as 1.15.1; it now matches the release.

## 1.15.7 — 2026-12-09

### Added
- Linked images in posts and pages open in Lightbox2 2.12.0 (MIT, bundled in `js/vendor` and `css/vendor`); captions come from the figure caption or the alt text. Images only: the home-page video keeps its own lightbox.

## 1.15.6 — 2026-12-09

Merges pull request 18 (hardening and tests by remotive-man).

### Added
- Continuous integration: a JavaScript syntax check, PHP 8.4, and a WordPress smoke test (`tests/smoke.php`) with front-end and private-login checks.

### Fixed
- Stricter checks of submitted options, contact-form fields and reorder requests; the saved order is kept if a save fails.
- Footnotes no longer replace `((…))` inside HTML attributes or code; footnote tooltips follow their setting.
- Book importer: chapters edited on the site are detected by content hash; empty chapter files are reported; HTML from the uploads folder is sanitised.
- Schema and breadcrumbs on paged, search and term pages; safer permalink building in the citation tool.
- The private login address is handled after the theme loads, and a blocked `wp-login.php` answers 404.
- Coding-standard errors from the pull request, and the CI step that set the login slug.

## 1.15.5 — 2026-12-09

### Fixed
- On tablets the logo sat further in than the text and cards below it; it now lines up with them.

### Added
- IFO Options → Content: a **Run update** button that adds missing book pages and imports new or changed book files immediately, with the confirmation prompt and running indicator.

## 1.15.4 — 2026-12-09

### Added
- IFO Options → Content: a confirmation prompt before an import starts (Cancel leaves everything untouched).

## 1.15.3 — 2026-12-09

### Added
- IFO Options → Content: a spinner notice and busy buttons while an import is running.

## 1.15.2 — 2026-12-09

### Fixed
- The Works section no longer disappears when no books are imported and no manual list is saved: it falls back to the theme's default list.

### Changed
- The home-page video opens in a lightbox when clicked (Escape, the close button or the backdrop closes it).

## 1.15.1 — 2026-12-09

### Fixed
- Load feature options before citations so plugin-detection helpers and feature defaults are available when the options cache is first populated. This prevents a fatal error during WordPress bootstrap and preserves citation-plugin compatibility.
- Fall back to the default three-line drop cap when the saved typography size is missing or invalid, avoiding an undefined array key warning.

## 1.15.0 — 2026-12-09

Brings in the books published on a separate line of work (versions 1.11.0 to 1.12.1 there): *The Ethics of Reason and the Ethics of Life*, *Islam and the Problem of Israel*, *The Hijrah*, the restored transliteration marks in *Al Tawhid*, and the Frost and Kraemer pieces on *Christian Ethics*. Its chapters of *Toward Islamic English* are dropped in favour of the complete book in 1.14.0.

#### Formerly 1.12.1 — 2026-12-08


##### Fixed
- *The Ethics of Reason and the Ethics of Life* checked against a scan of Al Faruqi's original typescript (Indiana University Libraries); the text had come from a retyped PDF. Where the two differ, the typescript now decides:
  - Quotations had been brought into line with the works quoted, chiefly the King James Bible ("pray to thy Father", "give to the poor", "do mortify", "ye mete"); they are back to what Al Faruqi typed. A clause supplied from the Bible that the typescript does not have ("to confound the wise; and God hath chosen the weak things of the world") is removed.
  - Other repairs the typescript contradicts are undone (e.g. "maintained", not "asserted"; "North or East"; "relaxation of the limits"; "I will repay thus saith the lord"; "whom it can be thankful").
  - Words the retyped PDF dropped or changed are restored ("Oh, no!", "until", "real", "had joined"), with the handwritten corrections in the typescript ("as it does seem", "all these things").
  - "immates" and "SABACHTANI" are listed as misspellings in the typescript itself. The new readings are in `tools/ethics_of_reason/fixes11.py` and `tools/sources/fixes.json`.

#### Formerly 1.12.0 — 2026-12-08


##### Added
- Stanley Brice Frost’s Foreword to *Christian Ethics* (1967) as an article of its own, credited to him as guest author, from the scan of the book (pp. v–vi). It is not part of Al Faruqi’s text, so the book itself leaves it out. The repairs and the one printed misspelling (“befel”) are listed in `tools/sources/fixes.json`, and the unrepaired reading is in `tools/sources/`.
- Hendrik Kraemer’s Preface to *Christian Ethics* likewise becomes an article of its own, credited to him, and leaves the book. The book’s chapter files are renumbered from `01-acknowledgements.md`; their entries in `tools/sources/fixes.json` and `tools/christian_ethics/manual_text.json` follow, and the Preface’s repairs are listed under the article.
- `tools/make_seed.py`: an article added through `posts_add` can carry author meta (a guest author).

##### Changed
- The *Christian Ethics* book page says the book is now given in full and links to the Foreword and the Preface.
- A site that already has the book keeps its Preface chapter page; delete it by hand, or start from a fresh install.

##### Fixed
- *Christian Ethics*: French and German accents the OCR had lost or misread are restored from the scan (*d’être* for *d’étre* in eleven places, *Brontë’s*, *grossièreté*, *Händel*, *Rivière*, *Willkür*, *d’Étude*), and the printed *Vergegewärtigung* is corrected. The book prints its Arabic terms without marks, so it has none to restore.

#### Formerly 1.11.0 — 2026-12-08


##### Added
- *The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung* (Islamabad: National Hijra Council, 1985) in full, from a scan of the first edition: its three chapters, with the run-in headings of the second set apart as sections, and the 31 endnotes at the end of the chapter that refers to them. The book page gets an introduction and the cover.
  - The scan's own text layer was merged word by word with a second reading by Tesseract, and every doubtful word checked against the page images. Each repair is listed in `tools/sources/fixes.json`, with the misspellings of the printed book listed apart.
  - `tools/hijrah/` holds the scripts, and `tools/sources/the-hijrah/` the unrepaired text.

##### Changed
- The transliteration marks printed in *Al Tawhid*, *Islam and the Problem of Israel* and *The Hijrah* (macrons and dots below, as in *Qur’ān*, *Muḥammad*, *ṣalāt*) are restored. The OCR had dropped them. Each is taken from the scan, not supplied from elsewhere, and each change is listed in `tools/sources/fixes.json` under keys ending in “(transliteration)”. `tools/diacritics/` holds the scripts.

## 1.14.0 — 2026-12-09

### Added
- *Toward Islamic English* is published in full from the 1995 fourth edition: the essay (parts A–B, already on the site), C, the general rules of D, and the three word lists with their Arabic, transliteration and meanings. Misprints in the source are corrected and listed in `tools/sources/fixes.json`. The Arabic script and the diacritics were transcribed from the scan page by page and should be proofread.
- Glossary tables (`ifo-glossary`) for book chapters, which stack on phones.
- The *Every Muslim is a Scientist* video shows by default (see 1.13.1 notes).

## 1.13.1 — 2026-12-09

### Added
- *Toward Islamic English* has its cover (from the 1995 fourth edition) and its first-publication year is corrected to 1982 (the book's own edition page: 1982, 1986, 1988, 1995).
- Books have a **Type** field. *On Justifying the Good* (1952) and *On Arabism* (1962) are marked **Thesis** on the homepage grid, the Books shelf and the book's details (and sites that already have them show this without any edit).

### Fixed
- The *Every Muslim is a Scientist* video was missing: the YouTube link was empty, so only the text showed. The default is now https://www.youtube.com/watch?v=cdRPVHUhdJM, and an empty saved link falls back to it.
- The hero introduction, the video text and the footer About text are justified (with hyphenation), like the rest of the running text.
- The footer's About text was squeezed into a narrow column and the footer was inset differently from the rest of the page. It now uses the same margins and gives the About text more room.
- On tablets the logo sat further in than the text and cards below it; it now lines up with them.
- On phones and tablets (up to 1100px wide, portrait or landscape) the portrait now comes first, then the name and text (it used to sit below them, or beside them on larger tablets).
- On wide screens the header and the hero stretched to the window edges while the rest of the page stayed in its 1280px column, so the logo and the hero text sat far to the left of everything below. The header and hero now use the same column, centred, and the hero portrait is capped in width and fades into the background at both sides. Screens up to about 1400px look as before.

## 1.13.0 — 2026-12-09

### Changed
- The homepage "Al Faruqi's Works & Tribute" grid is built from the site: the six books with their covers, oldest first (year and chapter count under each), then a card for each section (Articles, Reviews, In The Press, Obituary) with the number of items in it. Nothing is typed by hand, and it takes effect on sites that saved their own six cards. Turn off "Build the grid from the site" in IFO Options → Homepage to use the hand-typed items again.
- The name is spelled Al Faruqi, without a hyphen, in the site's own text.

## 1.12.0 — 2026-12-09

### Changed
- The section called News (earlier Journal) is now **In The Press** (`/in-the-press/`), for press coverage over the years and for current events and honours, newest first. Items can be backdated to their original date and carry "Published in" and an author like the other sections. The category is renamed once when an administrator opens the dashboard; `/journal/…` and `/news/…` redirect to `/in-the-press/…`. Menu, footer, 404 page, seed and homepage default follow.

## 1.11.0 — 2026-12-09

### Changed
- Homepage "Works & Tribute" cards now say what they are, read from the content they link to (Book, Chapter · <book>, Article, Review, News, Obituary). The default six cover the site's sections: two books, an article, a review, a news item and a tribute. Sites that saved their own six keep them; the labels still appear.
- The section called Journal is now **News** (`/news/`), placed next to Obituary in the header and footer menus (Home, Articles, Books, Reviews, News, Obituary). The category is renamed once when an administrator opens the dashboard; `/journal/…` addresses redirect to `/news/…`. The seed and the homepage default link follow.
- Articles are listed in two groups, "Articles by Isma’il al-Faruqi" and "Articles about al-Faruqi" (field "Article is" in Page options; empty means by him). Seeded as "about": *Islam on Its Own Terms* and *Dr. Isma’il al-Faruqi's approach to “Islamization of Knowledge”*; check the rest.
- Articles list: a scholarly index with the featured image, title, author, and where and when it appeared ("Published in" and "Year first published" in Page options; shown with the new IFO Where Published block). Seeded for the two articles whose text states it: *Islam and the Tehran Hostages* (The Wall Street Journal, 1979) and *On the Nature of Islamic Da'wah* (International Review of Mission, 1976). Obituary page opens with an "In memoriam" band: the photograph of the grave, with the names and years as carved on the stone (`patterns/obituary-header.php`, `assets/img/memorial.webp`). Obituary list: a timeline with the date on the rail, an optional photograph, title, author and excerpt.
- Reviews and News lists (`templates/category-*.html`, `patterns/list-*.php`) instead of the shared blog list: no repeated category label, author and date for Articles and Reviews, date first for News, tribute styling for Obituary.

## 1.10.2 — 2026-12-09

### Fixed
- Switches that are on by default (justified text, hyphenation, guest authors, abstract box, citations, footnotes, unlisted posts, hreflang, Wikipedia previews, search addresses) were saved as off by the one-time import of the old plugins' settings, so they did nothing. Only the options form can now turn a feature off. A one-time repair puts those switches back on; check IFO Options → Typography and the other new tabs afterwards.

## 1.10.1 — 2026-12-08

### Added
- Hero: the Arabic name can be shown as calligraphy artwork (transparent; used only while the Arabic name option is unchanged; switch under IFO Options → Front Page). A cut-out portrait is available as "Portrait style: Cut-out"; the smoke portrait stays the default. A portrait chosen in the media field replaces both. The cut-out source is 443 × 538 px, so it looks soft on large screens.

## 1.10.0 — 2026-12-08

The features of twelve plugins now live in the theme, so the plugins can be deactivated and deleted. Settings saved by the old plugins are imported once, and the theme stays out of the way while a plugin is still active, so nothing runs twice. Nothing was run inside a live WordPress during development: test on staging first.

### Added
- **Guest authors** (Custom Guest Authors): "Author names" field, shown in the byline, author link and structured data. Reads the existing `guest-author` field.
- **Abstract box** (Abstract Box): `Abstract` block and `[abstract]`, seven styles; old `abstract-box/abstract` blocks keep working. Adds the abstract to the JSON-LD.
- **Typography** (Auto Justify Content): justified text, hyphenation, drop caps, single-word-line prevention, small caps, old-style figures, hanging quotes, measure. Per-page overrides.
- **Citations** (CitePress): `[cite]` box with 20 citation styles, copy, six export formats, inline `[cite]`, Google Scholar tags.
- **Login address** (WPS Hide Login): Security → Login address; the old address and wp-admin answer 404 to visitors. Recovery: `define( 'IFO_LOGIN_SLUG_OFF', true );`.
- **Contact Form 7**: the theme's own form already existed; `[contact-form-7]` shortcodes now show it. The old forms' fields are not carried over.
- **End mark** (Endmark), **footnotes** with `((…))` (Footnotes Made Easy; not applied to books), **unlisted posts and pages** (Unlist Posts & Pages), **hreflang** and page language (HrefMaster), **Reorder** under Posts (Reorder Post Within Categories), **Wikipedia previews** (Wikipedia Preview; the Wikimedia script is vendored under the MIT licence).
- **Last updated** (WP Last Modified Info): a "last updated" line on posts, `[modified]` and `[site-modified]`, a lock that stops saves from changing the date, a date that can be set by hand, an optional `Last-Modified` header. Settings and post fields of the old plugin are carried over once; its shortcode names keep working.
- **Reading time** (Reading Time WP): line on posts and excerpts, `[reading_time]`, words per minute, picture allowance. **Search addresses** (Pretty Search Permalinks): `/search/word/` instead of `/?s=word`, with a 301 from the old address.
- A "Page options" box on posts and pages (unlisted, end mark, typography overrides, language, translations).
- IFO Options tabs: Authors & Posts, Typography, Reading Tools.

### Not carried over
CitePress analytics, bibliography and its block; HrefMaster bulk editing, CSV, validator, multisite, WooCommerce and Rank Math extras; Abstract Box customizer and colour presets; Auto Justify Google Fonts and Elementor support; Contact Form 7 form builder, mail templates and submissions; Wikipedia Preview editor button; WP Last Modified Info's blocks, e-mail notifications, dashboard widget, bulk edit, admin bar and WooCommerce extras.

## 1.9.0 — 2026-12-08

### Added
- Branded login screen: the emblem (linked to the site), the theme's colours and fonts, rounded gold-and-cream form card, a short welcome line and `noindex`. A wrong username and a wrong password now give the same message. Switch off under IFO Options → Security → "Branded login page".
- A WordPress 404 page (`templates/404.html`) with search and links to the main sections.
- `errors/`: static 403, 404, 500, 502, 503, 504 and maintenance pages with the emblem, an `.htaccess` snippet (error documents, flag-file maintenance mode returning 503 with `Retry-After`) and notes from the December 2026 server logs. Upload to `public_html/errors/`; not part of the theme proper.
- CI (GitHub Actions): PHP lint on 7.4, 8.1 and 8.3, and PHPCS with WordPress Coding Standards (`composer.json`, `phpcs.xml.dist`).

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
