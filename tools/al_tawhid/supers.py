"""Find superscript note numbers on a page image, attached to OCR words.

Returns {(line_index, word_index): (x0, x1)} for words followed by a superscript.
"""
import os
import subprocess

import numpy as np
from PIL import Image
from scipy import ndimage

# Working directory (not in the repository): the downloaded PDF and a cache of page bitmaps.
WORK = os.environ.get('CE_WORK', 'ce')
PDF = os.path.join(WORK, 'ce.pdf')
CACHE = os.path.join(WORK, 'bin')


def page_bitmap(p):
    os.makedirs(CACHE, exist_ok=True)
    npy = os.path.join(CACHE, '%03d.npy' % p)
    if os.path.exists(npy):
        return np.load(npy)
    base = os.path.join(CACHE, 'tmp%03d' % p)
    subprocess.run(['pdftoppm', '-f', str(p), '-l', str(p), '-r', '400', '-gray', '-png', '-singlefile', PDF, base], check=True)
    img = np.array(Image.open(base + '.png').convert('L'))
    os.remove(base + '.png')
    bw = ndimage.binary_closing(img < 200, structure=np.ones((3, 3)))
    np.save(npy, bw)
    return bw


def find(p, lines, xh_page=None):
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
    for li, ln in enumerate(lines):
        xh = xh_page or ln['xh'] or 28
        cands = []
        for (x0, y0, x1, y1, lid) in comps:
            if x1 < ln['x0'] - 5 or x0 > ln['x1'] + 60:
                continue
            xc = (x0 + x1) / 2
            base = ln['base'](xc)
            h = y1 - y0
            up = base - y1
            w = x1 - x0
            if 1.1 * xh < h <= 1.4 * xh and 0.3 * xh <= up <= 0.75 * xh and 0.8 * xh <= w <= 2.4 * xh:
                # a closing quotation mark touching the number: the number is the part reaching lower
                m = lab[y0:y1, x0:x1] == lid
                low = m[int(0.55 * h):, :].any(axis=0)
                if not low.any():
                    continue
                nx0 = x0 + int(low.argmax())
                if x1 - nx0 < 0.3 * xh or nx0 - x0 < 0.25 * xh:
                    continue
                x0 = nx0
                y0 = y0 + int(m[:, low.argmax():].any(axis=1).argmax())
                h = y1 - y0
                w = x1 - x0
            elif not (0.68 * xh <= h <= 1.1 * xh and 0.3 * xh <= up <= 0.75 * xh and 3 <= w <= 2.0 * xh):
                continue
            # nothing directly below it down to the baseline (rules out accents, dots, ascender parts)
            below = bw[int(y1) + 2:int(base - 0.45 * xh), x0 + 1:x1 - 1]
            if below.size and below.any():
                continue
            # a dot on the baseline under it: "?" or "!", not a number
            dot = bw[int(base - 0.3 * xh):int(base) + 3, x0 + (x1 - x0) // 3:x1 - (x1 - x0) // 3]
            if dot.size and dot.any():
                continue
            # isolated: no ink touching its left/right sides at its own height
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
    return out
