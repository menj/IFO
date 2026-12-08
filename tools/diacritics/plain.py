"""Copy a book folder with every mark taken off the letters of its chapter files.

Usage: python3 plain.py BOOK_DIR OUT_DIR

forms.py leaves out words already written with marks, so for a book whose text
already carries some (from a PDF's text layer or from repairs), run forms.py
and missed.py on this copy to see every word."""
import os, shutil, sys, unicodedata

src, out = sys.argv[1:]
os.makedirs(out, exist_ok=True)
for f in os.listdir(src):
    p = os.path.join(src, f)
    if f.endswith('.md'):
        t = unicodedata.normalize('NFD', open(p, encoding='utf-8').read())
        t = ''.join(c for c in t if not unicodedata.combining(c))
        open(os.path.join(out, f), 'w', encoding='utf-8').write(unicodedata.normalize('NFC', t))
    elif os.path.isfile(p):
        shutil.copy(p, out)
