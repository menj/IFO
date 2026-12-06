"""Crops around marked positions: args page:y[:x0-x1] ... -> zoom.png"""
import sys, os
from PIL import Image
crops = []
for a in sys.argv[1:]:
    parts = a.split(':')
    p, y = int(parts[0]), int(parts[1])
    x0, x1 = (map(int, parts[2].split('-')) if len(parts) > 2 else (150, 2050))
    src = 'pimg/r%03d.png' % p
    if not os.path.exists(src):
        os.system('pdftoppm -f %d -l %d -r 400 -gray -png -singlefile tw.pdf pimg/r%03d' % (p, p, p))
    im = Image.open(src).crop((x0, max(0, y - 30), x1, y + 90))
    crops.append(im)
W = max(c.width for c in crops); H = sum(c.height + 10 for c in crops)
s = Image.new('L', (W, H), 255); yy = 0
for c in crops:
    s.paste(c, (0, yy)); yy += c.height + 10
s.save('zoom.png')
