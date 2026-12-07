"""Find dots printed below the letters of a word (ḥ ṣ ṭ ḍ ẓ) in the page scan.

dots_below(img, box, text) -> list of indexes into text of the letters that carry a dot below.
img is the page as a greyscale numpy array; box the word's (x, y, w, h) from Tesseract."""
import numpy as np
from scipy import ndimage

CAND = set('hsdtzHSDTZ')

def dots_below(img, box, text):
    x, y, w, h = box
    pad = int(h * 0.7)
    crop = img[max(0, y - 4): y + h + pad, max(0, x - 2): x + w + 2]
    ink = crop < 140
    lab, n = ndimage.label(ink)
    if n == 0:
        return []
    objs = ndimage.find_objects(lab)
    comps = []
    for i, sl in enumerate(objs, 1):
        t, b = sl[0].start, sl[0].stop; l, r = sl[1].start, sl[1].stop
        area = int((lab[sl] == i).sum())
        comps.append((t, b, l, r, area))
    tall = [c for c in comps if c[1] - c[0] >= 0.35 * h and c[4] > 20]
    if not tall:
        return []
    base = int(np.median([c[1] for c in tall]))
    xh = np.median([c[1] - c[0] for c in tall])
    found = []
    for t, b, l, r, area in comps:
        cw, ch = r - l, b - t
        if t >= base + 2 and t <= base + 0.45 * xh and ch <= 0.32 * xh and cw <= 0.4 * xh and 6 <= area <= 0.12 * xh * xh and 0.4 <= cw / max(ch, 1) <= 2.5:
            found.append((l + r) / 2 / max(crop.shape[1], 1))
    letters = [i for i, c in enumerate(text) if c.isalpha()]
    out = []
    for fx in found:
        pos = fx * len(text)
        cands = [i for i in letters if text[i] in CAND]
        if not cands:
            continue
        i = min(cands, key=lambda i: abs(i + 0.5 - pos))
        if abs(i + 0.5 - pos) <= 1.6:
            out.append(i)
    return sorted(set(out))
