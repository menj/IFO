# Records every repair made by apply.py in tools/sources/fixes.json, under the chapter file it falls in.
import json, re, glob, os, sys
SLUG = 'the-ethics-of-reason-and-the-ethics-of-life'; R = sys.argv[1]
log = json.load(open('fixed.json'))['log']
texts = {os.path.basename(f): re.sub(r'\s+', ' ', open(f).read()) for f in sorted(glob.glob(f'{R}/content/books/{SLUG}/0*.md'))}
fx = json.load(open(f'{R}/tools/sources/fixes.json'))
for k in [k for k in fx if k.startswith(SLUG + '/')]: del fx[k]
out = {}
for cat, old, new in log:
    if cat == 'none' or old == new: continue
    n = re.sub(r'\s+', ' ', new); probe = n[:60].strip()
    where = [k for k, t in texts.items() if probe and probe in t]
    k = where[0] if where else '03-the-ethics-of-life.md'
    key = f'{SLUG}/{k}' + (' (printed misspellings)' if cat in ('misspelling', 'printed') else '')
    out.setdefault(key, []).append([re.sub(r'\s+', ' ', old), n])
for k in sorted(out): fx[k] = out[k]
json.dump(fx, open(f'{R}/tools/sources/fixes.json', 'w'), ensure_ascii=False, indent=1)
open(f'{R}/tools/sources/fixes.json', 'a').write('\n')
