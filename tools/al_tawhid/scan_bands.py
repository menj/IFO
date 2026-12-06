import sys, json, subprocess, os
import numpy as np
from PIL import Image
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from hocr import page_lines
import arabic
p = int(sys.argv[1])
n = '%03d' % p
subprocess.run(['pdftoppm', '-f', str(p), '-l', str(p), '-r', '400', '-gray', '-png', '-singlefile', 'tw.pdf', 'pimg/%s' % n], check=True)
img = np.array(Image.open('pimg/%s.png' % n).convert('L'))
lines = page_lines('work/ocr1/%s.hocr' % n)
out, bs = arabic.blank(img, [w for l in lines for w in l['words']], lines)
flags = []
for ln in page_lines('work/ocr1/%s.hocr' % n):
    cf = sum(w['conf'] for w in ln['words']) / len(ln['words'])
    if cf > 85 and len(ln['text']) > 25:
        for t, b, k in bs:
            ov = min(b, ln['y1']) - max(t, ln['y0'])
            if ov > 0.4 * (ln['y1'] - ln['y0']):
                flags.append((t, b, ln['text'][:50]))
Image.fromarray(out).save('pimg/b%s.png' % n)
os.remove('pimg/%s.png' % n)
print(json.dumps([p, bs, flags]))
