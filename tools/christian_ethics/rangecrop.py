"""rangecrop.py OUT.png page:l0-l1 ... -> stacked crops of OCR line ranges (with line numbers)."""
import os, sys; sys.path.insert(0, __file__.rsplit('/', 1)[0])
from hocr import page_lines
import supers
from PIL import Image, ImageDraw
ims = []
for a in sys.argv[2:]:
    p, r = a.split(':'); p = int(p); l0, l1 = map(int, r.split('-'))
    ls = page_lines(os.path.join(os.environ.get('CE_WORK', 'ce'), 'ocr', '%03d.hocr') % p); bw = supers.page_bitmap(p)
    l1 = min(l1, len(ls) - 1)
    im = Image.fromarray(((~bw[ls[l0]['y0'] - 25:ls[l1]['y1'] + 15, 150:-150]) * 255).astype('uint8')).convert('L')
    d = ImageDraw.Draw(im)
    for li in range(l0, l1 + 1):
        d.text((2, ls[li]['y0'] - ls[l0]['y0'] + 25), str(li), fill=0)
    ims.append(im.resize((im.width // 2, im.height // 2)))
W = max(i.width for i in ims); H = sum(i.height + 8 for i in ims)
out = Image.new('L', (W, H), 255); y = 0
for i in ims: out.paste(i, (0, y)); y += i.height + 8
out.save(sys.argv[1])
