# Islam and the Problem of Israel: from the scan to chapter files

These scripts produced `content/books/islam-and-the-problem-of-israel/` from the Internet Archive scan of al-Faruqi's *Islam and the Problem of Israel* (first published London: Islamic Council of Europe, 1980; the scan is of the 2003 edition, Kuala Lumpur: The Other Press). The scan has 140 PDF pages; the text runs from PDF page 11 to 124 (book page = PDF page − 10), followed by the index, which is not reproduced. Needs Python 3 with `pdfplumber`, `hunspell` with the `en_GB` and `en_US` dictionaries and, for the check reading, `pdftoppm` and `tesseract`.

The book has ten chapters with lettered sections (`## A. …`) and numbered subsections (`### 1. …`), and one footnote (in Chapter VI).

## Steps

Work in a folder of your choice holding the PDF. `T` is this folder.

1. **Lines**: the scan's text layer (the Internet Archive's OCR), grouped into lines with their position and size, to `pages.json`.

   ```sh
   python3 $T/extract.py book.pdf
   ```

2. **Join** the pages into chapters and paragraphs, unrepaired, to `joined.md` (kept as `tools/sources/islam-and-the-problem-of-israel/joined.md`). Running heads and page numbers are dropped; a hyphen at the end of a line is kept or removed by asking `hunspell` whether the joined word is a word.

   ```sh
   python3 $T/join.py
   ```

3. **Normalise**: quotation marks the OCR read as pairs of single quotes become double quotes; spaces shifted by a letter (`ofJ ews`) and words run together (`asa`) are separated, with `hunspell` as the judge. Result in `normal.md`, each change in `normal_log.json`.

   ```sh
   python3 $T/normalize.py
   ```

4. **Check reading**: `ocr.sh` reads every page again with Tesseract. The two readings were compared word by word, and the earlier text of Chapters I–VIII on the old site served as a third witness; where they differ, the page image decides. The repairs found this way are in `fixes.py`.

   ```sh
   seq 11 124 | xargs -P 4 -I{} bash $T/ocr.sh book.pdf {}
   ```

5. **Chapters**: apply `fixes.py` and write the ten files and `book.json` into the repository. Each entry in `FIX` must match exactly once; entries in `ALL` are applied wherever they occur. Kinds: `ocr` (misread letters and words), `scrambled` (fragments in the wrong place), `format` (headings, the footnote marker), and `printed` (misspellings in the printed book, corrected on the owner's instruction).

   ```sh
   python3 $T/build.py /path/to/IFO
   ```

6. **Log**: list every repair in `tools/sources/fixes.json` under the chapter file it falls in, with the printed misspellings under keys ending in "(printed misspellings)". The quotation marks made uniform in step 3 are not listed.

   ```sh
   python3 $T/fixlog.py /path/to/IFO
   ```

## Transliteration

The book prints Arabic names and terms with macrons and dots under letters (*Qur’ān*, *Fālūjah*). The scan's text layer loses them, as in *On Arabism*, and they are not restored: names are given in plain letters, with ‘ for *‘ayn* and ’ for *hamzah*. French accents, which the text layer keeps, stand as printed.
