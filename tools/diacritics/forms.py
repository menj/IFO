"""Work out the printed transliteration of each Arabic word of a book.

Usage: python3 forms.py WORK BOOK_DIR OUT.json [--map ş=ṣ,ä=ā ...]

For every occurrence of a word in the Latin-script OCR (WORK/tsv) the marks are taken from the OCR
reading (macrons) and from the scan (dots below, found by dots.py). The marks of all occurrences of a
word are pooled: a mark is kept at a letter when it is seen there in at least a fifth of the
occurrences, and at least twice unless the word occurs at most three times; a dot below a letter
of an English word must be seen twice and in half its occurrences. Only words that occur in
the chapter files are kept, and words already written there with accented letters (French, German)
are left out. OUT.json maps each word's key to its marked form in lower case and the evidence."""
import collections, json, os, re, subprocess, sys, unicodedata
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import markdown_paths, read_text, write_text
import numpy as np
from PIL import Image
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from collect import key
from sheet import words
from dots import dots_below

DOT, MACRON = '̣', '̄'

def letters(w):
    """(base letter, set of combining marks) for each letter of w."""
    out = []
    for c in unicodedata.normalize('NFD', w):
        if unicodedata.combining(c):
            if out:
                out[-1][1].add(c)
        elif c.isalpha():
            out.append([c, set()])
    return out

def main():
    args = sys.argv[1:]
    mp = {}
    if '--map' in args:
        i = args.index('--map')
        mp = dict(p.split('=') for p in args[i + 1].split(',')); del args[i:i + 2]
    work, book, out = args
    text = collections.defaultdict(collections.Counter)
    for f in markdown_paths(book):
        if f.is_file():
            for w in re.findall(r"[\w‘’]+", read_text(f)):
                text[key(w)][w.strip('‘’')] += 1
    n = collections.Counter()
    marks = collections.defaultdict(lambda: collections.defaultdict(collections.Counter))
    pages = collections.defaultdict(list)
    img, cur = None, None
    for page, x, y, w, h, t in words(work):
        for a, b in mp.items():
            t = t.replace(a, b)
        k = key(t)
        if k not in text or len(k) < 2:
            continue
        if any(not c.isascii() and c.isalpha() for f in text[k] for c in f):
            continue
        L = letters(t)
        if len(L) != len(k):
            continue
        if re.search('[hsdtzHSDTZ]', t):
            if cur != page:
                img = np.array(Image.open(os.path.join(work, 'img', f'{page}.png')).convert('L')); cur = page
            plain = ''.join(b for b, _ in L)
            for i in dots_below(img, (x, y, w, h), plain):
                L[i][1].add(DOT)
        n[k] += 1
        if any(m for _, m in L):
            pages[k].append(page)
        for i, (_, m) in enumerate(L):
            for c in m:
                if c in (DOT, MACRON):
                    marks[k][i][c] += 1
    english = set(subprocess.run(['hunspell', '-d', 'en_GB,en_US', '-G'], input='\n'.join(marks), capture_output=True, text=True).stdout.split())
    res = {}
    for k in marks:
        keep = {}
        for i, cnt in marks[k].items():
            for c, m in cnt.items():
                if c == DOT and k in english and (m < 2 or m < 0.5 * n[k]):
                    continue
                if m >= max(1, 0.2 * n[k]) and (m >= 2 or n[k] <= 3):
                    keep.setdefault(i, []).append(c)
        if not keep:
            continue
        form = ''.join(unicodedata.normalize('NFC', ch + ''.join(sorted(keep.get(i, [])))) for i, ch in enumerate(k))
        res[k] = {'form': form, 'n': n[k], 'marks': {str(i): dict(c) for i, c in marks[k].items()},
                  'text': dict(text[k]), 'pages': sorted(set(pages[k]))[:20]}
    json.dump(res, open(out, 'w'), ensure_ascii=False, indent=1)
    print(len(res), 'words with marks')

if __name__ == '__main__':
    main()
