"""Merge two readings of each page of The Hijrah, word by word.

    python3 merge.py PDF TSV_DIR FIRST LAST OUT.json

The base is the scan's own text layer (an OCR made for the PDF), which
reads English letters well. Tesseract's Latin model (lat.sh) is a second
reading. A text-layer word that hunspell does not know is replaced by
the Latin reading of the same place, if the two are alike, when that reading is a word hunspell
knows, or a word (such as an Arabic term) that the two readings agree on
more often elsewhere in the book. Words still unknown are flagged "?"
for checking against the page image. Marks are dropped here and put back
afterwards with tools/diacritics.

Flags: l (Latin reading taken), n (the agreed word one letter away taken),
d (both readings are words; short ones kept for checking), ? (unknown).

Output: {page: [[x0, top, height, [[word, flag, latin, box, text layer], ...]], ...]}, one
entry per line, in reading order."""
import csv, collections, difflib, json, os, re, subprocess, sys, unicodedata
import pdfplumber

def fold(w):
    w = w.replace('ʻ', '‘').replace('ʼ', '’').replace('`', '‘')
    return ''.join(c for c in unicodedata.normalize('NFD', w) if not unicodedata.combining(c))

def letters(w):
    return re.sub(r'[^a-z]', '', fold(w).lower())

def core(w):
    return re.sub(r"^[^A-Za-z]+|[^A-Za-z]+$", '', fold(w)).replace('’', "'")

_k = {}
def known(words):
    need = sorted({w for w in words if w and w not in _k})
    if need:
        bad = set(subprocess.run(['hunspell', '-d', 'en_US,en_GB', '-l'], input='\n'.join(need),
                                 capture_output=True, text=True).stdout.split())
        for w in need:
            _k[w] = w not in bad
    return lambda w: _k.get(w, False)

def latin_words(path):
    rows = list(csv.reader(open(path, encoding='utf-8'), delimiter='\t', quoting=csv.QUOTE_NONE))
    return [dict(x0=int(r[6]), y0=int(r[7]), x1=int(r[6]) + int(r[8]), y1=int(r[7]) + int(r[9]), t=r[11])
            for r in rows[1:] if len(r) >= 12 and r[0] == '5' and r[11].strip()]

def main():
    pdf, tsv, a, b, outp = sys.argv[1], sys.argv[2], int(sys.argv[3]), int(sys.argv[4]), sys.argv[5]
    s = 300 / 72
    pages = {}
    with pdfplumber.open(pdf) as P:
        for p in range(a, b + 1):
            E = [dict(x0=e['x0'] * s, x1=e['x1'] * s, y0=e['top'] * s, y1=e['bottom'] * s, t=e['text'])
                 for e in P.pages[p - 1].extract_words()]
            L = latin_words(os.path.join(tsv, f'{p}.tsv'))
            if E and L:
                # On some pages the text layer's boxes are on another scale:
                # map its bounding box onto that of the Latin reading.
                bx = [min(e['x0'] for e in E), min(e['y0'] for e in E), max(e['x1'] for e in E), max(e['y1'] for e in E)]
                lx = [min(l['x0'] for l in L), min(l['y0'] for l in L), max(l['x1'] for l in L), max(l['y1'] for l in L)]
                ax = (lx[2] - lx[0]) / max(1, bx[2] - bx[0]); ay = (lx[3] - lx[1]) / max(1, bx[3] - bx[1])
                if abs(ax - 1) > 0.08 or abs(ay - 1) > 0.08:
                    print('page', p, 'text layer rescaled', round(ax, 2), round(ay, 2), file=sys.stderr)
                    for e in E:
                        e['x0'] = lx[0] + (e['x0'] - bx[0]) * ax; e['x1'] = lx[0] + (e['x1'] - bx[0]) * ax
                        e['y0'] = lx[1] + (e['y0'] - bx[1]) * ay; e['y1'] = lx[1] + (e['y1'] - bx[1]) * ay
            for e in E:
                inside = []
                for l in L:
                    ox = min(l['x1'], e['x1']) - max(l['x0'], e['x0'])
                    oy = min(l['y1'], e['y1']) - max(l['y0'], e['y0'])
                    if ox > 0 and oy > 0 and ox >= 0.6 * (l['x1'] - l['x0']) and ox >= 0.6 * (e['x1'] - e['x0']):
                        inside.append(l)
                e['lat'] = inside[0]['t'] if len(inside) == 1 else ''
            pages[p] = E
    allw = [core(x) for E in pages.values() for e in E for x in (e['t'], e['lat'])]
    K = known(allw)
    agreed = collections.Counter(letters(e['t']) for E in pages.values() for e in E
                                 if e['lat'] and letters(e['t']) == letters(e['lat']))
    forms = collections.defaultdict(collections.Counter)
    for E in pages.values():
        for e in E:
            if e['lat'] and letters(e['t']) == letters(e['lat']):
                forms[letters(e['t'])][core(e['t'])] += 1
    common = [k for k, n in agreed.items() if n >= 3 and len(k) >= 4]

    def near(a):
        """Agreed words one letter away from a (substitution, insertion, deletion)."""
        out = []
        for k in common:
            if abs(len(k) - len(a)) > 1 or k == a:
                continue
            if len(k) == len(a):
                if sum(x != y for x, y in zip(k, a)) == 1:
                    out.append(k)
            else:
                s_, l_ = (k, a) if len(k) < len(a) else (a, k)
                if any(l_[:i] + l_[i + 1:] == s_ for i in range(len(l_))):
                    out.append(k)
        return out

    def marked(w):
        return any(ord(c) > 127 and c.isalpha() for c in w)
    out = {}
    for p, E in pages.items():
        for e in E:
            t, lat, flag = e['t'], e['lat'], ''
            ce, cl = core(t), core(lat)
            if not ce or letters(t) == letters(lat):
                pass
            elif K(ce):
                if cl and K(cl) and letters(lat) and len(letters(t)) <= 4:
                    flag = 'd'   # two real words: check short ones (ia/in, tha/the)
            elif cl and difflib.SequenceMatcher(None, letters(t), letters(lat)).ratio() >= 0.5 and (K(cl) or agreed[letters(lat)] > max(1, agreed[letters(t)])
                         or (marked(lat) and len(letters(lat)) == len(letters(t)))):
                t, flag = fold(lat), 'l'
            elif len(letters(t)) >= 5 and near(letters(t)):
                k = max(near(letters(t)), key=lambda k: agreed[k])
                f = forms[k].most_common(1)[0][0]
                t, flag = t.replace(ce, f) if ce in t else f, 'n'
            elif not re.fullmatch(r"[A-Z]+|[\d\W]+", ce):
                flag = '?'
            e['w'] = [fold(t), flag, lat]
        # lines
        E.sort(key=lambda e: (e['y0'], e['x0']))
        lines = []
        for e in E:
            mid = (e['y0'] + e['y1']) / 2
            for ln in lines:
                if abs(ln['mid'] - mid) < 0.45 * (e['y1'] - e['y0']):
                    ln['ws'].append(e)
                    break
            else:
                lines.append(dict(mid=mid, ws=[e]))
        res = []
        for e in E:
            e['w'] += [[round(e['x0']), round(e['y0']), round(e['x1']), round(e['y1'])], e['t']]
        for ln in sorted(lines, key=lambda l: l['mid']):
            ws = sorted(ln['ws'], key=lambda e: e['x0'])
            res.append([round(ws[0]['x0']), round(min(w['y0'] for w in ws)),
                        round(max(w['y1'] - w['y0'] for w in ws)), [w['w'] for w in ws]])
        out[p] = res
    json.dump(out, open(outp, 'w'), ensure_ascii=False)

if __name__ == '__main__':
    main()
