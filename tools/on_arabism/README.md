# On Arabism: from the scanned PDF to chapter files

These scripts produced `content/books/on-arabism/` from the scan of Al Faruqi's *On Arabism: ‘Urubah and Religion* (Djambatan, Amsterdam, 1962) at `/wp-content/pdf/books/on-arabism-urubah-and-religion.pdf`. Needs `pdftoppm` (poppler), `tesseract` (English model), `hunspell` with en_GB/en_US dictionaries, and Python 3 with numpy, scipy and Pillow.

They are adapted from `tools/christian_ethics/`. The differences: each PDF page shows two pages of the book, and the notes are printed together at the end of each chapter, not at the foot of the page.

## Steps

Work in a folder of your choice (`AR_WORK`, default `ar`). `T` is this folder.

1. **Pages**: rasterize the 149 PDF pages at 200 dpi in greyscale, then split and clean them:

   ```sh
   pdftoppm -r 200 -gray on-arabism.pdf $AR_WORK/img/p
   python3 $T/split.py $AR_WORK/img $AR_WORK/pg
   ```

   `split.py` cuts each scan at the gutter into two pages in reading order and deskews each one. Printed page *n* is split page *n* + 11 (the preface, pages ix–xi, is 008–010).

2. **OCR** each page, enlarged to 400 dpi, with Tesseract in block mode and character boxes:

   ```sh
   ls $AR_WORK/pg | cut -c1-3 | xargs -P 4 -n 1 $T/ocr.sh
   ```

3. **Convert** into one Markdown file per chapter of `book.json`, unrepaired:

   ```sh
   python3 $T/build.py $AR_WORK/ocr /path/to/IFO/content/books/on-arabism/book.json /path/to/IFO/tools/sources/on-arabism
   ```

   `sections.json` gives the split pages of each chapter. `build.py` drops page numbers and the scanner noise at the foot of the pages, joins the lines (line-end hyphens by how the book itself spells the word, counted by `make_hyphens.py` into `hyphen_counts.json`), sets the section headings, separates the chapter's notes from its text, finds the superscript note numbers on the page images (`supers.py`, read by `supnum.py`; `supnum_cache.json` keeps the readings) and pairs markers with notes through each chapter. `manual.json` holds what was checked on the page images: markers to drop or add, note starts the OCR misread, noise lines, and every section heading as printed (transcribed from the contents and the pages, with its level). The build reports, per chapter, the markers and notes it found; `marksheet.py` and `gapfind.py` make the check sheets.

   The Acknowledgement (one paragraph, split page 003) is not built; `01-acknowledgement.md` was typed from the page image.

4. **Repair** OCR errors and record each one:

   ```sh
   python3 $T/post.py /path/to/IFO/tools/sources/on-arabism /path/to/IFO/content/books/on-arabism /path/to/IFO/tools/sources/fixes.json $T/manual_text.json
   ```

   `post.py` applies, in order: exact pairs per file, the mechanical rules (quote marks read double, misread "Ibid.", specks read as punctuation, tildes, underscores or stray letters, a dash read as hyphens or tildes), word fixes for every file (`"*"`), exact pairs for what the rules leave (`"late"`), then the printed misspellings (`"printed"`). Every fix was checked against the page images or is certain from the context (for example `Qur’an` read as `Our’an`, `g` read for an italic `q` in transliterations). Every change is written to `tools/sources/fixes.json` under `on-arabism/<file>`.

## Rules and limits

The wording is the book's. OCR errors are corrected, and so are the misspellings printed in the book itself (e.g. "socalled" → so-called, "accomodate" → accommodate, "Newmann" → Newman, "Epimenedes" → Epimenides), on the owner's instruction: they are the `"printed"` list in `manual_text.json`, logged in `fixes.json` under `on-arabism/<file> (printed misspellings)`. Grammar, wording and punctuation are not changed.

- The notes are as printed, with three exceptions:
  - Chapter Three: note 117 has no marker in the text. It is listed with the notes, without a link back.
  - Chapter Four: the printed notes repeat the numbers 53 to 57 (two runs of 53–57). The site numbers the notes in sequence, so from the second run on, every note number in that chapter is five higher than in print. Note 1 belongs to the heading of section I and is placed there.
  - Chapter Five: notes 10 and 11 have no marker in the text. They are listed with the notes, without a link back.
- The Arabic script is left out; transliterated Arabic is kept. Transliteration marks are lost in OCR at this scan's resolution and are not restored; ‘ayn and hamza appear as ‘ and ’ where the OCR kept them. Italics are not marked, apart from a few words in the headings.
- Indented quotations are set as ordinary paragraphs, except the three-line syllogism in Chapter One, set as a quotation.
- The two indexes (printed pages 277–286) refer to the book's page numbers and are not included.
