"""Contact sheet of word images from the page scans, to check printed marks by eye.

Usage: python3 sheet.py WORK OUT.png KEY [KEY ...] [--max N]
Each row shows one occurrence of a word (all keys mixed), labelled with page and OCR reading."""
import glob, os, re, sys, unicodedata
from PIL import Image, ImageDraw
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from collect import key, tidy

def words(work):
    for f in sorted(glob.glob(os.path.join(work, 'tsv', '*.tsv')), key=lambda f: int(os.path.basename(f)[:-4])):
        page = int(os.path.basename(f)[:-4])
        for line in open(f, encoding='utf-8'):
            c = line.rstrip('\n').split('\t')
            if len(c) < 12 or c[0] != '5' or not c[11].strip():
                continue
            yield page, int(c[6]), int(c[7]), int(c[8]), int(c[9]), tidy(c[11])

if __name__ == '__main__':
    args = sys.argv[1:]; mx = 60
    if '--max' in args:
        i = args.index('--max'); mx = int(args[i + 1]); del args[i:i + 2]
    work, out, keys = args[0], args[1], set(args[2:])
    rows = [w for w in words(work) if key(w[5]) in keys][:mx]
    crops = []
    for page, x, y, w, h, t in rows:
        im = Image.open(os.path.join(work, 'img', f'{page}.png')).convert('L')
        c = im.crop((x - 6, y - 14, x + w + 6, y + h + 14))
        lab = Image.new('L', (c.width + 170, c.height), 255)
        lab.paste(c, (170, 0)); ImageDraw.Draw(lab).text((2, 2), f'{page} {t}', fill=0)
        crops.append(lab)
    cols = 3; W = max(c.width for c in crops); H = max(c.height for c in crops)
    sheet = Image.new('L', (W * cols, H * ((len(crops) + cols - 1) // cols)), 255)
    for i, c in enumerate(crops):
        sheet.paste(c, ((i % cols) * W, (i // cols) * H))
    sheet.save(out)
    print(len(crops), sheet.size)
