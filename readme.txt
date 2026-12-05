=== Ismail Faruqi Online ===
Contributors: menj
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Child theme of Twenty Twenty-Five for ismailfaruqi.com, built from the 2024 design file (ifo-2024.psd).

== Installation ==

1. Make sure Twenty Twenty-Five is installed (it does not need to be active).
2. Upload ifo-1.1.0.zip under Appearance → Themes → Add New → Upload Theme, then activate it.
3. Activation imports the site content from content/seed.json (see below) and switches permalinks to /%postname%/ if they were plain.
4. Go to Appearance → IFO Options to set the front-page text, images and colours.
5. Assign posts to the categories the menus link to (articles, books, journal, obituary, reviews), or change the links in the Site Editor under Patterns → Template Parts → Header / Footer.

== Content seed ==

content/seed.json holds the site's pages, posts, categories and image list. content/media/ holds the images.

On activation (and from IFO Options → Content → Import seed content) the theme:
* creates missing categories;
* copies the images into the top of the uploads folder under their own names and adds them to the Media Library;
* creates every page and post whose slug is not already on the site, keeping the original dates, excerpts and guest-author fields;
* rewrites /wp-content/uploads/ links in the content to the restored images, sets featured images, and leaves links to unknown files untouched.

Items that already exist are skipped, so it is safe to run again. A draft with the same slug (such as WordPress's starter Privacy Policy page) is replaced. The untouched "Hello world!" post and "Sample Page" are moved to the trash. Turn the automatic import off under IFO Options → Content.

Seed format: { "source", "generated", "categories": [{ "slug", "name" }], "media": [{ "file", "title", "alt", "aliases": [] }], "pages": [{ "slug", "title", "content", "excerpt", "date", "date_gmt", "modified", "menu_order", "comment_status", "featured", "meta": {} }], "posts": [{ …as pages, plus "categories": [slugs], "tags": [names] }] }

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

front-page, single, archive, search, index and home are provided. Pages and the 404 page use the Twenty Twenty-Five templates with this theme's header and footer.

== Redirects ==

The News section is now called Journal. Requests for /category/news/ (and its page and feed addresses) get a 301 redirect to /category/journal/. The redirect switches itself off if a category with the slug "news" exists while none with "journal" does.

== Credits ==

* Fonts, all SIL Open Font License, self-hosted: Montserrat (Julieta Ulanovsky), Marcellus (Brian J. Bonislawsky), Reem Kufi (Khaled Hosny, Santiago Orozco), Amiri (Khaled Hosny).
* Artwork from the Ismail Faruqi Online 2024 design file.
