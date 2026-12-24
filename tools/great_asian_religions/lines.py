"""Read Part Four of The Great Asian Religions into a page-by-page draft.

    python3 lines.py BOOK.pdf WORK DRAFT.md

The base is Tesseract's Latin-script reading (tools/diacritics/lat.sh, in
WORK), which keeps the macrons. It is put in reading order (from Chapter 26
on the book is set in two columns), joined into paragraphs, and compared
word by word with the scan's own text layer: where the two differ the draft
shows ⟦Latin¦layer⟧, to be settled on the page image. A word is put in
*italics* when its strokes line up better after the image is sheared by the
slope of the type than upright. A paragraph that opens with an indent starts with ¶, one after a
blank line with §; one with neither continues the column before it."""
import csv, difflib, re, sys, unicodedata
import numpy as np
import pdfplumber
from PIL import Image

FIRST, LAST = 329, 399
INTRO = range(329, 341)      # one column


def score(a, sh):
    h = a.shape[0]
    out = np.zeros(a.shape[1] + 2 * h)
    for y in range(h):
        o = h - int(round((h - y) * sh))
        out[o:o + a.shape[1]] += a[y]
    return float((np.diff(out) ** 2).sum())


def slant(img, b):
    a = img[max(0, b[1]):b[3], max(0, b[0]):b[2]]
    if a.shape[0] < 8 or a.shape[1] < 14:
        return 1.0
    a = (a < 128).astype(float)
    return max(score(a, t) for t in (.17, .21, .25, .29)) / (max(score(a, t) for t in (-.05, 0, .05)) + 1)


def norm(w):
    w = ''.join(c for c in unicodedata.normalize('NFD', w) if not unicodedata.combining(c))
    return re.sub(r"[‘’'`ʻʼ“”\"]", '', w)


def order(ws, one):
    """Words -> lines of each column, top to bottom."""
    if not ws:
        return []
    x0, x1 = min(w[0] for w in ws), max(w[2] for w in ws)
    mid = (x0 + x1) / 2
    gut = 1e9 if one else min(range(int(mid) - 90, int(mid) + 90, 3),
                              key=lambda x: (sum(w[0] < x < w[2] for w in ws), abs(x - mid)))
    lines = []
    for w in sorted(ws, key=lambda w: w[1] + w[3]):
        c, y = int((w[0] + w[2]) / 2 > gut), (w[1] + w[3]) / 2
        for ln in lines[::-1][:12]:
            if ln['c'] == c and abs(ln['y'] - y) < 17:
                ln['w'].append(w)
                break
        else:
            lines.append(dict(c=c, y=y, w=[w]))
    for ln in lines:
        ln['w'].sort()
        ln['x'] = ln['w'][0][0]
    return sorted(lines, key=lambda l: (l['c'], l['y']))


def main():
    pdf, work, out = sys.argv[1:4]
    doc = []
    with pdfplumber.open(pdf) as P:
        for p in range(FIRST, LAST + 1):
            g = np.asarray(Image.open(f'{work}/img/{p}.png').convert('L')).astype(float)
            g = g / np.percentile(g, 60) * 200
            rows = [r for r in csv.reader(open(f'{work}/tsv/{p}.tsv'), delimiter='\t', quoting=csv.QUOTE_NONE)
                    if len(r) >= 12 and r[0] == '5' and r[11].strip()]
            L = []
            for r in rows:
                x, y, w, h = map(int, r[6:10])
                if h > 110 or (h < 5 and w < 5):
                    continue
                L.append((x, y, x + w, y + h, r[11]))
            s = 300 / 72
            E = [(e['x0'] * s, e['top'] * s, e['x1'] * s, e['bottom'] * s, e['text']) for e in P.pages[p - 1].extract_words()]
            one = p in INTRO
            LL, EE = order(L, one), order(E, one)
            toks = [w for ln in LL for w in ln['w']]
            a, b = [norm(w[4]) for w in toks], [norm(w[4]) for ln in EE for w in ln['w']]
            layer = [w[4] for ln in EE for w in ln['w']]
            text = {id(w): w[4] for w in toks}
            for op, i, j, k, l in difflib.SequenceMatcher(None, a, b, autojunk=False).get_opcodes():
                if op == 'equal':
                    # one of the readings may have lost an apostrophe or a stop
                    for t, w in zip(toks[i:j], layer[k:l]):
                        u = text[id(t)]
                        if re.search(r"\w[’'‘]s?\b", w) and not re.search(r"\w[’'‘ʻ]", u):
                            text[id(t)] = '⟦' + u + '¦' + w + '⟧'
                        elif re.search(r'[\w)][.,;:]$', u) and re.search(r'[\w)][.,;:]$', w) and u[-1] != w[-1] or \
                                re.search(r'\w$', u) and re.search(r'\w[.,;:]$', w) or re.search(r'\w[.,;:]$', u) and re.search(r'\w$', w):
                            text[id(t)] = '⟦' + u + '¦' + w + '⟧'
                    continue
                if ''.join(a[i:j]) == ''.join(b[k:l]):
                    continue
                if op == 'insert':
                    if i:
                        text[id(toks[i - 1])] += ' ⟦¦' + ' '.join(layer[k:l]) + '⟧'
                    continue
                text[id(toks[i])] = '⟦' + text[id(toks[i])]
                text[id(toks[j - 1])] += '¦' + ' '.join(layer[k:l]) + '⟧'
            paras = []
            for c in (0, 1):
                C = [l for l in LL if l['c'] == c]
                if not C:
                    continue
                m = np.percentile([l['x'] for l in C], 25)
                prev = None
                for ln in C:
                    t, it = '', False
                    for w in ln['w']:
                        sl = slant(g, tuple(int(v) for v in w[:4])) > 1.08
                        if sl != it:
                            t += '*' if sl else ''
                            t = t if sl else t.rstrip() + '* '
                            it = sl
                        t += text[id(w)] + ' '
                    t = t.rstrip() + ('*' if it else '')
                    ind, gap = ln['x'] - m > 22, prev is not None and ln['y'] - prev > 58
                    if prev is None or ind or gap:
                        paras.append(('§' if gap else '') + ('¶' if ind else '') + t)
                    elif re.search(r'\w-\*?$', paras[-1]):
                        paras[-1] = paras[-1] + '¬' + t
                    else:
                        paras[-1] += ' ' + t
                    prev = ln['y']
            doc.append(f'<<{p}>>\n' + '\n'.join(paras))
    open(out, 'w').write('\n\n'.join(doc) + '\n')


if __name__ == '__main__':
    main()
