"""Find Arabic lines on a page image (cursive: wide connected components) and white them out."""
import sys
import numpy as np
from PIL import Image
from scipy import ndimage


def comps(bw):
    lab, n = ndimage.label(bw)
    out = []
    for i, sl in enumerate(ndimage.find_objects(lab)):
        if sl is None:
            continue
        y0, y1, x0, x1 = sl[0].start, sl[0].stop, sl[1].start, sl[1].stop
        out.append((x0, y0, x1, y1, int((lab[sl] == i + 1).sum())))
    return out


def bands(img):
    bw = img < 150
    cs = comps(bw)
    wide = [c for c in cs if c[2] - c[0] > 80 and 20 < c[3] - c[1] < 200 and c[4] < 0.45 * (c[2] - c[0]) * (c[3] - c[1])]
    # group wide comps into vertical bands
    wide.sort(key=lambda c: c[1])
    bs = []
    for c in wide:
        if bs and c[1] < bs[-1][1] - 10:
            bs[-1] = [min(bs[-1][0], c[1]), max(bs[-1][1], c[3]), bs[-1][2] + 1]
        else:
            bs.append([c[1], c[3], 1])
    bs = [b for b in bs if b[2] >= 2]
    return cs, bs


def blank(img, words=None, lines=None):
    cs, bs = bands(img)
    if words is not None:
        # keep a band only if the first OCR pass read it as junk (Arabic), not as English
        keep = []
        for b in bs:
            ws = [w for w in words if b[0] <= (w['bbox'][1] + w['bbox'][3]) / 2 <= b[1]]
            good = [w for w in ws if w['conf'] >= 80 and sum(ch.isalpha() for ch in w['text']) >= 3]
            if len(good) >= 3 and len(good) >= 0.5 * len(ws):
                continue
            if lines and any(sum(w['conf'] for w in l['words']) / len(l['words']) > 85 and len(l['text']) > 25
                             and min(b[1], l['y1']) - max(b[0], l['y0']) > 0.4 * (l['y1'] - l['y0']) for l in lines):
                continue
            keep.append(b)
        bs = keep
    out = img.copy()
    for top, bot, _ in bs:
        h = bot - top
        out[top:bot, :] = 255
        for x0, y0, x1, y1, a in cs:
            cy = (y0 + y1) / 2
            # marks above the band (dots, vowel signs) and just below it
            if (top - 0.6 * h <= cy < top and a < 300 and y1 > top - 0.6 * h) or (bot <= cy <= bot + 0.12 * h and a < 300):
                out[max(0, y0 - 2):y1 + 2, max(0, x0 - 2):x1 + 2] = 255
    return out, bs


if __name__ == '__main__':
    img = np.array(Image.open(sys.argv[1]).convert('L'))
    out, bs = blank(img)
    print(bs)
    Image.fromarray(out).save(sys.argv[2])
