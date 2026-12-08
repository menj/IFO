# The Hijrah: from the scan to chapter files

These scripts produced `content/books/the-hijrah/` from a scan of al-Faruqi's *The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung* (Islamabad: National Hijra Council, 1405 A.H./1985 A.C., first edition). The scan has 85 PDF pages: the cover and title pages, the text from PDF page 9 to 81 and the endnotes on pages 82–85. Book page = PDF page. Needs Python 3 with `pdfplumber` and `Pillow`, `hunspell` with the `en_US` and `en_GB` dictionaries, `pdftoppm`, and `tesseract` with the Latin-script model (`tools/diacritics/lat.sh`).

The book has three chapters. The second is divided into two lettered parts (`## A.`), numbered sections (`###`), lettered subsections (`####`) and numbered points (`#####`); in the print these are run-in headings, set apart here. The 31 endnotes are given at the end of the chapter that refers to them.

## Steps

Work in a folder of your choice holding the PDF. `T` is this folder, `D` is `tools/diacritics`.

1. **Second reading**: Tesseract's Latin-script model reads every page; it keeps the macrons and gives each word's box. Page images go to `work/img`, words to `work/tsv`.

   ```sh
   seq 1 85 | xargs -P 4 -I{} bash $D/lat.sh work book.pdf {}
   ```

2. **Merge** the two readings word by word into `merge.json`. The base is the scan's own text layer, which reads English well but loses marks and misreads Arabic terms; a word `hunspell` does not know is replaced by the Latin reading of the same place where the two are alike and the Latin word is known, or agreed on elsewhere in the book. On a few pages (24, 62, 64, 66, 70, 78) the text layer's boxes are on another scale and are fitted to the Latin reading's.

   ```sh
   python3 $T/merge.py book.pdf work/tsv 9 85 merge.json
   ```

3. **Join** the pages into paragraphs, unrepaired, to `joined.md` (kept as `tools/sources/the-hijrah/joined.md`). Each paragraph starts with its page (`<12> `); an indented line starts a paragraph, and a hyphen at the end of a line is kept unless `hunspell` knows the joined word.

   ```sh
   python3 $T/join.py merge.json joined.md
   ```

4. **Check**: `doubts.py` lists every doubtful word with its context, `check.py` makes sheets of them beside their place in the scan, and `show.py` crops any word (`show.py merge.json work/img out.png 63:Muhajirun`). The repairs found this way are in `fixes.py`. The endnotes were read from the page images into `notes.md`.

5. **Chapters**: `build.py` applies the repairs, closes the space the print sets before `; ? !`, makes the quotation marks uniform (the OCR reads the print's double quotes as runs such as `‘‘` and `““`, and the text layer has straight apostrophes), sets the headings (`HEADS`), turns the note numbers into `[^n]` markers and writes the three files and `book.json`. Each entry in `FIX` must match exactly once; entries in `ALL` are applied wherever they occur. Kinds: `ocr` (misread letters and words), `scrambled` (a line the text layer put out of order), `format`, and `printed` (misspellings in the printed book, corrected on the owner's instruction). `fixlog.py` then lists every repair in `tools/sources/fixes.json`, under the chapter it falls in, the printed misspellings apart.

   ```sh
   python3 $T/build.py joined.md /path/to/IFO
   python3 $T/fixlog.py joined.md /path/to/IFO
   ```

6. **Transliteration**: the marks the print sets on Arabic words (macrons, dots below) are put back with `tools/diacritics`, from the Latin reading and the scan, as settled in `tools/diacritics/books/the-hijrah.json`. Because the text already carries some marks from the repairs, `forms.py` and `missed.py` are run on a copy with every mark taken off (`plain.py`). Run `apply.py` after `fixlog.py`, which replaces the book's entries in `fixes.json`.

   ```sh
   python3 $D/plain.py /path/to/IFO/content/books/the-hijrah plain
   python3 $D/forms.py work plain forms.json
   python3 $D/missed.py plain forms.json missed.json
   python3 $D/review.py work forms.json sheet
   python3 $D/apply.py forms.json $D/books/the-hijrah.json /path/to/IFO/content/books/the-hijrah /path/to/IFO/tools/sources/fixes.json
   ```

## Notes on the print

- The print marks some words in some places and not in others (*muhājir* and *muhajir*, *Muhājirūn* and, in two headings, *Muhajirun*). The marked form is used throughout.
- Its typeface has no accented e or umlaut: it prints *Vergegenwārtigung*, *raison d’ētre*, *matēriel*, *ēmigrēs*. These are given with their proper letters (ä, ê, é).
- It prints *usrāh* and *usār* with a macron; they are kept as printed.
- Neither the text layer nor Tesseract reports the fonts, so the print's italics (Arabic terms, foreign phrases, titles) are not reproduced.
