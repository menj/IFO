"""Split each two-page scan of On Arabism into its pages, and clean them for OCR.

Usage: python3 split.py SCANDIR OUTDIR   (SCANDIR: pdftoppm -r 200 -gray output, p-NNN.png)
Writes OUTDIR/NNN.png in reading order (scan 1 left = 001, right = 002, ...).

Each page is deskewed (the angle that makes the text rows sharpest, within 3 degrees).
Cleaning: the gutter shadows, scanner bars and specks at the page edges are whited out.
The text block is the widest run of inked columns (gaps under 30 px bridged); outside it
the page is set white, as are components too large to be type (bars, edge shadows).
"""
import glob
import os
import sys

import numpy as np
from PIL import Image
from scipy import ndimage


def runs(mask, bridge):
    """[start, end) runs of True in mask, bridging gaps shorter than bridge."""
    out = []
    i, n = 0, len(mask)
    while i < n:
        if mask[i]:
            j = i
            while j < n and mask[j]:
                j += 1
            if out and i - out[-1][1] < bridge:
                out[-1][1] = j
            else:
                out.append([i, j])
            i = j
        else:
            i += 1
    return out


def clean(a):
    ink = a < 128
    lab, n = ndimage.label(ink)
    sl = ndimage.find_objects(lab)
    big = np.zeros(n + 1, bool)
    for i, s in enumerate(sl):
        h, w = s[0].stop - s[0].start, s[1].stop - s[1].start
        if h > 80 or w > 500:
            big[i + 1] = True
    ink2 = ink & ~big[lab]
    cols = ink2.sum(axis=0) > 3
    rs = runs(cols, 30)
    x0, x1 = max(rs, key=lambda r: r[1] - r[0]) if rs else (0, a.shape[1])
    keep = np.zeros_like(ink2)
    keep[:, max(0, x0 - 4):x1 + 4] = ink2[:, max(0, x0 - 4):x1 + 4]
    rows = keep.sum(axis=1) > 0
    rr = runs(rows, 120)
    # drop isolated speck rows far from the text (one or two pixels high)
    for r0, r1 in rr:
        if r1 - r0 < 6 and keep[r0:r1].sum() < 15:
            keep[r0:r1] = False
    out = np.where(keep, a, 255).astype('uint8')
    return out, (x0, x1)


def skew_angle(a):
    """Skew in degrees, from the justified margins: the angle at which most line starts
    (and line ends) fall in one 3-px column once the page is turned by it."""
    ink = a < 128
    rows = np.where(ink.sum(axis=1) > 3)[0]
    pts = []  # (y, leftmost x, rightmost x) per 8-px band of text rows
    for y in range(0, a.shape[0], 8):
        band = ink[y:y + 8]
        cols = np.where(band.sum(axis=0) > 0)[0]
        if len(cols) > 50:
            pts.append((y + 4, cols[0], cols[-1]))
    if len(pts) < 10:
        return 0.0
    P = np.array(pts, float)
    best = (0, 0.0)
    for k in range(-60, 61):
        ang = k / 20
        t = np.tan(np.radians(ang))
        score = 0
        for col in (1, 2):
            x = P[:, col] - t * P[:, 0]
            h = np.bincount(((x - x.min()) / 3).astype(int))
            score += h.max()
        if score > best[0]:
            best = (score, ang)
    return best[1]


def main():
    src, out = sys.argv[1:3]
    os.makedirs(out, exist_ok=True)
    for f in sorted(glob.glob(os.path.join(src, 'p-*.png'))):
        n = int(f.rsplit('-', 1)[1].split('.')[0])
        a = np.array(Image.open(f).convert('L'))
        ink = (a < 128).sum(axis=0)
        w = a.shape[1]
        lo, hi = int(w * 0.38), int(w * 0.62)
        # the gutter: the emptiest 20-px-wide band near the middle
        sm = np.convolve(ink, np.ones(20), 'same')
        cut = lo + int(np.argmin(sm[lo:hi]))
        for k, (x0, x1) in enumerate(((0, cut), (cut, w))):
            page, box = clean(a[:, x0:x1])
            ang = skew_angle(page)
            if ang:
                page = np.array(Image.fromarray(page).rotate(-ang, resample=Image.BICUBIC, fillcolor=255))
            Image.fromarray(page).save(os.path.join(out, '%03d.png' % (2 * n - 1 + k)))
            print(2 * n - 1 + k, cut, box[0], box[1], box[1] - box[0], ang)


if __name__ == '__main__':
    main()
