"""Find the footnote rule on a page image: a short horizontal line at the left margin with no ink just above or below it."""
import numpy as np
from PIL import Image


def find_rule(path, left, y_from):
    """Return the y of the rule (image coords) below y_from, or None. left: the text's left margin.

    Rows are taken five at a time (the rule is sometimes typed a little aslant), and the rule is the first
    run of 250 to 1000 pixels starting near the margin with no more than descenders just above it.
    """
    a = np.asarray(Image.open(path).convert('L')) < 128
    h, w = a.shape
    x_lo = max(0, left - 80)
    for y in range(int(y_from), h - 150):
        row = a[y - 2:y + 3, x_lo:left + 1000].any(axis=0)
        if row.sum() < 220:
            continue
        d = np.diff(np.concatenate(([0], row.astype(np.int8), [0])))
        starts, ends = list(np.where(d == 1)[0]), list(np.where(d == -1)[0])
        # the rule is typed with underscores and can break into pieces: join pieces less than 25 px apart
        k = 1
        while k < len(starts):
            if starts[k] - ends[k - 1] < 25:
                ends[k - 1] = ends[k]
                del starts[k], ends[k]
            else:
                k += 1
        starts, ends = np.array(starts), np.array(ends)
        runs = ends - starts
        i = runs.argmax()
        if runs[i] < 220 or runs[i] > 1000:
            continue
        x0 = starts[i] + x_lo
        if abs(x0 - left) > 90:
            continue
        x1 = x0 + runs[i]
        # a line of type joined up is mostly gaps along any one row; the rule is solid
        if a[y - 2:y + 3, x0:x1].mean(axis=1).max() < 0.85:
            continue
        # an underline has the letters standing on it; the rule has at most a few descenders above it
        above = a[max(0, y - 24):y - 6, x0:x1].mean()
        rest = row.sum() - runs[i]
        if above < 0.06 and rest < 60:
            return y
    return None
