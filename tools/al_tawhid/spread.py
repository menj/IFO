"""Spread the footnote lines apart (below the footnote rule) so OCR cannot merge them.
Writes pimg/sNNN.png and prints the row map as JSON: [[new_y, old_y], ...] breakpoints."""
import sys, os, json, subprocess
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import numpy as np
from PIL import Image
from notes_proto import rule_y

GAP = 40

def segments(region):
    ink = (region < 150).sum(axis=1)
    w = region.shape[1]
    rows = ink > max(2, 0.002 * w)
    segs = []
    y = 0
    while y < len(rows):
        if rows[y]:
            s = y
            while y < len(rows) and rows[y]:
                y += 1
            segs.append([s, y])
        y += 1
    # split segments taller than ~1.6 line heights at their thinnest row
    out = []
    for s, e in segs:
        while e - s > 75:
            prof = ink[s + 30:e - 20]
            if len(prof) == 0:
                break
            cut = s + 30 + int(np.argmin(prof))
            out.append([s, cut]); s = cut
        out.append([s, e])
    return out

def spread(p, src):
    img = np.array(Image.open(src).convert('L'))
    ry = rule_y(p)
    if ry is None:
        return None
    top = img[:ry + 20]
    region = img[ry + 20:]
    parts = [top]
    ymap = [[0, 0]]
    cur = ry + 20
    last = 0
    for s, e in segments(region):
        parts.append(region[last:s]); cur += s - last
        parts.append(np.full((GAP, img.shape[1]), 255, np.uint8)); cur += GAP
        ymap.append([cur, ry + 20 + s])
        parts.append(region[s:e]); cur += e - s
        last = e
    parts.append(region[last:])
    out = np.vstack(parts)
    Image.fromarray(out).save('pimg/s%03d.png' % p)
    return ymap

if __name__ == '__main__':
    p = int(sys.argv[1])
    src = 'pimg/b%03d.png' % p
    if not os.path.exists(src):
        subprocess.run(['pdftoppm', '-f', str(p), '-l', str(p), '-r', '400', '-gray', '-png', '-singlefile', 'tw.pdf', 'pimg/r%03d' % p], check=True)
        src = 'pimg/r%03d.png' % p
    m = spread(p, src)
    if m:
        json.dump(m, open('pimg/s%03d.json' % p, 'w'))
        n = '%03d' % p
        subprocess.run('OMP_THREAD_LIMIT=1 tesseract pimg/s%s.png work/ocr/%s --psm 6 -c hocr_char_boxes=1 txt hocr >/dev/null 2>&1' % (n, n), shell=True)
        print(p, len(m))
