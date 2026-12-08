# Transliteration marks: from the scan to the chapter files

The OCR used for the books (a PDF's own text layer, or Tesseract's English model) drops the marks the print sets on transliterated Arabic: macrons (ā ī ū) and dots below (ḥ ṣ ṭ ḍ ẓ). These scripts put them back from the scan, never from what the words "should" be: a word gets only the marks the book itself prints. Needs Python 3 with `Pillow` and `numpy`, `hunspell` (`en_US`, `en_GB`), `pdftoppm` and `tesseract` with the Latin-script model (Debian: `tesseract-ocr-script-latn`).

## Steps

`D` is this folder; `work` a folder of your choice; `BOOK` the book's folder in `content/books/`.

1. **Read** every page with Tesseract's Latin-script model, which keeps macrons and gives each word's box (`work/img`, `work/tsv`).

   ```sh
   seq FIRST LAST | xargs -P 4 -I{} bash $D/lat.sh work book.pdf {}
   ```

2. **Forms**: `forms.py` reduces each word to a key (letters only, lower case) and pools the marks of all its occurrences: the macrons from the Latin reading, the dots below from the scan (`dots.py`). A mark is kept where it is seen in at least a fifth of the occurrences (and at least twice, for words that occur more than three times). Words already written with marks in the chapter files are left out, so where the text already carries some, run it on a copy without marks (`plain.py`). `--map` turns letters the OCR uses for marks (ş, ä) into the printed ones.

   ```sh
   python3 $D/plain.py BOOK plain
   python3 $D/forms.py work plain forms.json [--map ş=ṣ,ä=ā]
   ```

3. **Review**: `review.py` makes sheets showing each proposed form beside two of its images in the scan. `missed.py` lists the words that got no marks but may be Arabic (not English, or written with ‘ or ’), for the same review. `find.py` and `sheet.py` show any word's lines or occurrences. What the review settles goes in `books/<book>.json`:
   - `reject`: keys whose proposed marks are not printed (an English word with a speck under a letter, a French word whose é the OCR read as ē);
   - `forms`: key → marked form, for forms the pooling got wrong or missed;
   - `words`: exact word → its form, for words that share a key with another, or need letters other than marks (d’état);
   - `keep`: phrases left alone (the French *à la*);
   - `ocr`: misreadings found during the review, repaired before marking.

   ```sh
   python3 $D/review.py work forms.json sheet
   python3 $D/missed.py plain forms.json missed.json
   python3 $D/review.py work missed.json missed --keys KEY,KEY
   ```

4. **Apply** the forms to the chapter files. Each word keeps its own case and its ‘ and ’. Every change is listed in `tools/sources/fixes.json` under `<book>/<file> (transliteration)`, every `ocr` repair under `<book>/<file>`.

   ```sh
   python3 $D/apply.py forms.json $D/books/<book>.json BOOK tools/sources/fixes.json
   ```

## The books

- **Al Tawhid**, **Islam and the Problem of Israel** and **The Hijrah**: marks restored as above (`books/`).
- Where a book marks a word in some places and not in others, the marked form is used throughout.
- **On Arabism** prints no macrons or dots below, only ‘ and ’, so there is nothing to restore. *Al Tawhid* prints *Qur’an* without a macron.
- **Christian Ethics** prints its Arabic plain (*Muhasibi*, *Tasawwuf*, *Shari’ah*), the one exception being *maqāmāt*, already in the text. The Latin reading of its scan found instead the French and German accents the OCR had lost or misread (*d’être*, *Händel*, *Rivière*); those are repaired through `tools/christian_ethics/manual_text.json`.
- Articles taken over from the old site have no scan to check against, so they keep the marks they came with.
