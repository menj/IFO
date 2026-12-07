"""Contact sheet of the detected note markers of one chapter, for checking against the page images.

Usage: python3 marksheet.py OUTDIR NN SHEET.png   (reads OUTDIR/_marks-NN.txt; AR_WORK holds big/NNN.png)
More than 60 crops: SHEET-1.png, SHEET-2.png, ...
Each crop is labelled (the detected box in red): assigned note number / OCR reading / page.
"""
import os
import sys

from PIL import Image, ImageDraw

W = os.environ.get('AR_WORK', 'ar')
rows = [l.rstrip('\n').split('\t') for l in open(os.path.join(sys.argv[1], '_marks-%s.txt' % sys.argv[2]))]
crops = []
for a, r, p, y, x, x1, y1 in rows:
    im = Image.open(os.path.join(W, 'big', '%03d.png' % int(p))).convert('L')
    x, y, x1, y1 = int(x), int(y), int(x1), int(y1)
    c = im.crop((x - 260, y - 30, x + 60, y + 50)).convert('RGB')
    ImageDraw.Draw(c).rectangle((x - (x - 260) - 2, 30 - 2, x1 - (x - 260) + 2, y1 - y + 30 + 2), outline=(255, 0, 0))
    c = c.resize((240, 60))
    lab = Image.new('RGB', (240, 78), (255, 255, 255))
    lab.paste(c, (0, 18))
    ImageDraw.Draw(lab).text((2, 2), '%s / %s / p%s' % (a, r, p), fill=(0, 0, 0))
    crops.append(lab)
cols, per = 5, 60
parts = [crops[i:i + per] for i in range(0, len(crops), per)]
for k, part in enumerate(parts):
    sheet = Image.new('RGB', (cols * 244, ((len(part) + cols - 1) // cols) * 80), (200, 200, 200))
    for i, c in enumerate(part):
        sheet.paste(c, ((i % cols) * 244, (i // cols) * 80))
    sheet.save(sys.argv[3] if len(parts) == 1 else sys.argv[3].replace('.png', '-%d.png' % (k + 1)))
