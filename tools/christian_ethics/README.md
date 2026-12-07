# Christian Ethics: from the scanned PDF to chapter files

These scripts produced `content/books/christian-ethics/` from the scan of al-Faruqi's *Christian Ethics* (1967) at `/wp-content/pdf/books/christian-ethics-historical-and-systematic-analysis-of-its-dominant-ideas.pdf`. Needs `pdftoppm` (poppler), `tesseract`, and Python 3 with numpy, scipy and Pillow.

## Steps

Work in a folder of your choice (`CE_WORK`, default `ce`), with the PDF saved there as `ce.pdf`.

1. **OCR** each page at 400 dpi in greyscale, with Tesseract in block mode (`--psm 6`) and character boxes:

   ```sh
   export CE_WORK=ce
   seq 1 345 | xargs -P 8 -n 1 tools/christian_ethics/ocr.sh
   ```

2. **Convert** the hOCR into one Markdown file per section of `book.json`, unrepaired:

   ```sh
   python3 tools/christian_ethics/build.py $CE_WORK/ocr content/books/christian-ethics/book.json tools/sources/christian-ethics
   ```

   `build.py` joins lines and hyphenated words (`hyphen_counts.json`: how the book itself spells each word), sets headings from `headings.json`, marks indented quotations with `>`, and finds the superscript note numbers on the page images (`supers.py`, read by `supnum.py`). Markers are matched to the notes in order; `manual.json` holds the corrections checked against the page images (markers the detector missed or invented, notes whose number the OCR misread).

3. **Repair** OCR errors and record each one:

   ```sh
   python3 tools/christian_ethics/post.py tools/sources/christian-ethics content/books/christian-ethics tools/sources/fixes.json tools/christian_ethics/manual_text.json
   ```

   `post.py` applies the word corrections in `manual_text.json` (per file, and `"*"` for every file), then mechanical rules for scan artefacts (a cluster of quote marks read for one, misread "Ibid.", specks read as full stops, stray bars). Every change is written to `tools/sources/fixes.json` under `christian-ethics/<file>`; a correction that no longer matches stops the run.

The helpers `sheet.py`, `tokcrop.py`, `rangecrop.py`, `gapcrop2.py` and `spell.py` make contact sheets of page-image crops for proofreading suspect words and note markers.

## Rules

The wording is the book's. OCR errors are corrected, and so are the misspellings printed in the book itself (e.g. "Chirstianity", "Isreal", "Rienhold"), on the owner's instruction: they are the `"printed"` list in `manual_text.json`, logged in `fixes.json` under `christian-ethics/<file> (printed misspellings)`. Grammar and wording are not changed. Italics are not recovered by the OCR and are not marked.
