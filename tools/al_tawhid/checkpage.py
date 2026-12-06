"""Check image for a page: detected markers (red) on the page, detected note starts (red bar) on the footnote area."""
import sys, os, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from PIL import Image, ImageDraw
from hocr import page_lines
import build_tw as B

def sheet(p, out):
    log = []
    body, nts = B.page_data('work/ocr', p, log)
    src = 'pimg/b%03d.png' % p if os.path.exists('pimg/b%03d.png' % p) else 'pimg/r%03d.png' % p
    if not os.path.exists(src):
        import subprocess
        subprocess.run(['pdftoppm', '-f', str(p), '-l', str(p), '-r', '400', '-gray', '-png', '-singlefile', 'tw.pdf', 'pimg/r%03d' % p], check=True)
        src = 'pimg/r%03d.png' % p
    im = Image.open(src).convert('RGB')
    d = ImageDraw.Draw(im)
    ry = B.rule_y(p) or im.height
    for ln in body:
        for wi, v in ln['sups'].items():
            d.rectangle([v[0] - 6, v[1] - 6, v[2] + 6, v[3] + 6], outline=(255, 0, 0), width=5)
    top = im.crop((150, 150, 2050, ry + 10))
    sp = Image.open('pimg/s%03d.png' % p).convert('RGB') if os.path.exists('pimg/s%03d.png' % p) else None
    parts = [top]
    if sp is not None:
        d2 = ImageDraw.Draw(sp)
        starts = {tuple(x) for x in json.load(open('out/_starts.json'))}
        for ni, ln in enumerate(nts):
            if (p, ln['y0']) in starts:
                d2.rectangle([150, ln['y0'], 200, ln['y1']], fill=(255, 0, 0))
        parts.append(sp.crop((150, ry, 2050, sp.height - 150)))
    W = 1900; H = sum(x.height for x in parts) + 20
    s = Image.new('RGB', (W, H), 'white'); y = 0
    for x in parts:
        s.paste(x, (0, y)); y += x.height + 20
    s = s.resize((W * 2 // 5, H * 2 // 5))
    s.save(out)

if __name__ == '__main__':
    for p in map(int, sys.argv[1:]):
        sheet(p, 'chk4/%03d.png' % p)
