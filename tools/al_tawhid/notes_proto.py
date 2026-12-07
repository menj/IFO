import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
os.environ.setdefault('CE_WORK', 'work')
import numpy as np
from scipy import ndimage
from hocr import page_lines
import supers

def _longest_run(row):
    d = np.diff(np.concatenate(([0], row.astype(np.int8), [0])))
    starts = np.where(d == 1)[0]; ends = np.where(d == -1)[0]
    return (ends - starts).max() if len(starts) else 0


def rule_y(p):
    """Top of the footnote rule: the first row (below the top quarter) with a long unbroken run of ink."""
    bw = supers.page_bitmap(p)
    h = bw.shape[0]
    rows = np.where(bw[int(h * 0.25):int(h * 0.97)].sum(axis=1) > 450)[0] + int(h * 0.25)
    for y in rows:
        if _longest_run(bw[y]) > 450 and not bw[y - 12:y - 3].sum(axis=1).max() > 300:
            return int(y)
    return None


def lead_raised(ln):
    w = ln['words'][0]
    out = []
    for c in w['chars']:
        x = (c['bbox'][0] + c['bbox'][2]) / 2
        if c['bbox'][3] < ln['base'](x) - 0.3 * max(ln['xh'], 18):
            out.append(c['ch'])
        else:
            break
    return ''.join(out)

def main():
  for p in map(int, sys.argv[1:]):
      ry = rule_y(p)
      print('== p%d rule %s' % (p, ry))
      for ln in page_lines('work/ocr/%03d.hocr' % p):
          if ry and ln['y0'] > ry:
              cf = sum(w['conf'] for w in ln['words']) / len(ln['words'])
              print('  %4d %4d xh%2d cf%3d [%s] %s' % (ln['x0'], ln['y0'], ln['xh'], cf, lead_raised(ln), ln['text'][:70]))


if __name__ == '__main__':
    main()
