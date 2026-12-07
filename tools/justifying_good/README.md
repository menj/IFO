# On Justifying the Good: from the scanned typescript to chapter files

These scripts produced `content/books/on-justifying-the-good/` from the microfilm copy of al-Faruqi's Ph.D. dissertation, *On Justifying the Good* (Indiana University, 1952): a typescript of 348 PDF pages with footnotes at the foot of each page, numbered from 1 on each page. Needs `pdftoppm` and `pdftotext` (poppler), `tesseract` (English model), `hunspell` with en_GB/en_US dictionaries, and Python 3 with numpy, scipy and Pillow.

The PDF carries a text layer of its own from the microfilm vendor. Tesseract reads the typescript better on the whole, but the two disagree often enough that each Tesseract word is checked against the text layer and the better reading kept. The vendor's line at the foot of every page ("Reproduced with permission of the copyright owner…") is dropped.

## Steps

Work in a folder of your choice (`JG_WORK`, default `jg`) holding the PDF as `jg.pdf`. `T` is this folder.

1. **Pages and OCR**: each page as a 300 dpi greyscale image (`pimg/NNN.png`) and Tesseract hOCR with character boxes (`ocr/NNN.hocr`):

   ```sh
   seq 1 348 | xargs -P 4 -n 1 $T/ocr.sh
   ```

2. **Text layer**: the PDF's own words and their boxes, to `abbyy.json`:

   ```sh
   python3 $T/textlayer.py $JG_WORK
   ```

3. **Convert** into one Markdown file per section of `book.json`, unrepaired:

   ```sh
   python3 $T/build.py /path/to/IFO/content/books/on-justifying-the-good/book.json /path/to/IFO/tools/sources/on-justifying-the-good
   ```

   `page.py` reads a page: it finds the typed rule above the footnotes (`rule.py`), finds the raised note numbers on the page image, reads underlining as italics and lays out indented quotations. `build.py` joins the pages of each section, leaves out the section's own title lines and sets the headings listed in `sections.json`. Footnotes get labels of their own (`[^p33-2]`: PDF page 33, second note); the importer numbers them through each chapter. `--only SLUG` rebuilds one section.

4. **Repair** and write the chapter files, recording every repair in `tools/sources/fixes.json`:

   ```sh
   cd $T && python3 post.py ../sources/on-justifying-the-good ../../content/books/on-justifying-the-good ../sources/fixes.json manual_text.json
   ```

## Corrections

- `manual.json`: per PDF page, corrections to the page reading checked on the images (raised note numbers the detector missed or wrongly found, lines that are not text, where the notes start).
- `manual_text.json`: corrections to the text, checked on the page images and read for sense. `"*"` holds whole-word repairs used throughout; `"late"` holds exact replacements per chapter file, applied in order; `"printed"` holds the misspellings typed in the dissertation itself, corrected (spelling only) and listed apart in `fixes.json`.
- `post.py` also applies a few mechanical rules for typewriter OCR slips (a closing quote read as "!", a closing double quote read as an opening one before a note, "op. cit." underlined whole) and joins words underlined one by one into one italic run.
- The author's handwritten corrections on the typescript (words written in or struck out, page numbers filled in by hand) are followed.
- `hand/10-bibliography.md`: the two-column bibliography, which the OCR cannot lay out, transcribed from the page images (pp. 345–348). `post.py` uses a file in `hand/` in place of the OCR output.
- `words.txt`: words the spell check should accept.
