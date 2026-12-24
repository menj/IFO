# The Great Asian Religions, Part Four: from the scan to chapter files

These scripts produced `content/books/the-great-asian-religions/` from a scan of *The Great Asian Religions: An Anthology*, compiled by Wing-tsit Chan, Isma‘il Rāgī al Fārūqī, Joseph M. Kitagawa and P. T. Raju (New York: Macmillan, 1969). The PDF has 440 pages. Only **Part Four, "Islam"**, by al Faruqi, is published: PDF pages 329–399 (printed pages 307–377; printed page = PDF page − 22), that is, the Introduction and Chapters 26–31. Parts One to Three are by the other compilers and are left out, as are the bibliography and glossary at the end of the volume, which cover all four parts.

Needs Python 3 with `pdfplumber` and `Pillow`, `hunspell` with the `en_US` dictionary, `pdftoppm`, and `tesseract` with the Latin-script model (`tools/diacritics/lat.sh`).

## Steps

`T` is this folder, `D` is `tools/diacritics`.

1. **Reading**: `seq 326 402 | xargs -P 4 -I{} bash $D/lat.sh work book.pdf {}` gives the page images (`work/img`) and the words with their boxes (`work/tsv`).
2. **Draft**: `python3 $T/lines.py book.pdf work draft.md` puts the columns in order, finds paragraphs and italics (by slant), and sets each difference from the scan's own text layer as `⟦reading¦layer⟧`. `¶` is an indented line, `§` a line after a gap.
3. **Settle**: `python3 $T/settle.py draft.md settled.md` decides the differences `hunspell` can decide, restores the transliteration marks listed in `marks.py` (each read from the scan), rejoins hyphenated words and parts words run together.
4. **Build**: `python3 $T/build.py settled.md --write` applies `fixes.py` (repairs by page, headings, misspellings in the print, and last repairs on the finished text), writes the chapters and `book.json`, and lists every repair in `tools/sources/fixes.json`. It reports any repair that no longer matches and anything left open. Without `--write` it only reports.

`draft.md` and `settled.md` are kept in `tools/sources/the-great-asian-religions/`.

## Notes on the print

- The commentary that opens each chapter stands between two small squares in the print; here it is the text before the first heading.
- Headings printed in capitals are given in upper and lower case, as in the book's table of contents.
- The print marks some words in one place and not in another (*ṣalāt* and *salāt*, Ādam and Adam); each stands as printed. "Báqillānī" (p. 372), an odd accent for a macron, is given as Bāqillānī.
- Citations that look doubtful (for example "8:72, 489", "Norman Daniels") are left as printed.
