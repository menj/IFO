"""Find the footnote rule on a page image: a short horizontal line at the left margin with no ink just above or below it."""
import numpy as np
from PIL import Image


def find_rule(path, left, y_from):
    """Return the y of the rule (image coords) below y_from, or None. left: the text's left margin."""
    a = np.asarray(Image.open(path).convert('L')) < 128
    h, w = a.shape
    best = None
    for y in range(int(y_from), h - 200):
        row = a[y, max(0, left - 60):left + 900]
        if row.sum() < 250:
            continue
        # longest run of ink in the row
        d = np.diff(np.concatenate(([0], row.astype(np.int8), [0])))
        starts, ends = np.where(d == 1)[0], np.where(d == -1)[0]
        run = (ends - starts).max()
        if run < 300 or run > 1000:
            continue
        i = (ends - starts).argmax()
        x0 = starts[i] + max(0, left - 60)
        if abs(x0 - left) > 80:
            continue
        x1 = x0 + run
        above = a[max(0, y - 45):y - 8, x0:x1].mean()
        below = a[y + 8:y + 30, x0:x1].mean()
        if above < 0.01 and below < 0.02:
            best = y
            break
    return best
