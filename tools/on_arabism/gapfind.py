"""For each note with no marker, show the text lines of the gap (between the markers of the notes
either side) as labelled strips, to find the superscript on the page image.

Usage: python3 gapfind.py OCRDIR OUTDIR SHEETPREFIX
OUTDIR holds the build's _marks-NN.txt and _report.json. Writes SHEETPREFIX-K.png and prints, per strip,
its label (chapter, note, page, line) and the OCR text of the line.
"""
import json
import os
import sys

from PIL import Image, ImageDraw

sys.path.insert(0, os.path.dirname(__file__))
from hocr import page_lines  # noqa: E402

W = os.environ.get('AR_WORK', 'ar')
ocr, outdir, prefix = sys.argv[1:4]
report = json.load(open(os.path.join(outdir, '_report.json')))
strips = []
for num, (slug, r) in enumerate(report.items(), 1):
    f = os.path.join(outdir, '_marks-%02d.txt' % num)
    if not os.path.exists(f):
        continue
    rows = [l.rstrip('\n').split('\t') for l in open(f)]
    pos = {int(a): (int(p), int(y)) for a, _r, p, y, *_ in rows if a != 'None'}
    first, last = map(int, r['pages'].split('-'))
    for n in range(1, r['notes'] + 1):
        if n in pos:
            continue
        earlier = [pos[k] for k in pos if k < n]
        later = [pos[k] for k in pos if k > n]
        lo = max(earlier) if earlier else (first, 0)
        hi = min(later) if later else None
        if hi is None:
            continue  # after the last marker: shown by the notes count instead
        for p in range(lo[0], hi[0] + 1):
            for li, ln in enumerate(page_lines('%s/%03d.hocr' % (ocr, p))):
                if not (lo[0], lo[1] - 30) <= (p, ln['y0']) <= (hi[0], hi[1] + 5):
                    continue
                im = Image.open(os.path.join(W, 'big', '%03d.png' % p)).convert('L')
                c = im.crop((ln['x0'] - 10, max(0, ln['y0'] - 30), ln['x1'] + 60, ln['y1'] + 5))
                c = c.resize((c.width // 2, c.height // 2))
                lab = Image.new('L', (c.width + 150, c.height), 255)
                lab.paste(c, (150, 0))
                key = 'c%d n%d p%d l%d' % (num, n, p, li)
                ImageDraw.Draw(lab).text((2, 4), key, fill=0)
                strips.append(lab)
                print(key, '|', ln['text'])
k = 0
while strips:
    part, strips = strips[:36], strips[36:]
    h = sum(s.height for s in part)
    sheet = Image.new('L', (max(s.width for s in part), h), 200)
    y = 0
    for s in part:
        sheet.paste(s, (0, y))
        y += s.height
    sheet.save('%s-%d.png' % (prefix, k))
    k += 1
