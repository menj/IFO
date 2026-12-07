"""tokcrop.py OUT.png page:token ... -> crops of every OCR word on that page whose text starts with token (numbered)."""
import os, sys; sys.path.insert(0, __file__.rsplit('/', 1)[0])
from hocr import page_lines
import supers
from PIL import Image, ImageDraw
ims = []; k = 0
for a in sys.argv[2:]:
    p, tok = a.split(':', 1); p = int(p)
    import numpy as np
    sp = 'pimg/s%03d.png' % p if os.path.exists('pimg/s%03d.png' % p) else 'pimg/b%03d.png' % p
    bw = np.array(Image.open(sp).convert('L')) < 160
    for l in page_lines(os.path.join(os.environ.get('CE_WORK', 'ce'), 'ocr', '%03d.hocr') % p):
        for w in l['words']:
            if w['text'].lstrip('([').startswith(tok):
                x0 = max(0, w['bbox'][0] - 500); x1 = min(bw.shape[1], w['bbox'][2] + 500)
                im = Image.fromarray(((~bw[l['y0'] - 20:l['y1'] + 12, x0:x1]) * 255).astype('uint8')).convert('L')
                im = im.resize((im.width // 2, im.height // 2)); k += 1
                c = Image.new('L', (im.width + 120, im.height), 255); c.paste(im, (120, 0))
                ImageDraw.Draw(c).text((2, 5), '%d p%d %s' % (k, p, w['text']), fill=0)
                ims.append(c)
W = max(i.width for i in ims); H = sum(i.height + 4 for i in ims)
out = Image.new('L', (W, H), 255); y = 0
for i in ims: out.paste(i, (0, y)); y += i.height + 4
out.save(sys.argv[1]); print(k)
