"""Record the repairs made by normalize.py and build.py in tools/sources/fixes.json,
under the chapter file each falls in. Quote marks made uniform and the
formatting entries (headings, the footnote marker) are not listed.
Usage: python3 fixlog.py /path/to/IFO   (run in the folder holding joined.md, normal.md and the logs)"""
import json, re, sys
SLUG = 'islam-and-the-problem-of-israel'; R = sys.argv[1]
files = [f"{i:02d}-{c['slug']}.md" for i, c in enumerate(json.load(open(f'{R}/content/books/{SLUG}/book.json'))['chapters'], 1)]

def chapters(text):
    """Start offset of each chapter in text."""
    return [m.start() for m in re.finditer(r'(?m)^=== CHAPTER ', text)]

def locate(text, starts, old, used):
    """File of the first not yet used occurrence of old in text."""
    pos = text.find(old)
    while pos != -1 and (old, pos) in used:
        pos = text.find(old, pos + 1)
    if pos == -1:
        return files[-1]
    used.add((old, pos))
    return files[max(i for i, s in enumerate(starts) if s <= pos)]

out = {}
def add(text, entries):
    starts, used = chapters(text), set()
    for kind, old, new in entries:
        if kind in ('quotes', 'format') or old == new:
            continue
        key = f'{SLUG}/{locate(text, starts, old, used)}' + (' (printed misspellings)' if kind == 'printed' else '')
        out.setdefault(key, []).append([re.sub(r'\s+', ' ', old), re.sub(r'\s+', ' ', new)])

add(open('joined.md').read(), json.load(open('normal_log.json')))
add(open('normal.md').read(), json.load(open('fixed_log.json')))
fx = json.load(open(f'{R}/tools/sources/fixes.json'))
for k in [k for k in fx if k.startswith(SLUG + '/')]:
    del fx[k]
for k in sorted(out):
    fx[k] = out[k]
json.dump(fx, open(f'{R}/tools/sources/fixes.json', 'w'), ensure_ascii=False, indent=1)
open(f'{R}/tools/sources/fixes.json', 'a').write('\n')
print(sum(len(v) for v in out.values()), 'repairs in', len(out), 'keys')
