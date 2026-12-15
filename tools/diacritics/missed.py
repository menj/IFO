"""Words of a book's chapter files that forms.py gave no marks but that may be Arabic: not English
(hunspell), or written with ‘ or ’ inside. Writes a forms-style JSON (form = the plain key) for review.py.

Usage: python3 missed.py BOOK_DIR FORMS.json OUT.json"""
import collections, json, os, re, subprocess, sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import markdown_paths, read_text, write_text
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from collect import key

book, forms, out = sys.argv[1:]
F = json.load(open(forms))
text = collections.defaultdict(collections.Counter)
for f in markdown_paths(book):
    if f.is_file():
        body = re.sub(r'\[\^[^\]]*\]', ' ', read_text(f))
        for w in re.findall(r"[\w‘’]+", body):
            w = re.sub(r'’s$', '', w.strip('‘’'))
            if w.isalpha() or re.search(r'\w[‘’]\w', w):
                text[key(w)][w] += 1
cands = [k for k in text if k not in F and len(k) > 2 and all(c.isascii() for f in text[k] for c in f if c.isalpha())]
unknown = set(subprocess.run(['hunspell', '-d', 'en_GB,en_US', '-l'], input='\n'.join(w for k in cands for w in text[k]),
                             capture_output=True, text=True).stdout.split())
res = {}
for k in cands:
    forms_k = list(text[k])
    if any(w in unknown for w in forms_k) or any(re.search(r'\w[‘’]\w', w) for w in forms_k):
        res[k] = {'form': forms_k[0], 'n': sum(text[k].values()), 'text': dict(text[k])}
json.dump(res, open(out, 'w'), ensure_ascii=False, indent=1)
print(len(res), 'words to look at')
