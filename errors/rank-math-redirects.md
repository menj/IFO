# Redirects to set up in Rank Math

Every redirect on the site is made in **Rank Math → Redirections**, never in
the theme or in `.htaccess`. The theme adds these there by itself the first
time an administrator opens wp-admin with Rank Math and its Redirections
module active (`inc/rank-math-redirects.php`), and turns on Auto Post
Redirect and, under General Settings → Links, Strip Category Base (category
addresses without `/category/` are Rank Math's alone; Rank Math also
redirects the old `/category/…` forms). This list is for checking, or for adding them by hand.
Type 301 unless shown otherwise. For a regex source, choose "Regex" as the
comparison.

| Source | Comparison | Destination | Was in |
|---|---|---|---|
| `^journal(/.*)?$` | Regex | `/in-the-press$1` | theme (`inc/permalinks.php`) |
| `^news(/.*)?$` | Regex | `/in-the-press$1` | theme |
| `^category/(?:journal\|news)(/.*)?$` | Regex | `/in-the-press$1` | theme |
| `^(?:%20\|\s)biography\.html$` | Regex | `/biography/` | `.htaccess` snippet |
| `^wp-content/themes/ifo/images/(?:logo2?\|avatar\|[a-z_]+_titi?le)\.jpg$` | Regex | `/errors/logo.webp` | `.htaccess` snippet |

Also in Rank Math → General Settings → Redirections: turn on **Auto Post
Redirect**, which redirects a post, page or chapter whose slug changes to its
new address. This replaces the theme's guessing of an address from its last
part.

Not carried over:

- `/?s=term` → `/search/term/`: search still works at `/?s=term`; the pretty
  address works when typed or linked, but there is no redirect to it.
- `/?author=N`: now answered with a 404, not a redirect to the home page.
- `/<category>/` → its real address (302): not needed while the category base
  is stripped, as `/articles/`, `/reviews/` and so on are the real addresses.

## Former slugs (list version 3)

WordPress's own old-slug redirect (`wp_old_slug_redirect`) is switched off:
with Rank Math off, the only redirects left are core's canonical ones. These
former addresses are in the Rank Math list instead (regex, 301):

- `essence-islamic-civilization` → `/articles/essence-of-islamic-civilization/`
- `islam-and-the-problem-of-israel-<chapter>` and `islam-problem-israel-<chapter>`
  → `/books/islam-and-the-problem-of-israel/<chapter>/`
