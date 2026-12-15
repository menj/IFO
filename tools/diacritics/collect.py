"""Collect the printed transliteration of every word of a book from a Latin-script OCR reading.

Usage: python3 collect.py WORK BOOK_DIR > candidates.tsv
WORK holds tsv/<page>.tsv (Tesseract, -l Latin, tsv output); BOOK_DIR the book's chapter files.

Each word of the chapter files is reduced to a key (letters only, no marks, lower case). For every key
that the OCR reads at least once with a macron or a dot below, the line lists the key, the form in the
chapter files, how often the OCR read each marked form, how often it read the word without marks,
and the pages of the marked readings."""
import collections, glob, os, re, sys, unicodedata
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import markdown_paths, read_text, write_text

MARKED = set('āīūĀĪŪḥḤṣṢṭṬḍḌẓẒ')

def key(w):
    w = unicodedata.normalize('NFD', w)
    return ''.join(c for c in w if c.isalpha() and not unicodedata.combining(c)).lower()

def tidy(w):
    """An OCR word as printed: composed, apostrophes as the site writes them, outer punctuation off."""
    w = unicodedata.normalize('NFC', w)
    w = w.replace('ʻ', '‘').replace('ʼ', '’').replace('`', '‘').replace("'", '’')
    return re.sub(r'^[^\w‘’]+|[^\w‘’]+$', '', w)

def main():
    work, book = sys.argv[1], sys.argv[2]
    seen = collections.defaultdict(collections.Counter)    # key -> marked form -> count
    plain = collections.Counter()                           # key -> unmarked readings
    pages = collections.defaultdict(set)
    for f in glob.glob(os.path.join(work, 'tsv', '*.tsv')):
        page = int(os.path.basename(f)[:-4])
        for line in open(f, encoding='utf-8'):
            c = line.rstrip('\n').split('\t')
            if len(c) < 12 or c[0] != '5' or not c[11].strip():
                continue
            for part in re.split(r'[-—–/]', tidy(c[11])):
                w = tidy(part); k = key(w)
                if len(k) < 2:
                    continue
                if any(ch in MARKED for ch in w):
                    seen[k][w] += 1; pages[k].add(page)
                else:
                    plain[k] += 1

    text = collections.defaultdict(collections.Counter)
    for f in markdown_paths(book):
        for w in re.findall(r"[\w‘’]+", read_text(f)):
            w = w.strip('‘’')
            text[key(w)][w] += 1

    for k in sorted(seen, key=lambda k: -sum(seen[k].values())):
        if k not in text:
            continue
        print('\t'.join([k, ' '.join(f'{w}:{n}' for w, n in text[k].most_common()),
                         ' '.join(f'{w}:{n}' for w, n in seen[k].most_common()), str(plain[k]),
                         ','.join(map(str, sorted(pages[k])[:12]))]))


if __name__ == '__main__':
    main()
