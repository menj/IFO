"""Find superscript note numbers on a page image, attached to OCR words.

Returns {(line_index, word_index): (x0, x1)} for words followed by a superscript.
"""
import os
import re

import numpy as np
from PIL import Image
from scipy import ndimage

import spell

# Working directory (not in the repository): the split pages enlarged for OCR (big/NNN.png) and a bitmap cache.
WORK = os.environ.get('AR_WORK', 'ar')
CACHE = os.path.join(WORK, 'bin')


def page_bitmap(p):
    os.makedirs(CACHE, exist_ok=True)
    npy = os.path.join(CACHE, '%03d.npy' % p)
    if os.path.exists(npy):
        return np.load(npy)
    img = np.array(Image.open(os.path.join(WORK, 'big', '%03d.png' % p)).convert('L'))
    bw = ndimage.binary_closing(img < 160, structure=np.ones((3, 3)))
    np.save(npy, bw)
    return bw


def noisy(bw, x0, y0, x1, y1):
    area = bw[max(0, y0 - 20):y1 + 20, max(0, x0 - 60):x1 + 60]
    return area.size and area.mean() > 0.3


def find(p, lines):
    bw = page_bitmap(p)
    lab, n = ndimage.label(bw)
    objs = ndimage.find_objects(lab)
    comps = []
    for i, sl in enumerate(objs):
        if sl is None:
            continue
        y0, y1 = sl[0].start, sl[0].stop
        x0, x1 = sl[1].start, sl[1].stop
        comps.append((x0, y0, x1, y1, i + 1))
    out = {}
    xs = sorted(ln['xh'] for ln in lines if ln['xh'])
    page_xh = xs[len(xs) // 2] if xs else 26
    for li, ln in enumerate(lines):
        xh = ln['xh'] or page_xh
        if not 0.8 * page_xh <= xh <= 1.2 * page_xh:
            xh = page_xh  # a line's x-height misread (a few odd character boxes): the page's
        if xh < 0.85 * 28:  # small type (notes): no markers there
            continue
        words = re.findall(r'[A-Za-z]{3,}', ln['text'])
        if not any(spell.ok(w) for w in words):  # scanner noise read as a line: not one real word
            continue
        cands = []
        for (x0, y0, x1, y1, lid) in comps:
            if x1 < ln['x0'] - 5 or x0 > ln['x1'] + 60:
                continue
            xc = (x0 + x1) / 2
            base = ln['base'](xc)
            h = y1 - y0
            up = base - y1
            w = x1 - x0
            if not (0.68 * xh <= h <= 0.95 * xh and 0.3 * xh <= up <= 0.75 * xh and 3 <= w <= 2.0 * xh):
                continue
            # nothing directly below it down to the baseline (rules out accents, the top of a g, an exclamation mark)
            below = lab[int(y1) + 2:int(base) - 1, x0 + 1:x1 - 1]
            ink = 0
            for k in np.unique(below):
                if k == 0:
                    continue
                o = objs[k - 1]
                if (o[1].stop - o[1].start) > 1.5 * w and (o[0].stop - o[0].start) < 0.3 * xh:
                    continue  # a dash running on under it
                ink += int((below == k).sum())
            if ink > 12:  # a speck or two is allowed
                continue
            # not in dithered scanner noise: type leaves most of the area around it white
            if noisy(bw, x0, y0, x1, y1):
                continue
            cands.append((x0, y0, x1, y1))
        cands.sort()
        groups = []
        for c in cands:
            if groups and c[0] - groups[-1][2] < 0.5 * xh:
                g = groups[-1]
                groups[-1] = (g[0], min(g[1], c[1]), max(g[2], c[2]), max(g[3], c[3]))
            else:
                groups.append(c)
        for g in groups:
            # attach to the nearest word ending at or before the marker
            best = None
            if any(w['bbox'][0] - 3 <= g[0] and g[2] <= next((c['bbox'][0] for c in w['chars'] if c['ch'].isalnum()), w['bbox'][0]) + 3
                   for w in ln['words']):
                continue  # an opening quotation mark, not a note number
            for wi, w in enumerate(ln['words']):
                wx0, _, wx1, _ = w['bbox']
                first_alnum = next((c['bbox'][0] for c in w['chars'] if c['ch'].isalnum()), wx0)
                if first_alnum < g[0] and (best is None or wx0 > ln['words'][best]['bbox'][0]):
                    best = wi
            if best is not None:
                out[(li, best)] = (g[0], g[1], g[2], g[3])
        # second detector: characters the OCR read at the end of a word, raised clear of the baseline
        # (a superscript whose digits the scan has broken into pieces the first detector rejects)
        for wi, w in enumerate(ln['words']):
            if (li, wi) in out or len(w['chars']) < 2:
                continue
            tail = []
            for c in reversed(w['chars']):
                cx = (c['bbox'][0] + c['bbox'][2]) / 2
                hh = c['bbox'][3] - c['bbox'][1]
                digitlike = not c['ch'].isalpha() or c['ch'] in 'lIoOSstz'  # letters the OCR makes of small digits
                if digitlike and ln['base'](cx) - c['bbox'][3] >= 0.4 * xh and hh >= 0.5 * xh and not c['ch'] in '\'"‘’“”`´':
                    tail.append(c)
                else:
                    break
            rest = w['chars'][:len(w['chars']) - len(tail)]
            if tail and any(c['ch'].isalpha() or c['ch'] in '.,;:)’”' for c in rest):
                b = [c['bbox'] for c in tail]
                if noisy(bw, min(x[0] for x in b), min(x[1] for x in b), max(x[2] for x in b), max(x[3] for x in b)):
                    continue
                out[(li, wi)] = (min(x[0] for x in b), min(x[1] for x in b), max(x[2] for x in b), max(x[3] for x in b))
    return out
