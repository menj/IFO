"""Crop each gap in OUTDIR/_gaps.json (text between the markers before and after an unreferenced note)."""
import json, os, sys; sys.path.insert(0, __file__.rsplit('/', 1)[0])
import supers
from PIL import Image
gaps = json.load(open(sys.argv[1] + '/_gaps.json'))
for ch, n, a, b, first, last in gaps:
    pa = a or (first, 0); pb = b or (last, None)
    imgs = []
    for p in range(pa[0], pb[0] + 1):
        bw = supers.page_bitmap(p)
        y0 = max(0, pa[1] - 10) if p == pa[0] else 0
        y1 = min(bw.shape[0], pb[1] + 130) if p == pb[0] and pb[1] is not None else bw.shape[0]
        im = Image.fromarray(((~bw[y0:y1, 250:-250]) * 255).astype('uint8'))
        imgs.append(im.resize((im.width // 2, im.height // 2)))
    W = max(i.width for i in imgs); H = sum(i.height for i in imgs)
    s = Image.new('L', (W, H), 255); y = 0
    for i in imgs: s.paste(i, (0, y)); y += i.height
    s.save('gap-%02d-%03d.png' % (ch, n)); print(ch, n, pa[0], pb[0], s.size)
