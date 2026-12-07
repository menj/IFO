"""Put back English text that the Arabic blanking erased.

Usage: python3 restore.py PAGE ...
1. Whole erased bands that Tesseract reads as English on the raw page (eng_bands.py). Three bands it flags
   are Arabic after all (pages 37, 62 and 76, checked on the images) and stay blank.
2. English lines partly erased (eng_clip.py).
The bands and lines restored in the published run are listed in restored_bands.jsonl and restored_lines.jsonl.
"""
import os
import sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import numpy as np
from PIL import Image
import eng_bands
import eng_clip

ARABIC_AFTER_ALL = {37, 62, 76}

for p in map(int, sys.argv[1:]):
    n = '%03d' % p
    rs = [r for r in eng_bands.check(p) if r[3] and r[0] not in ARABIC_AFTER_ALL]
    if rs:
        raw = np.array(Image.open('pimg/r%s.png' % n).convert('L'))
        b = np.array(Image.open('pimg/b%s.png' % n).convert('L'))
        for _, s, e, _, _ in rs:
            b[s - 3:e + 3] = raw[s - 3:e + 3]
        Image.fromarray(b).save('pimg/b%s.png' % n)
    rs += eng_clip.check(p, True)
    for r in rs:
        print(r)
