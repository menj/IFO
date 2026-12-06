"""Find English lines partly erased by the Arabic blanking (short erased runs), and restore them from the raw page."""
import sys, os, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import numpy as np
from PIL import Image
import spell
from eng_bands import ocr

def runs(mask, minlen):
    out = []; y = 0
    while y < len(mask):
        if mask[y]:
            s = y
            while y < len(mask) and mask[y]: y += 1
            if y - s >= minlen: out.append((s, y))
        y += 1
    return out

def english(t):
    ws = [w.strip('.,;:()[]"\'“”‘’!?') for w in t.split()]
    ws = [w for w in ws if w]
    good = [w for w in ws if len(w) >= 2 and w.isalpha() and spell.ok(w)]
    return len(good) >= 3 and len(good) >= 0.6 * len(ws), good, ws

def check(p, apply):
    n = '%03d' % p
    raw = np.array(Image.open('pimg/r%s.png' % n).convert('L')); b = np.array(Image.open('pimg/b%s.png' % n).convert('L'))
    diffrow = ((raw < 150) & (b > 200)).sum(axis=1) > 0
    lines = runs((raw < 150).sum(axis=1) > 3, 12)   # text lines of the raw page
    res = []; done = set()
    for s, e in lines:
        if not diffrow[s:e].any() or (s, e) in done:
            continue
        # skip lines that the blanking erased completely (handled as bands)
        inkb = (b[s:e] < 150).sum(); inkr = (raw[s:e] < 150).sum()
        if inkb < 0.15 * inkr or e - s > 70:
            continue
        t = ocr(raw[max(0, s - 6):e + 6])
        eng, good, ws = english(t)
        if eng:
            res.append((p, s, e, round(inkb / inkr, 2), t))
            if apply:
                b[s - 2:e + 2] = raw[s - 2:e + 2]
        done.add((s, e))
    if apply and res:
        Image.fromarray(b).save('pimg/b%s.png' % n)
    return res

if __name__ == '__main__':
    apply = sys.argv[1] == 'apply'
    for p in map(int, sys.argv[2:]):
        for r in check(p, apply):
            print(json.dumps(r, ensure_ascii=False), flush=True)
