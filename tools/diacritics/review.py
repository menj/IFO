"""Review sheets for forms.py output: for each word, the proposed form beside two of its images in the scan
(those the OCR read with the most marks), so every form can be checked against the print by eye.

Usage: python3 review.py WORK FORMS.json OUTPREFIX [--per 30] [--keys k1,k2]"""
import json, os, sys
from PIL import Image, ImageDraw, ImageFont
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from collect import key
from sheet import words

FONT = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf', 30)

def main():
    args = sys.argv[1:]; per = 30; only = None
    if '--per' in args:
        i = args.index('--per'); per = int(args[i + 1]); del args[i:i + 2]
    if '--keys' in args:
        i = args.index('--keys'); only = args[i + 1].split(','); del args[i:i + 2]
    work, forms, prefix = args
    F = json.load(open(forms))
    keys = only or sorted(F, key=lambda k: -F[k]['n'])
    occ = {k: [] for k in keys}
    for w in words(work):
        k = key(w[5])
        if k in occ and len(occ[k]) < 40:
            occ[k].append(w)
    rows = []
    for k in keys:
        ws = sorted(occ[k], key=lambda w: -sum(not c.isascii() for c in w[5]))[:2]
        crops = []
        for page, x, y, w, h, t in ws:
            im = Image.open(os.path.join(work, 'img', f'{page}.png')).convert('L')
            crops.append(im.crop((x - 8, y - 16, x + w + 8, y + h + 22)))
        width = 380 + sum(c.width + 20 for c in crops)
        row = Image.new('L', (width, max([c.height for c in crops] + [60])), 255)
        ImageDraw.Draw(row).text((4, 8), F[k]['form'] if k in F else k, font=FONT, fill=0)
        xx = 380
        for c in crops:
            row.paste(c, (xx, 0)); xx += c.width + 20
        rows.append(row)
    for s in range(0, len(rows), per):
        part = rows[s:s + per]
        W = max(r.width for r in part); H = sum(r.height for r in part)
        sheet = Image.new('L', (W, H), 255); y = 0
        for r in part:
            sheet.paste(r, (0, y)); y += r.height
            ImageDraw.Draw(sheet).line((0, y - 1, W, y - 1), fill=200)
        sheet.save(f'{prefix}{s // per + 1}.png')
        print(f'{prefix}{s // per + 1}.png', sheet.size)

if __name__ == '__main__':
    main()
