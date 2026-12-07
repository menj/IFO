"""Images of the scan lines that hold given words, found on a given page by similarity of the OCR reading.

Usage: python3 find.py WORK OUT.png PAGE:word [PAGE:word ...]   (PAGE 0: search every page)"""
import difflib, os, sys
from PIL import Image, ImageDraw, ImageFont
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from collect import key
from sheet import words
FONT = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf', 26)
work, out = sys.argv[1], sys.argv[2]
rows = []
allw = list(words(work))
for arg in sys.argv[3:]:
    pg, w = arg.split(':', 1); pg = int(pg)
    cand = [x for x in allw if pg == 0 or abs(x[0] - pg) <= 1]
    best = max(cand, key=lambda x: difflib.SequenceMatcher(None, key(x[5]), key(w)).ratio())
    page, x, y, ww, h, t = best
    im = Image.open(os.path.join(work, 'img', f'{page}.png')).convert('L')
    c = im.crop((max(0, x - 350), y - 18, x + ww + 350, y + h + 22))
    row = Image.new('L', (c.width + 300, c.height), 255); row.paste(c, (300, 0))
    ImageDraw.Draw(row).text((4, 6), w, font=FONT, fill=0)
    rows.append(row)
W = max(r.width for r in rows); H = sum(r.height for r in rows)
s = Image.new('L', (W, H), 255); yy = 0
for r in rows:
    s.paste(r, (0, yy)); yy += r.height
s.save(out); print(s.size)
