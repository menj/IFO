# Al Tawhid: from the scanned PDF to chapter files

These scripts produced `content/books/al-tawhid/` from the scan of al-Faruqi's *Al Tawhid: Its Implications for Thought and Life* (IIIT, second edition 1992) at `/wp-content/pdf/books/al-tawhid-its-implications-for-thought-and-life.pdf`. Needs `pdftoppm` (poppler), `tesseract` (English model), `hunspell` with en_GB/en_US dictionaries, and Python 3 with numpy, scipy and Pillow.

They are adapted from `tools/christian_ethics/`. The difference is the Arabic: most Quranic verses in the notes are printed in Arabic above their English rendering. The Arabic is left out of the site text (owner's instruction), so it is whited out of the page images before the English is read.

## Steps

Work in an empty folder with the PDF saved as `tw.pdf` and linked as `work/ce.pdf` (`supers.py` reads it there). Set `CE_WORK=work` and run the scripts by their path in this folder (`T=.../tools/al_tawhid`).

1. **First pass**, on the raw pages: `seq 1 255 | xargs -P 8 -n 1 $T/ocr1.sh`. Only used to tell English lines from Arabic ones.
2. **Blank the Arabic**: `python3 $T/scan_bands.py PAGE` for each page writes `pimg/bNNN.png`. `arabic.py` finds bands of wide joined strokes (Arabic script) and whites them out, with their vowel marks, unless the first pass read the band as confident English.
3. **Restore English the blanking took**: `python3 $T/restore.py PAGE ...`. It reads every erased band and every touched line again on the raw page and puts back those that are English (`eng_bands.py`, `eng_clip.py`). What was restored in the published run is in `restored_bands.jsonl` and `restored_lines.jsonl`.
4. **OCR**: `$T/redo.sh PAGE` for each page. `spread.py` moves the footnote lines apart (Tesseract merges the closely set notes otherwise), then Tesseract reads the page in block mode (`--psm 6`) with character boxes into `work/ocr/`.
5. **Convert** into one Markdown file per section of `book.json`, unrepaired:

   ```sh
   python3 $T/build.py work/ocr /path/to/IFO/content/books/al-tawhid/book.json /path/to/IFO/tools/sources/al-tawhid
   ```

   `build.py` splits each page at the footnote rule, finds the superscript note numbers on the page image (`supers.py`; the OCR's own raised characters as a second source), finds where each note starts (raised or misread number, indent, short previous line), and pairs markers with notes through each chapter by page. `manual.json` holds the corrections checked on the page images: markers to drop, note starts and joins the layout hides, and the one note printed without a marker (chapter I, note 36). The build reports every marker without a note and every note without a marker; the published run has none. `checkpage.py`, `tokcrop.py`, `crop.sh` and `zoom.py` make the check images.

6. **Repair** OCR errors and record each one:

   ```sh
   BOOK=al-tawhid python3 $T/post.py /path/to/IFO/tools/sources/al-tawhid /path/to/IFO/content/books/al-tawhid /path/to/IFO/tools/sources/fixes.json $T/manual_text.json
   ```

   `manual_text.json` holds the word corrections (per file, and `"*"` for every file), each checked against the page images or certain from the context (for example a misread note number at the start of a note, `nght` for `right`, `g` read for an italic `q` in transliterations). `post.py` adds the mechanical rules of the Christian Ethics run and one more: a full stop printed under a note number and lost by the OCR (every case checked on the images). Every change is written to `tools/sources/fixes.json` under `al-tawhid/<file>`.

## Rules and limits

The wording is the book's. OCR errors are corrected, and so are the misspellings printed in the book itself (e.g. "apolegetics" → apologetics, "Guatama" → Gautama, "Niebur" → Niebuhr), on the owner's instruction: they are the `"printed"` list in `manual_text.json`, logged in `fixes.json` under `al-tawhid/<file> (printed misspellings)`. The misnumbered heading "IV. ETHICS OF CONSUMPTION" is corrected to V, as the contents list it (a per-file entry under `"printed"`). Grammar and wording are not changed.

- The Arabic is left out; the English rendering and the verse reference of each quotation are kept.
- Transliteration marks (ā, ī, ū, ḥ, ṣ, ṭ, ẓ) are lost in OCR at this scan's resolution and are not restored; ʿayn and hamza appear as ‘ and ’ where the OCR kept them. Italics are not marked.
- Indented quotations are set as ordinary paragraphs.
- The index (printed pages 223–228) refers to the book's page numbers and is not included.
