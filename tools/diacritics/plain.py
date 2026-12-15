"""Copy a book folder with every mark taken off the letters of its chapter files.

Usage: python3 plain.py BOOK_DIR OUT_DIR

forms.py leaves out words already written with marks, so for a book whose text
already carries some (from a PDF's text layer or from repairs), run forms.py
and missed.py on this copy to see every word."""
import os, shutil, sys, unicodedata
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import markdown_paths, read_text, write_text

src, out = sys.argv[1:]
os.makedirs(out, exist_ok=True)
for p in markdown_paths(src):
    if p.is_file():
        t = unicodedata.normalize('NFD', read_text(p))
        t = ''.join(c for c in t if not unicodedata.combining(c))
        # This is an editorial working copy, never a deployable source.
        (Path(out) / p.with_suffix('.md').name).write_text(unicodedata.normalize('NFC', t), encoding='utf-8')
    elif os.path.isfile(p):
        shutil.copy(p, out)
