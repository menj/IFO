"""Record the repairs made by build.py in tools/sources/fixes.json, under the
chapter file each falls in. The formatting entries (headings, closing the
space before ; ? !) are not listed.

    python3 fixlog.py JOINED.md /path/to/IFO   (fixed.json beside JOINED.md)"""
import json, os, re, sys

SLUG = 'the-hijrah'
src, R = sys.argv[1], sys.argv[2]
files = [f"{i:02d}-{c['slug']}.md" for i, c in
         enumerate(json.load(open(f'{R}/content/books/{SLUG}/book.json'))['chapters'], 1)]
text = open(src).read()
text = text[:text.index('<82> NOTES')]
# where chapters II and III begin in the joined text
starts = [0, text.index('(SAAS). lgamat al-Hijrah or its Verge') + 8,
          text.index('<79> Igamat Al-Hijrah and World Order')]
used, out = set(), {}
for old, new, kind in json.load(open(os.path.join(os.path.dirname(os.path.abspath(src)), 'fixed.json'))):
    if kind.startswith('format') or old == new:
        continue
    pos = text.find(old)
    while pos != -1 and (old, pos) in used:
        pos = text.find(old, pos + 1)
    if pos == -1:
        f = files[-1]
    else:
        used.add((old, pos))
        f = files[max(i for i, s in enumerate(starts) if s <= pos)]
    key = f'{SLUG}/{f}' + (' (printed misspellings)' if kind == 'printed' else '')
    out.setdefault(key, []).append([re.sub(r'\s+', ' ', old), re.sub(r'\s+', ' ', new)])
fx = json.load(open(f'{R}/tools/sources/fixes.json'))
for k in [k for k in fx if k.startswith(SLUG + '/')]:
    del fx[k]
for k in sorted(out):
    fx[k] = out[k]
json.dump(fx, open(f'{R}/tools/sources/fixes.json', 'w'), ensure_ascii=False, indent=1)
open(f'{R}/tools/sources/fixes.json', 'a').write('\n')
print(sum(len(v) for v in out.values()), 'repairs in', len(out), 'keys')
