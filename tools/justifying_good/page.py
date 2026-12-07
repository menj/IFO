"""One page of the typescript: body lines and footnotes, each word checked against the PDF's own text layer.

The scan's PDF carries an OCR text layer (ABBYY). Tesseract and ABBYY make different mistakes on this
typewriter face (Tesseract: q read as a or o, p as v; ABBYY: w read as xr, spurious full stops), so each
Tesseract word is compared with the ABBYY word at the same place and the one that is a dictionary word kept.
"""
import json
import os
import re
import statistics

import numpy as np
from PIL import Image

import spell
from hocr import page_lines
from rule import find_rule

WORK = os.environ.get('JG_WORK', 'jg')
_ABBYY = None
DIGITLIKE = re.compile(r'^[0-9lIi|!?*^°\'’"‘“”`~,.:;)(\]\[}{-]{1,4}$')
TESS_SWAPS = {('v', 'p'), ('a', 'q'), ('o', 'q'), ('n', 'p'), ('V', 'P')}
# pages where the rule is typed into a line of text and is found by hand
RULE_AT = {195: 2888, 259: 2965}
SUPCH = set('0123456789lIi|!?*^°\'’"‘“”`~')


def abbyy(p):
    global _ABBYY
    if _ABBYY is None:
        _ABBYY = json.load(open(os.path.join(WORK, 'abbyy.json')))
    return _ABBYY[p - 1]


def core(t):
    m = re.match(r'^([^\w]*)(.*?)([^\w]*)$', t)
    return m.groups()


# real words that are, in this typescript, always a misreading ("as", "is", "see", "was", "in a", "the", "is")
NOTWORDS = {'ag', 'ig', 'gee', 'wag', 'ina', 'te', 'ls', 'tne'}


def word_ok(w):
    w = w.replace('’', "'")
    if w.lower() in NOTWORDS:
        return False
    if not re.search(r'[A-Za-z]', w):
        return True
    parts = [x for x in re.split(r"[-/]", w) if x]
    return all(spell.ok(x) or spell.ok(x.lower()) or spell.ok(x.capitalize()) for x in parts)


# words Tesseract misreads on this typewriter face where the PDF's text layer has the right one
# (checked in context: each pair is a misreading wherever it occurs)
PREFER_ABBYY = {
    ('hag', 'has'),
    ('game', 'same'),
    ('concent', 'concept'),
    ('es', 'as'),
    ('vower', 'power'),
    ('morel', 'moral'),
    ('wheat', 'what'),
    ('naturel', 'natural'),
    ('cower', 'power'),
    ('whet', 'what'),
    ('oven', 'open'),
    ('Goes', 'does'),
    ('Go', 'do'),
    ('go', 'so'),
    ('tyne', 'type'),
    ('seale', 'scale'),
    ('prover', 'proper'),
    ('nero', 'hero'),
    ('lew', 'law'),
    ('facet', 'fact'),
    ('ert', 'art'),
    ('ell', 'all'),
    ('cen', 'can'),
    ('celled', 'called'),
    ('cage', 'case'),
    ('anole', 'apple'),
    ('ane', 'and'),
    ('ail', 'all'),
    ('accented', 'accepted'),
    ('accent', 'accept'),
    ('Tor', 'for'),
    ('vain', 'pain'),
    ('var', 'par'),
    ('ts', 'is'),
    ('hes', 'has'),
    ('Chan', 'Chap'),
    ('Chav', 'Chap'),
    ('po', 'pp'),
    ('vo', 'p'),
    ('ere', 'are'),
    ('ea', 'a'),
    ('e', 'a'),
    ('en', 'an'),
    ('end', 'and'),
    ('et', 'at'),
    ('pe', 'be'),
    ('de', 'be'),
    ('put', 'but'),
    ('out', 'but'),
    ('then', 'than'),
    ('fell', 'fall'),
    ('fear', 'far'),
    ('commends', 'commands'),
    ('commended', 'commanded'),
    ('Dower', 'power'),
    ('Morel', 'Moral'),
    ('Whet', 'What'),
    ('Wheat', 'What'),
    ('Trey', 'They'),
    ('Bus', 'But'),
    ('Mex', 'Max'),
    ('Suck', 'Such'),
    ('Cound', 'bound'),
    ('Doth', 'both'),
    ('Dy', 'by'),
    ('Af', 'if'),
    ('lite', 'life'),
    ('lire', 'life'),
    ('leeds', 'leads'),
    ('loges', 'logos'),
    ('mist', 'must'),
    ('mince', 'mind'),
    ('ming', 'mind'),
    ('nut', 'put'),
    ('oath', 'path'),
    ('ratner', 'rather'),
    ('reel', 'real'),
    ('rung', 'runs'),
    ('sect', 'act'),
    ('shell', 'shall'),
    ('shan', 'than'),
    ('Shan', 'Chap'),
    ('sneaker', 'speaker'),
    ('stags', 'stage'),
    ('stoop', 'stop'),
    ('thins', 'thing'),
    ('tue', 'the'),
    ('vil', 'vii'),
    ('gay', 'say'),
    ('gan', 'gap'),
    ('git', 'cit'),
    ('goon', 'soon'),
    ('gone', 'some'),
    ('fells', 'falls'),
    ('fer', 'far'),
    ('eases', 'cases'),
    ('eas', 'as'),
    ('dogs', 'does'),
    ('diane', 'plane'),
    ('baa', 'had'),
    ('hos', 'has'),
    ('heave', 'have'),
    ('ir', 'if'),
    ('maine', 'main'),
    ('materiel', 'material'),
    ('mow', 'know'),
    ('ore', 'are'),
    ('outs', 'out'),
    ('pd', 'pp'),
    ('priors', 'priori'),
    ('provably', 'probably'),
    ('Pact', 'fact'),
    ('oy', 'by'),
    ('anole', 'apple'),
    ('cur', 'our'),
    ('cues', 'ques'),
    ('Gans', 'dans'),
}


def choose(t, a):
    """Tesseract word t, ABBYY reading a of the same place: the better one."""
    if a is None:
        return t, None
    lt, ct, tt = core(t)
    la, ca, ta = core(a)
    if ct == ca or not ca or not ct:  # no letters read here: a raised number or punctuation, not a word to replace
        return t, None
    if (ct, ca) in PREFER_ABBYY:
        return lt + ca + tt, [t, lt + ca + tt]
    if ct and word_ok(ct) and not re.search(r'\d', ct):
        return t, None
    # the letters Tesseract confuses on this typeface (v for p, a or o for q), and nothing else different
    if len(ct) == len(ca) and all(x == y or (x, y) in TESS_SWAPS for x, y in zip(ct, ca)):
        return lt + ca + tt, [t, lt + ca + tt]
    if word_ok(ca) and not re.search(r'\d', ca) and abs(len(ca) - len(ct)) <= 2:
        return lt + ca + tt, [t, lt + ca + tt]
    return t, None


class Page:
    def __init__(self, p):
        self.p = p
        img = os.path.join(WORK, 'pimg', '%03d.png' % p)
        self.ink = np.asarray(Image.open(img).convert('L')) < 128
        H, Wd = self.ink.shape
        ls = page_lines(os.path.join(WORK, 'ocr', '%03d.hocr' % p))
        a = abbyy(p)
        s = Wd / a['w']
        self.abw = [(x0 * s, y0 * s, x1 * s, y1 * s, t) for x0, y0, x1, y1, t in a['words']]
        ls = sorted(ls + self.missed_lines(ls, H), key=lambda l: (l['y0'], l['x0']))
        # the ProQuest footer and everything below it
        cut = next((l['y0'] for l in ls if 'Reproduced' in l['text'] or 'reproduction prohibited' in l['text']), H)
        ls = [l for l in ls if l['y1'] < cut - 5]
        self.lines = ls
        long_ = [l['x0'] for l in ls if len(l['text']) > 40]
        self.left = int(statistics.median(long_)) if long_ else int(statistics.median([l['x0'] for l in ls] or [300]))
        # the page number at the top right (or alone at the top)
        self.number = None
        if ls and ls[0]['y0'] < 330 and len(ls[0]['text'].strip()) <= 8:
            self.number = ls[0]['text'].strip()
            ls.pop(0)
        top = ls[0]['y0'] if ls else 0
        self.rule = RULE_AT.get(p) or find_rule(img, self.left, top + 150)
        self.body = [l for l in ls if self.rule is None or l['y1'] < self.rule]
        # a note's first line can sit close under the rule, its raised number reaching above it
        self.notes = [l for l in ls if self.rule is not None and l['y1'] >= self.rule and l['y0'] > self.rule - 40]
        self.swaps = []
        for l in ls:
            for w in l['words']:
                w['under'] = self.underlined(l, w)
                w['fixed'] = w['text']
                if not DIGITLIKE.match(w['text']):
                    t, sw = choose(w['text'], self.abbyy_at(w['bbox']))
                    w['fixed'] = t
                    if sw:
                        self.swaps.append(sw)

    def missed_lines(self, ls, H):
        """Lines Tesseract left out (a few, mostly first lines of footnotes), made from the PDF's text layer."""
        miss = []
        for x0, y0, x1, y1, t in self.abw:
            cx, cy = (x0 + x1) / 2, (y0 + y1) / 2
            if cy < 330 or cy > H - 260:
                continue  # page numbers; the ProQuest footer
            if not any(l['x0'] - 10 <= cx <= l['x1'] + 10 and l['y0'] - 8 <= cy <= l['y1'] + 8 for l in ls):
                miss.append((x0, y0, x1, y1, t))
        out = []
        for w in sorted(miss, key=lambda w: (w[1] + w[3]) / 2):
            cy = (w[1] + w[3]) / 2
            if out and abs(cy - out[-1]['cy']) < 20:
                out[-1]['ws'].append(w)
            else:
                out.append({'cy': cy, 'ws': [w]})
        lines = []
        for g in out:
            ws = sorted(g['ws'])
            if sum(len(w[4]) for w in ws) < 3:
                continue
            words = []
            for x0, y0, x1, y1, t in ws:
                bb = tuple(int(v) for v in (x0, y0, x1, y1))
                n = max(1, len(t))
                chars = [{'ch': ch, 'bbox': (int(x0 + (x1 - x0) * k / n), bb[1], int(x0 + (x1 - x0) * (k + 1) / n), bb[3])}
                         for k, ch in enumerate(t)]
                words.append({'bbox': bb, 'conf': 0, 'chars': chars, 'text': t})
            y0 = min(w['bbox'][1] for w in words)
            y1 = max(w['bbox'][3] for w in words)
            ln = {'x0': words[0]['bbox'][0], 'y0': y0, 'x1': words[-1]['bbox'][2], 'y1': y1, 'par': -1, 'slope': 0.0,
                  'off': 0, 'xsize': 0, 'words': words, 'text': ' '.join(w['text'] for w in words), 'xh': 27,
                  'conf': 0, 'h': 36, 'abbyy': True}
            ln['base'] = lambda x, b=y1 - 6: b
            lines.append(ln)
        return lines

    def abbyy_at(self, bb):
        x0, y0, x1, y1 = bb
        hits = []
        for a in self.abw:
            ox = min(x1, a[2]) - max(x0, a[0])
            oy = min(y1, a[3]) - max(y0, a[1])
            if ox > 0 and oy > 0 and ox >= 0.5 * min(x1 - x0, a[2] - a[0]):
                hits.append(a)
        if not hits:
            return None
        hits.sort()
        return ''.join(h[4] for h in hits)

    def underlined(self, l, w):
        x0, y0, x1, y1 = w['bbox']
        base = l['base'](x0)
        xh = l['xh'] or 30
        if self.rule is not None and 0 <= self.rule - base <= xh + 5:
            return False  # the rule typed close under the last line of text (p. 259)
        band = self.ink[int(base + 2):int(base + 0.9 * xh), x0:x1]
        if band.size == 0 or x1 - x0 < 8:
            return False
        return band.mean(axis=1).max() >= 0.8


def raised_tail(l, w):
    """The trailing characters of w that are raised above the line (a note number typed half a line up)."""
    base = l['base'](w['bbox'][0])
    xh = l['xh'] or 30
    tail = []
    for c in reversed(w['chars']):
        if c['ch'] in SUPCH and c['bbox'][3] < base - 0.45 * xh:
            tail.append(c)
        else:
            break
    return list(reversed(tail))


def find_markers(pg):
    """Note markers in the body: [(line index, word index, reading, x)] in reading order.

    A marker is either raised characters at the end of a word, or a short line of its own between two lines of
    text (Tesseract reads the raised number as a line); the latter belongs to the line below, after the word
    that ends just before it.
    """
    out = []
    body = pg.body
    xh_med = statistics.median([l['xh'] for l in body if l['xh']] or [30])
    for li, l in enumerate(body):
        tiny = len(l['text'].replace(' ', '')) <= 4 and all(DIGITLIKE.match(w['text']) for w in l['words']) \
            and (l['y1'] - l['y0']) < 2.2 * xh_med
        if tiny:
            below = next((k for k in range(li + 1, len(body)) if body[k]['y0'] > l['y0'] and not (
                len(body[k]['text'].replace(' ', '')) <= 4)), None)
            if below is None:
                continue
            x = l['words'][0]['bbox'][0]
            ws = body[below]['words']
            wi = max([k for k, w in enumerate(ws) if w['bbox'][2] <= x + 25] or [0])
            out.append((below, wi, l['text'].replace(' ', ''), x, 'line'))
            continue
        for wi, w in enumerate(l['words']):
            tail = raised_tail(l, w)
            if tail and len(tail) < len(w['chars']):
                out.append((li, wi, ''.join(c['ch'] for c in tail), tail[0]['bbox'][0], 'tail'))
            elif tail and len(tail) == len(w['chars']) and wi > 0:
                out.append((li, wi - 1, ''.join(c['ch'] for c in tail), tail[0]['bbox'][0], 'word'))
    out.sort(key=lambda m: (body[m[0]]['y0'], m[3]))
    return out


def parse_notes(pg):
    """Footnotes: [(number reading or None for a continuation, [lines])]."""
    notes = []
    for l in pg.notes:
        ind = l['x0'] - pg.left
        first = l['words'][0]['text']
        # a note's first line is indented about two hundred pixels and opens with its raised number; its other
        # lines start at the margin (a quotation inside a note is indented too, but opens with a word)
        c = l['words'][0]['chars'][0] if l['words'][0]['chars'] else None
        base = l['base'](l['x0'])
        raised = c is not None and c['bbox'][3] < base - 0.3 * (l['xh'] or 27)
        starts = ind > 100 and (not first[:1].isalpha() or raised or len(core(first)[1]) <= 1)
        if starts or not notes:
            notes.append([first if starts else None, [l]])
        else:
            notes[-1][1].append(l)
    return notes


def ink_base(pg, l, xa=None, xb=None):
    """The baseline of a line of type, from the image: the lowest row where the line's ink is still dense
    (the foot of the lower-case letters), looking no further than a few pixels under Tesseract's baseline
    (an underline lies lower)."""
    y0 = l['y0']
    y1 = int(l['base'](l['x0'] if xa is None else xa)) + 4
    prof = pg.ink[y0:y1 + 1, (l['x0'] if xa is None else max(0, xa)):(l['x1'] if xb is None else xb)].mean(axis=1)
    if prof.size < 3 or prof.max() == 0:
        return l['base'](l['x0'])
    dense = np.where(prof >= 0.4 * prof.max())[0]
    return y0 + int(dense[-1])


def local_base(pg, l, gx0, gx1):
    """The baseline beside columns gx0..gx1 (the text on either side, not what lies between)."""
    y0 = l['y0']
    y1 = int(l['base'](gx0)) + 4
    cols = np.concatenate([pg.ink[y0:y1 + 1, max(0, gx0 - 250):max(0, gx0 - 4)],
                           pg.ink[y0:y1 + 1, gx1 + 4:gx1 + 250]], axis=1)
    prof = cols.mean(axis=1)
    if prof.size < 3 or prof.max() == 0:
        return l['base'](gx0)
    dense = np.where(prof >= 0.4 * prof.max())[0]
    return y0 + int(dense[-1])


def raised_blobs(pg):
    """Ink in the gap above each body line, the size of a typed digit: the raised note numbers.

    Returns [(line index, x0, x1, y0, y1)], adjacent blobs (two-digit numbers) merged, in reading order.
    """
    from scipy import ndimage
    out = []
    body = [l for l in pg.body if len(l['text'].replace(' ', '')) > 4]
    xh = statistics.median([l['xh'] for l in body if l['xh']] or [27])
    bases = [ink_base(pg, l) for l in body]
    for i, l in enumerate(body):
        base = bases[i]
        top = bases[i - 1] + 0.7 * xh if i else base - 2.4 * xh  # not as high as a page number
        bot = base - 0.18 * xh  # letters reach down to here; a component touching this edge is text
        if bot - top < 1.6 * xh:
            continue  # single-spaced lines: no room for a raised number
        y0, y1 = int(top), int(bot)
        band = pg.ink[y0:y1, pg.left - 40:]
        lab, n = ndimage.label(band, structure=np.ones((3, 3)))
        blobs = []
        for k, sl in enumerate(ndimage.find_objects(lab)):
            h = sl[0].stop - sl[0].start
            w = sl[1].stop - sl[1].start
            if sl[0].stop >= band.shape[0] - 1 or sl[0].start == 0:
                continue
            if 1.15 * xh <= h <= 2.1 * xh and w <= 1.3 * xh and (lab[sl] == k + 1).sum() > 25:
                # a raised number stands alone at its height; a letter of a line Tesseract missed has neighbours
                r0, r1 = sl[0].start, sl[0].stop
                c0, c1 = sl[1].start, sl[1].stop
                # look only above the line's x-height, where the line itself has nothing but ascenders
                r1w = max(r0 + 4, min(r1, int(base - 1.1 * xh) - y0))
                win = band[r0:r1w, max(0, c0 - 120):c1 + 120]
                own = (lab[r0:r1w, max(0, c0 - 120):c1 + 120] == k + 1).sum()
                near = (win.sum() - own) / win.size
                if near > 0.08:
                    continue
                # the line may slant: its baseline measured beside the blob
                gx0, gx1 = c0 + pg.left - 40, c1 + pg.left - 40
                lb = local_base(pg, l, gx0, gx1)
                if y0 + r1 > lb - 0.18 * xh:
                    continue
                blobs.append([sl[1].start + pg.left - 40, sl[1].stop + pg.left - 40, sl[0].start + y0, sl[0].stop + y0])
        blobs.sort()
        merged = []
        for b in blobs:
            if merged and b[0] - merged[-1][1] < 0.5 * xh:
                merged[-1][1] = b[1]
                merged[-1][2] = min(merged[-1][2], b[2])
                merged[-1][3] = max(merged[-1][3], b[3])
            else:
                merged.append(b)
        li = pg.body.index(l)
        out += [(li, *m) for m in merged]
    return out
