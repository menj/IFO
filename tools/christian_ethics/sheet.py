"""Contact sheets: crop suspect words from the page images for proofreading.

Usage: python3 sheet.py WORDLIST OUTPREFIX [per_sheet]
WORDLIST: one token per line. Writes OUTPREFIX-NN.png and OUTPREFIX.json (index -> token, page).
"""
import json
import re
import os, sys

from PIL import Image, ImageDraw

sys.path.insert(0, __file__.rsplit('/', 1)[0])
import supers  # noqa: E402
from hocr import page_lines  # noqa: E402

PAGES = range(6, 327)
_index = None


def index():
    global _index
    if _index is None:
        _index = {}
        for p in PAGES:
            if 11 <= p <= 13:
                continue
            for ln in page_lines(os.path.join(os.environ.get('CE_WORK', 'ce'), 'ocr', '%03d.hocr') % p):
                ws = ln['words']
                for i, w in enumerate(ws):
                    t = re.sub(r'^[^A-Za-z]+|[^A-Za-z]+$', '', w['text'])
                    if not t:
                        continue
                    _index.setdefault(t, []).append((p, w['bbox'], ln))
                    if t.endswith('-') or w['text'].endswith('-'):
                        pass
                # line-final hyphenated halves: index the stem too
                if ws and ws[-1]['text'].endswith('-'):
                    stem = re.sub(r'^[^A-Za-z]+', '', ws[-1]['text'][:-1])
                    _index.setdefault('~' + stem, []).append((p, ws[-1]['bbox'], ln))
    return _index


def locate(tok):
    idx = index()
    if tok in idx:
        return idx[tok][0]
    for k, v in idx.items():
        if k.startswith('~') and len(k) > 3 and tok.startswith(k[1:]):
            return v[0]
    return None


def crop(p, bbox, ln):
    bw = supers.page_bitmap(p)
    x0 = max(0, bbox[0] - 260)
    x1 = min(bw.shape[1], bbox[2] + 260)
    y0 = max(0, ln['y0'] - 12)
    y1 = min(bw.shape[0], ln['y1'] + 12)
    img = Image.fromarray(((~bw[y0:y1, x0:x1]) * 255).astype('uint8'))
    d = ImageDraw.Draw(img)
    d.rectangle([bbox[0] - x0 - 3, bbox[1] - y0 - 3, bbox[2] - x0 + 3, bbox[3] - y0 + 3], outline=128, width=2)
    return img.resize((img.width // 2, img.height // 2))


def main():
    toks = [t.strip() for t in open(sys.argv[1]) if t.strip()]
    prefix = sys.argv[2]
    per = int(sys.argv[3]) if len(sys.argv) > 3 else 24
    meta = []
    crops = []
    for t in toks:
        loc = locate(t)
        if not loc:
            meta.append([t, None])
            continue
        crops.append((t, loc[0], crop(*loc)))
        meta.append([t, loc[0]])
    for s in range(0, len(crops), per):
        chunk = crops[s:s + per]
        W = 900
        H = sum(c[2].height + 34 for c in chunk)
        sheet = Image.new('L', (W, H), 255)
        d = ImageDraw.Draw(sheet)
        y = 0
        for i, (t, p, im) in enumerate(chunk):
            d.text((4, y + 2), '%d. %s  (p%d)' % (s + i + 1, t, p), fill=0)
            sheet.paste(im.crop((0, 0, min(im.width, W), im.height)), (0, y + 16))
            y += im.height + 34
        sheet.save('%s-%02d.png' % (prefix, s // per + 1))
    json.dump(meta, open(prefix + '.json', 'w'), ensure_ascii=False)
    print(len(crops), 'crops,', sum(1 for m in meta if not m[1]), 'not found')


if __name__ == '__main__':
    main()
