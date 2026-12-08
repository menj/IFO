# The Ethics of Reason and the Ethics of Life: from the PDF to chapter files

These scripts produced `content/books/the-ethics-of-reason-and-the-ethics-of-life/` from al-Faruqi's M.A. thesis, *The Ethics of Reason and the Ethics of Life (Kantian and Nietzschean Ethics)* (Indiana University, May 1949). The PDF (113 pages) is not a scan: it is a retyping of the typescript, apparently made from a poor OCR reading of it. Its text layer is therefore exact, but what it says is full of misread letters, stray fragments, doubled and dropped lines. Needs Python 3 with `pdfplumber`.

The typescript has no section headings. The text is divided into two parts where the discussion of Kant ends (PDF page 53), and the parts are named from the thesis's own title and subtitle.

## Steps

Work in a folder of your choice holding the PDF. `T` is this folder.

1. **Words**: each word of the PDF with its font and size, to `pages.json`. Body text is 12pt Times; footnotes are 10pt; raised note numbers are 7.2pt (or Calibri 6pt); the Italic and Bold fonts mark emphasis.

   ```sh
   python3 $T/extract.py thesis.pdf
   ```

2. **Join** the pages into paragraphs, unrepaired, to `joined.md` (kept as `tools/sources/the-ethics-of-reason-and-the-ethics-of-life/joined.md`). Each paragraph starts with the PDF page it is on (`<53> `); indented verse becomes `>` quotation lines; footnotes are named after the PDF page they stand on (`[^p33-1]`), and the notes numbered through the opening pages keep their numbers. A typed "(1)" in the text is linked to the note of that page when there is one. `convert.py` holds the word-to-Markdown rules that `join.py` uses.

   ```sh
   python3 $T/join.py
   ```

3. **Repair**: `fixes1.py` to `fixes10.py` list the repairs in page order, and `fixes11.py` the readings of the original typescript (see below), each as (text as typed, repaired text, kind). Every one must match the text exactly once, or `apply.py` reports it. Repairs restore what the thesis says: the reading is taken from the context and, for quotations, from the works quoted (Kant, Schopenhauer's *Basis of Morality*, Schiller, Nietzsche in the Levy translations, the King James Bible). Kinds: `ocr` (misread letters and words), `scrambled` (stray fragments, doubled or misplaced lines), `format` (spacing, joined words, page breaks inside a paragraph), `note` (footnote lines typed into the text), and `printed`/`misspelling` (words misspelt in the thesis itself). Passages that cannot be restored with certainty are left as they are. The result goes to `fixed.json`.

   ```sh
   python3 $T/apply.py
   ```

4. **Chapters**: write the three files and `book.json` into the repository, joining paragraphs split by a page break and putting each chapter's footnotes at its end:

   ```sh
   python3 $T/build.py /path/to/IFO
   ```

5. **Log**: list every repair in `tools/sources/fixes.json` under the chapter file it falls in, with the misspellings typed in the thesis under keys ending in "(printed misspellings)":

   ```sh
   python3 $T/fixlog.py /path/to/IFO
   ```

## Checked against the typescript

The text was afterwards checked against a scan of the original typescript (Indiana University Libraries). Where the retyped PDF departs from it, the typescript decides: repairs that had brought quotations into line with the works quoted (the King James Bible above all) were put back to what al-Faruqi typed, a clause supplied from the Bible that the typescript does not have was removed, and `fixes11.py` (kind `typescript`) restores words the PDF dropped or changed and the handwritten corrections it missed.
