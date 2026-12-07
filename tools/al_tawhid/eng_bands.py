"""Find blanked row ranges that were really English (Tesseract reads dictionary words there)."""
import sys, os, json, subprocess, tempfile
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import numpy as np
from PIL import Image
import spell

def blanked_ranges(raw, b):
    diff = ((raw < 150) & (b > 200)).sum(axis=1) > 3
    out = []; y = 0
    while y < len(diff):
        if diff[y]:
            s = y
            while y < len(diff) and diff[y]: y += 1
            if y - s > 25: out.append((s, y))
        y += 1
    return out

def ocr(img):
    with tempfile.NamedTemporaryFile(suffix='.png', delete=False) as f:
        Image.fromarray(img).save(f.name)
        t = subprocess.run(['tesseract', f.name, '-', '--psm', '7'], capture_output=True, text=True,
                           env=dict(os.environ, OMP_THREAD_LIMIT='1')).stdout.strip()
    os.remove(f.name); return t

def check(p):
    n = '%03d' % p
    if not os.path.exists('pimg/b%s.png' % n): return []
    os.path.exists('pimg/r%s.png' % n) or subprocess.run(['pdftoppm', '-f', str(p), '-l', str(p), '-r', '400', '-gray', '-png', '-singlefile', 'tw.pdf', 'pimg/r' + n], check=True)
    raw = np.array(Image.open('pimg/r%s.png' % n).convert('L')); b = np.array(Image.open('pimg/b%s.png' % n).convert('L'))
    res = []
    for s, e in blanked_ranges(raw, b):
        t = ocr(raw[max(0, s - 4):e + 4])
        ws = [w.strip('.,;:()[]"\'') for w in t.split()]
        ws = [w for w in ws if w]
        good = [w for w in ws if len(w) >= 2 and w.isalpha() and spell.ok(w)]
        eng = (e - s < 60 and len(good) >= 1) or (len([w for w in good if len(w) >= 3 and w.islower()]) >= 4 and len(good) >= 0.7 * len(ws))
        res.append((p, s, e, eng, t))
    return res

if __name__ == '__main__':
    for p in map(int, sys.argv[1:]):
        for r in check(p):
            print(json.dumps(r, ensure_ascii=False))
