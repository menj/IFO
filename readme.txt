=== Ismail Faruqi Online ===
Contributors: menj
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Child theme of Twenty Twenty-Five for ismailfaruqi.com, built from the 2024 design file (ifo-2024.psd).

== Installation ==

1. Make sure Twenty Twenty-Five is installed (it does not need to be active).
2. Upload ifo-1.3.0.zip under Appearance → Themes → Add New → Upload Theme, then activate it.
3. Activation imports the site content from content/seed.json (see below) and, if permalinks are plain, sets the 2024 structure /%category%/%postname%/.
4. Go to Appearance → IFO Options to set the front-page text, images and colours, and add the YouTube link for the video section.

== Addresses ==

As on the 2024 site: posts at /articles/<post>/, /journal/<post>/ …; categories at /articles/, /journal/, /reviews/, /obituary/ (no /category/ base; skipped while Rank Math's "Strip Category Base" is on, which does the same); books at /books/<book>/<chapter>/.
Redirects (301): /category/<x>/ → /<x>/; /news/… → /journal/…; any other missing address whose last part is a current or former slug → that item.

== Books ==

Books is its own section in wp-admin. A top-level item is a book (cover = featured image; author, year, publisher, ISBN and a source note in the "Book and chapter details" box). An item with a book chosen as Parent is a chapter; set its order under Page Attributes and its label (e.g. "Chapter VII") in the details box.
A book can also carry a PDF ("PDF of the book" field), which adds a "Read the book (PDF)" button.
Book pages show the cover, details, a "Begin reading" button and the contents; chapter pages show the book link, label, previous/next chapter and a link back to the contents. Book and Chapter structured data is added to both. /books/ lists all books.

== Content seed ==

content/seed.json holds the site's pages, posts, categories and image list. content/media/ holds the images.

On activation (and from IFO Options → Content → Import seed content) the theme:
* creates missing categories (articles, journal, obituary, reviews);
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
  - Legacy Content: clean-up of Newspaper / WPBakery shortcodes, Newspaper featured videos, News → Journal redirect.
  - Content: seed status, automatic import on activation, manual import.
* Site Editor: menus in the header and footer template parts, and the order of front-page sections. Each section is a block in the "Ismail Faruqi Online" category, so it can be moved or removed.

== Templates ==

front-page, single, archive, search, index, home, single-ifo_book (books and chapters) and archive-ifo_book (/books/) are provided. Pages and the 404 page use the Twenty Twenty-Five templates with this theme's header and footer.

== Contact form ==

The IFO Contact Form block (used on the Contact page) emails messages to the address set under IFO Options → Footer → Contact form, or the admin email. Nothing is stored. Spam is held back by a hidden trap field, a signed time token and a limit of 5 messages an hour per visitor. Make sure the server can send mail (an SMTP plugin is advisable).

== Redirects ==

The News section is now called Journal. /news/… and /category/news/… addresses (posts, pages and feeds) get a 301 redirect to the same address under /journal/. The redirect switches itself off if a category with the slug "news" exists while none with "journal" does.

== Credits ==

* Fonts, all SIL Open Font License, self-hosted: Montserrat (Julieta Ulanovsky), Marcellus (Brian J. Bonislawsky), Reem Kufi (Khaled Hosny, Santiago Orozco), Amiri (Khaled Hosny).
* Artwork from the Ismail Faruqi Online 2024 design file.
