"""Write the printed transliteration marks into a book's chapter files and log each change.

Usage: python3 apply.py FORMS.json OVERRIDES.json BOOK_DIR FIXES.json

FORMS.json comes from forms.py. OVERRIDES.json (tools/diacritics/books/<book>.json) holds what the
review of the scan settled: "reject" (keys whose proposed marks are not printed), "forms" (key ->
marked form, lower case, letters only) and "words" (an exact word of the text -> its marked form, for
"words that share a key with another, such as ‘Amir and amir), "keep" (phrases left unmarked, such as
the French à la) and "ocr" (pairs of exact text, matched as
whole words, that repair misreadings found during the review; applied first). Each word keeps its own
case and its ‘ and ’. Every mark is listed in FIXES.json under "<book>/<file> (transliteration)", every
repair under "<book>/<file>"."""
import collections, json, os, re, sys, unicodedata
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import markdown_paths, read_text, write_text
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from collect import key

WORD = re.compile(r"‘?[A-Za-z]+(?:[‘’'][A-Za-z]+)*")

def mark(word, form):
    """word with the marks of form (lower case, letters only) put on its letters."""
    letters = [unicodedata.normalize('NFD', c) for c in form]
    out, i = [], 0
    for c in word:
        if c.isalpha():
            m = letters[i][1:] if i < len(letters) else ''
            out.append(unicodedata.normalize('NFC', c + m)); i += 1
        else:
            out.append(c)
    return ''.join(out)

def main():
    forms, over, book, fixes = sys.argv[1:]
    F = {k: v['form'] for k, v in json.load(open(forms)).items()}
    O = json.load(open(over))
    for k in O.get('reject', []):
        F.pop(k, None)
    F.update(O.get('forms', {}))
    W = O.get('words', {})
    slug = os.path.basename(os.path.normpath(book))
    log = {}
    for p in markdown_paths(book):
        f = p.with_suffix('.md').name  # retain historical OCR log keys
        t = read_text(p)
        changes = collections.Counter(); repairs = []
        for old, new in O.get('ocr', []):
            pat = re.compile(r"(?<![\w‘’'])" + re.escape(old) + r"(?![\w])")
            n = len(pat.findall(t))
            if n:
                t = pat.sub(lambda m: new, t); repairs += [[old, new]] * n

        def sub(m):
            w = m.group(0)
            if w in W:
                new = W[w]
            else:
                k = key(w)
                if k in F and len(F[k]) == len(k):
                    new = mark(w, F[k])
                elif w[-2:] in ('’s', "'s") and key(w[:-2]) in F:
                    new = mark(w[:-2], F[key(w[:-2])]) + w[-2:]
                else:
                    return w
            if new != w:
                changes[(w, new)] += 1
            return new

        # Leave footnote labels ([^p49-1]), link targets and the "keep" phrases alone.
        keep = ''.join('|' + re.escape(k) for k in O.get('keep', []))
        parts = re.split(r'(\[\^[^\]]*\]|\]\([^)]*\)' + keep + ')', t)
        t2 = ''.join(s if i % 2 else WORD.sub(sub, s) for i, s in enumerate(parts))
        if t2 != read_text(p):
            write_text(p, t2)
        if changes:
            log[f'{slug}/{f} (transliteration)'] = [[a, b] for (a, b), n in sorted(changes.items())]
        if repairs:
            log[f'{slug}/{f}'] = repairs
        print(f, sum(changes.values()), 'words marked')
    fx = json.load(open(fixes))
    for k, v in log.items():
        old = fx.get(k, [])
        seen = {tuple(x) for x in old}
        fx[k] = old + [x for x in v if tuple(x) not in seen]
    json.dump(fx, open(fixes, 'w'), ensure_ascii=False, indent=1)
    open(fixes, 'a').write('\n')

if __name__ == '__main__':
    main()
