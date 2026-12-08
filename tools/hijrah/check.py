"""Sheets of the doubtful words of The Hijrah, each beside its place in the scan.

    python3 check.py MERGE.json IMG_DIR OUTPREFIX [--per 24]

A word is shown when merge.py flagged it, or when hunspell does not know
it and it occurs fewer than three times in the book. Each entry is
numbered (page.n) and labelled with the current reading; the repairs
taken from the sheets go in fixes.py."""
import collections, json, re, subprocess, sys
from PIL import Image, ImageDraw, ImageFont

def main():
    d = json.load(open(sys.argv[1])); img = sys.argv[2]; pre = sys.argv[3]
    per = int(sys.argv[sys.argv.index('--per') + 1]) if '--per' in sys.argv else 24
    core = lambda w: re.sub(r"^[^A-Za-z]+|[^A-Za-z]+$", '', w).replace('’', "'")
    words = [w for p in d.values() for l in p for w in l[3]]
    cnt = collections.Counter(core(w[0]).lower() for w in words)
    bad = set(subprocess.run(['hunspell', '-d', 'en_US,en_GB', '-l'], input='\n'.join({core(w[0]) for w in words}),
                             capture_output=True, text=True).stdout.split())
    items = []
    for p in sorted(d, key=int):
        for l in d[p]:
            for w in l[3]:
                c = core(w[0])
                if w[1] or (c in bad and cnt[c.lower()] < 3) or re.search(r"[^\w\s’'‘“”\-—.,;:()?!]", w[0]):
                    items.append((int(p), w))
    font = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 22)
    print(len(items), 'items')
    cache = {}
    for s in range(0, len(items), per):
        rows = []
        for i, (p, w) in enumerate(items[s:s + per]):
            if p not in cache:
                cache = {p: Image.open(f'{img}/{p}.png').convert('L')}
            im = cache[p]
            x0, y0, x1, y1 = w[3]
            c = im.crop((max(0, x0 - 260), y0 - 18, x1 + 260, y1 + 18))
            c = c.resize((c.size[0] * 2 // 3, c.size[1] * 2 // 3))
            rows.append((f'{s + i + 1}. p{p} [{w[1] or "u"}] {w[0]}', c))
        H = sum(max(r[1].size[1], 30) + 8 for r in rows)
        sheet = Image.new('L', (1250, H), 255); dr = ImageDraw.Draw(sheet); y = 0
        for lab, c in rows:
            dr.text((4, y + 4), lab, font=font, fill=0)
            sheet.paste(c, (470, y)); y += max(c.size[1], 30) + 8
            dr.line((0, y - 4, 1250, y - 4), fill=180)
        sheet.save(f'{pre}{s // per + 1:02d}.png')

if __name__ == '__main__':
    main()
