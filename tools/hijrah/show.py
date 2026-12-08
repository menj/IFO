"""Crops of the scan around given words of The Hijrah, found by their merged reading.

    python3 show.py MERGE.json IMG_DIR OUT.png PAGE:text [PAGE:text ...]

PAGE:text picks the first word on that page (or the next) whose merged or
Latin reading contains text; PAGE:text#2 picks the second."""
import json, sys
from PIL import Image, ImageDraw, ImageFont
F = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 24)
d = json.load(open(sys.argv[1])); img = sys.argv[2]; rows = []
for arg in sys.argv[4:]:
    pg, t = arg.split(':', 1); n = 1
    if '#' in t:
        t, n = t.rsplit('#', 1); n = int(n)
    hit = None
    for p in (int(pg), int(pg) + 1, int(pg) - 1):
        ws = [w for l in d.get(str(p), []) for w in l[3] if t in w[0] or t in w[2]]
        if len(ws) >= n:
            hit = (p, ws[n - 1]); break
    if not hit:
        print('not found', arg); continue
    p, w = hit; x0, y0, x1, y1 = w[3]
    im = Image.open(f'{img}/{p}.png').convert('L')
    c = im.crop((max(0, x0 - 420), y0 - 20, x1 + 420, y1 + 24))
    row = Image.new('L', (c.width + 260, c.height), 255); row.paste(c, (260, 0))
    ImageDraw.Draw(row).text((4, 8), f'{p} {t}', font=F, fill=0); rows.append(row)
W = max(r.width for r in rows); s = Image.new('L', (W, sum(r.height for r in rows)), 255); y = 0
for r in rows:
    s.paste(r, (0, y)); y += r.height
s.save(sys.argv[3]); print(s.size)
