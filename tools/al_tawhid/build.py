"""Al Tawhid: OCR (hOCR with char boxes) -> section Markdown for the IFO importer.

Usage: python3 build.py OCRDIR BOOKJSON OUTDIR [--only N]
Pages: body above the footnote rule, footnotes below it (notes numbered through each chapter).
Arabic lines were blanked out before OCR (arabic.py) and the footnote lines spread apart (spread.py).
"""
import json
from scipy import ndimage
import os
import re
import statistics
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
from hocr import page_lines  # noqa: E402
import supers  # noqa: E402
import supnum  # noqa: E402
from notes_proto import rule_y  # noqa: E402

PAGE_NO = re.compile(r'^[\dIVXLCivxlc\]\[|!lJ,.\'’ ]{1,7}$')
UPPER_MIN = 0.85


def load(name, default):
    p = os.path.join(HERE, name)
    return json.load(open(p)) if os.path.exists(p) else default


MANUAL = load('manual.json', {})
MISMATCH = []
STARTS = []
# section-specific layout
HANGING = {'references', 'glossary-of-terms-of-foreign-origin'}


def norm(s):
    return re.sub(r'[^a-z]', '', s.lower())


def is_upper_line(t):
    letters = [c for c in t if c.isalpha()]
    if len(letters) < 2:
        return False
    return sum(c.isupper() for c in letters) / len(letters) >= UPPER_MIN


def lead_raised(ln):
    """Characters at the start of a line set as a superscript (a note number)."""
    w = ln['words'][0]
    n = 0
    for c in w['chars']:
        x = (c['bbox'][0] + c['bbox'][2]) / 2
        if c['ch'] in '.,' or c['bbox'][3] < ln['base'](x) - 0.3 * max(ln['xh'], 18):
            n += 1
        else:
            break
    lead = ''.join(c['ch'] for c in w['chars'][:n])
    # an ayn or hamza mark on a name (‘Abd, ’Ali) is not a note number
    if lead and all(ch in '‘’`' for ch in lead) and n < len(w['chars']) and w['chars'][n]['ch'].isalpha():
        return ''
    return lead


_NC_F = os.path.join(HERE, 'notenum_cache.json')
_NC = json.load(open(_NC_F)) if os.path.exists(_NC_F) else {}


def note_num(p, ln, lead):
    """Read the raised note number at the start of a footnote line from the (spread) page image."""
    w = ln['words'][0]
    chars = w['chars']
    rest = chars[len(lead)] if len(lead) < len(chars) else (ln['words'][1]['chars'][0] if len(ln['words']) > 1 else None)
    x0 = chars[0]['bbox'][0] - 8
    x1 = (rest['bbox'][0] - 2) if rest else chars[len(lead) - 1]['bbox'][2] + 6
    base = ln['base'](x0)
    y0 = int(min(c['bbox'][1] for c in chars[:len(lead)]) - 8)
    y1 = int(base - 0.3 * 23)
    k = '%d:%d,%d,%d,%d' % (p, x0, y0, x1, y1)
    if k not in _NC:
        import subprocess, tempfile
        from PIL import Image
        src = os.path.join(os.environ.get('TW_PIMG', 'pimg'), 's%03d.png' % p)
        if not os.path.exists(src):
            _NC[k] = ''
        else:
            img = Image.open(src).convert('L').crop((x0, y0, x1, y1))
            img = img.resize((img.width * 4, img.height * 4), Image.LANCZOS)
            pad = Image.new('L', (img.width + 80, img.height + 80), 255)
            pad.paste(img, (40, 40))
            with tempfile.NamedTemporaryFile(suffix='.png', delete=False) as f:
                pad.save(f.name)
                _NC[k] = subprocess.run(['tesseract', f.name, '-', '--psm', '7', '-c', 'tessedit_char_whitelist=0123456789'],
                                        capture_output=True, text=True, env=dict(os.environ, OMP_THREAD_LIMIT='1')).stdout.strip()
            os.remove(f.name)
        json.dump(_NC, open(_NC_F, 'w'))
    return _NC[k]


_SIMG = {}


def ink_left(p, ln):
    """Ink just left of the line's first character, in its upper half: a note number the OCR missed."""
    import numpy as np
    from PIL import Image
    if p not in _SIMG:
        src = os.path.join(os.environ.get('TW_PIMG', 'pimg'), 's%03d.png' % p)
        _SIMG[p] = np.array(Image.open(src).convert('L')) < 150 if os.path.exists(src) else None
    im = _SIMG[p]
    if im is None:
        return False
    x0 = ln['words'][0]['chars'][0]['bbox'][0]
    y0 = ln['y0']
    yb = int(ln['base'](x0) - 0.35 * 23)
    return bool(im[y0 - 4:yb, max(0, x0 - 40):x0 - 3].sum() > 15)


def word_text(w, mark, sup):
    if not sup:
        return w['text']
    if len(sup) > 6:  # forced marker
        t = sup[6] if sup[6] is not None else w['text'] + '{}'
        return t.replace('{}', mark)
    keep = [c['ch'] for c in w['chars'] if (c['bbox'][0] + c['bbox'][2]) / 2 < sup[0] - 1 or c['ch'].isalpha() and (c['bbox'][0] + c['bbox'][2]) / 2 < sup[0] + 4
            or c['ch'] in '.,;:' and c['bbox'][0] < sup[0] - 4]
    return ''.join(keep) + mark


def junk(ln):
    """Leftovers of blanked Arabic: low confidence and few real words."""
    cf = sum(w['conf'] for w in ln['words']) / len(ln['words'])
    alpha = sum(1 for w in ln['words'] if sum(ch.isalpha() for ch in w['text']) >= 3 and w['conf'] >= 70)
    return cf < 55 and alpha < 1


def clean_words(ln):
    """In a line partly made of Arabic leftovers, keep only confidently read words."""
    cf = sum(w['conf'] for w in ln['words']) / len(ln['words'])
    if cf >= 70:
        return ln
    ws = [w for w in ln['words'] if w['conf'] >= 70]
    if ws and len(ws) < len(ln['words']):
        ln = dict(ln, words=ws, text=' '.join(w['text'] for w in ws), cleaned=True)
    return ln


def fuzzy_num(s):
    t = s.translate(str.maketrans({'I': '1', 'l': '1', '|': '1', '!': '1', ']': '1', '[': '1', 'i': '1', 'J': '1',
                                   'S': '5', 'O': '0', 'o': '0'}))
    return int(t) if t.isdigit() else None


def align(reads, n):
    """Map detected markers (with OCR'd digits) onto note numbers 1..n, in order."""
    def cost(r, j):
        t = str(j)
        if r == t:
            return 0.0
        if r.endswith(t) or (len(r) > len(t) and t in r):
            return 0.2
        if not r:
            return 0.5
        if len(r) == len(t) and sum(a != b for a, b in zip(r, t)) == 1:
            return 0.4
        return 0.9
    k = len(reads)
    INF = 1e9
    dp = [[INF] * (n + 1) for _ in range(k + 1)]
    bt = [[None] * (n + 1) for _ in range(k + 1)]
    dp[0][0] = 0
    for i in range(k + 1):
        for j in range(n + 1):
            if dp[i][j] >= INF:
                continue
            if i < k and j < n and dp[i][j] + cost(reads[i], j + 1) < dp[i + 1][j + 1]:
                dp[i + 1][j + 1] = dp[i][j] + cost(reads[i], j + 1); bt[i + 1][j + 1] = 'm'
            if i < k and dp[i][j] + 1.0 < dp[i + 1][j]:
                dp[i + 1][j] = dp[i][j] + 1.0; bt[i + 1][j] = 'd'
            if j < n and dp[i][j] + 1.0 < dp[i][j + 1]:
                dp[i][j + 1] = dp[i][j] + 1.0; bt[i][j + 1] = 's'
    out = [None] * k
    i, j = k, n
    while i or j:
        b = bt[i][j]
        if b == 'm':
            out[i - 1] = j; i -= 1; j -= 1
        elif b == 'd':
            i -= 1
        else:
            j -= 1
    return out


def heading_prefix(t):
    """Normalize an OCR'd section prefix (Il, -> II.)."""
    m = re.match(r'^([IVXl1|]{1,4}|[A-H])[.,]\s+(.*)$', t)
    if not m:
        return None, t
    p = m.group(1)
    if len(p) > 1 or p in 'l1|':
        p = p.replace('l', 'I').replace('1', 'I').replace('|', 'I')
    return p, m.group(2)


def page_data(ocrdir, p, log, markers=True):
    ls = [ln for ln in page_lines('%s/%03d.hocr' % (ocrdir, p))]
    while ls and PAGE_NO.match(ls[-1]['text'].strip()) and ls[-1]['x1'] - ls[-1]['x0'] < 200:
        ls.pop()
    while ls and PAGE_NO.match(ls[0]['text'].strip()) and ls[0]['x1'] - ls[0]['x0'] < 200:
        ls.pop(0)
    ry = rule_y(p)
    body = [ln for ln in ls if ry is None or ln['y1'] <= ry + 5]
    notes = [ln for ln in ls if ry is not None and ln['y0'] > ry + 5]
    xs = sorted(ln['xh'] for ln in body if ln['xh'])
    xh_page = min(max(xs[len(xs) // 2], 28), 34) if xs else 31
    sups = {k: v + (supnum.read(p, v), p) for k, v in supers.find(p, body, xh_page).items()} if markers else {}
    # second source: trailing characters the OCR boxed as raised and digit-sized
    for li, ln in enumerate(body):
        for wi, w in enumerate(ln['words']):
            if (li, wi) in sups:
                continue
            cs = w['chars']
            k = len(cs)
            while k > 0:
                c = cs[k - 1]
                x = (c['bbox'][0] + c['bbox'][2]) / 2
                if not c['ch'].isalpha() and c['bbox'][3] < ln['base'](x) - 0.3 * xh_page:
                    k -= 1
                else:
                    break
            tail = cs[k:]
            if not tail or k == 0:
                continue
            y0 = min(c['bbox'][1] for c in tail); y1 = max(c['bbox'][3] for c in tail)
            x0 = tail[0]['bbox'][0]; x1 = tail[-1]['bbox'][2]
            up = ln['base']((x0 + x1) / 2) - y1
            if any(l2 == li and v[0] < x1 + 10 and x0 < v[2] + 10 for (l2, _w), v in sups.items()):
                continue  # the same marker, already found on the image
            if 0.68 * xh_page <= y1 - y0 <= 1.2 * xh_page and 0.3 * xh_page <= up <= 0.75 * xh_page and x1 - x0 >= 0.35 * xh_page:
                sups[(li, wi)] = (x0, y0, x1, y1, supnum.read(p, (x0, y0, x1, y1)), p)
                log.append('p%d: marker from OCR boxes: %s' % (p, w['text']))
    for dp, dsub in MANUAL.get('drop', []):
        if dp == p:
            k = next(k for k in sorted(sups) if dsub in body[k[0]]['words'][k[1]]['text'])
            del sups[k]
    for fp, fsub, fnum, *keep in MANUAL.get('markers', []):
        if fp == p:
            k = next((li, wi) for li, l2 in enumerate(body) for wi, w in enumerate(l2['words']) if fsub == w['text'])
            b = body[k[0]]['words'][k[1]]['bbox']
            sups[k] = (b[2], b[1], b[2] + 1, b[3], fnum, p, keep[0] if keep else None)
    for li, ln in enumerate(body):
        ln['page'] = p
        ln['sups'] = {wi: v for (l2, wi), v in sups.items() if l2 == li}
    out_notes = []
    for ln in notes:
        ln['page'] = p
        nm = min(l2['x0'] for l2 in notes)
        if junk(ln) and not (ln['x0'] - nm < 40 and ln['x1'] - ln['x0'] < 500 and len(ln['words']) <= 3):
            log.append('p%d: dropped note-area junk %r' % (p, ln['text'][:40]))
            continue
        c = clean_words(ln)
        if c.get('cleaned'):
            log.append('p%d: cleaned %r -> %r' % (p, ln['text'][:60], c['text'][:60]))
        out_notes.append(c)
    return body, out_notes


def build_section(ocrdir, ch, first, last, log, hyph):
    slug = ch['slug']
    hanging = slug in HANGING
    blocks = []
    notes = []
    cur = None
    allx = []
    pages = []
    for p in range(first, last + 1):
        body, nts = page_data(ocrdir, p, log, not hanging)
        pages.append((p, body, nts))
        allx += [ln['xh'] for ln in body if ln['xh']]
    body_xh = statistics.median(allx) if allx else 31

    def flush():
        nonlocal cur
        if cur and cur['lines']:
            blocks.append(cur)
        cur = None

    skip_titles = {norm(ch['title']), norm(ch.get('label', '')), 'chapter'}
    started = False
    for pi, (p, ls, nts) in enumerate(pages):
        if ls:
            full = [ln for ln in ls if ln['x1'] - ln['x0'] > 1400]
            margin = min(ln['x0'] for ln in full) if full else min(ln['x0'] for ln in ls)
            right = statistics.median([ln['x1'] for ln in full]) if full else max(ln['x1'] for ln in ls)
        li = 0
        while li < len(ls):
            ln = ls[li]
            t = ln['text'].strip()
            if not started:
                # the section's own title lines on its first page
                n = norm(t)
                if pi == 0 and (not n or n in skip_titles or n.startswith('chapter') or (is_upper_line(t) and n in norm(ch['title']))):
                    li += 1
                    continue
                started = True
            text = ' '.join(word_text(w, '⁣M%s@%d@%d⁣' % (ln['sups'][wi][4], p, ln['y0']) if wi in ln['sups'] else '', ln['sups'].get(wi))
                            for wi, w in enumerate(ln['words']))
            indent = ln['x0'] - margin
            if not hanging and is_upper_line(t) and len(t) < 80 and not ln['sups']:
                # a section heading, possibly over two lines
                hl = [t]
                while li + 1 < len(ls) and is_upper_line(ls[li + 1]['text']) and heading_prefix(ls[li + 1]['text'].strip())[0] is None and len(ls[li + 1]['text']) < 80:
                    li += 1
                    hl.append(ls[li]['text'].strip())
                pre, rest = heading_prefix(' '.join(hl))
                flush()
                kind = 'h2' if pre and re.fullmatch(r'[IVX]+', pre) else 'h3' if pre else 'h4'
                htxt = (pre + '. ' if pre else '') + rest
                blocks.append(dict(kind=kind, lines=[(htxt, ln)], page=p))
                log.append('heading p%d %s: %s' % (p, kind, htxt))
                li += 1
                continue
            if hanging:
                if len(t) <= 2 and t.isalpha() and t.isupper():
                    flush()
                    blocks.append(dict(kind='h2', lines=[(t, ln)], page=p))
                    li += 1
                    continue
                if slug == 'references':
                    # entries are set flush left and separated by a wider gap
                    if li > 0:
                        new_par = ln['y0'] - ls[li - 1]['y1'] > 30
                    else:
                        new_par = cur is None or bool(re.search(r'[.)]\s*$', cur['lines'][-1][0]))
                else:
                    new_par = indent < 15
            else:
                new_par = 25 < indent < 200
            if cur is None or new_par:
                flush()
                cur = dict(kind='p', lines=[], page=p)
            cur['lines'].append((text, ln))
            li += 1
        # footnotes of this page
        flush_note = None
        nmargin = min((ln['x0'] for ln in nts), default=0)
        for ni, ln in enumerate(nts):
            lead = lead_raised(ln)
            lconf = sum(w['conf'] for w in ln['words']) / len(ln['words'])
            if lconf < 75:
                lead = ''
            t = ln['text']
            fx = ln['words'][0]['chars'][0]['bbox'][0]
            if not lead and ln['x0'] - nmargin < 35 and lconf >= 75:
                m0 = re.match('^(["\'*%°^]{1,2}\\d{0,2})(?=[A-Z\\[(])', t)
                if m0:
                    lead = m0.group(1)
                    log.append('p%d: note number read as %r: %s' % (p, lead, t[:40]))
            starts = bool(lead) or (fx - nmargin > 14 and ink_left(p, ln))
            if not starts and ni > 0:
                prev = nts[ni - 1]
                nright = max(max(l2['x1'] for l2 in nts), 1900)
                if ln['x0'] - nmargin < 35 and ln['y0'] - prev['y1'] < 100 and prev['x1'] < nright - 150 and re.search(r'[.)”"\]]\s*$', prev['text']):
                    starts = True
                    log.append('p%d: note start after a short line: %s' % (p, t[:50]))
            if ni == 0 and not starts:
                prev = notes[-1] if notes else None
                ends = prev and re.search(r'[.)”"\]]\s*$', prev['lines'][-1][0].strip())
                if not prev or (ends and not re.match(r'^[a-z(]', t)):
                    starts = True
                    log.append('p%d: note start without visible number: %s' % (p, t[:50]))
            for mp_, msub in MANUAL.get('note_start', []):
                if mp_ == p and msub in t:
                    starts = True
            for mp_, msub in MANUAL.get('note_join', []):
                if mp_ == p and msub in t:
                    starts = False
                    log.append('p%d: joined to the note before: %s' % (p, t[:50]))
            if starts:
                body_t = t[len(lead):].lstrip() if lead and t.startswith(lead) else t
                notes.append(dict(kind='note', lines=[(body_t, ln)], page=p, num='',
                                  nomark=any(mp_ == p and msub in t for mp_, msub in MANUAL.get('no_marker', []))))
                STARTS.append((p, ln['y0']))
            else:
                notes[-1]['lines'].append((t, ln))
    flush()
    return blocks, notes


def join_lines(lines, hyph):
    out = ''
    for text, _ln in lines:
        text = text.strip()
        if not text:
            continue
        if not out:
            out = text
            continue
        if out.endswith('-') and not out.endswith('--') and re.search(r'[A-Za-z]-$', out):
            m1 = re.search(r'([A-Za-z⁣M]+)-$', out)
            m2 = re.match(r'([A-Za-z]+)', text)
            if m1 and m2 and hyph(m1.group(1), m2.group(1)):
                out = out + text
            else:
                out = out[:-1] + text
        else:
            out += ' ' + text
    return out


def main():
    ocrdir, bookjson, outdir = sys.argv[1:4]
    only = int(sys.argv[sys.argv.index('--only') + 1]) if '--only' in sys.argv else None
    manifest = json.load(open(bookjson))
    hyphen_words = load('hyphen_counts.json', {})
    import spell

    def hyph(a, b):
        k = (a + '-' + b).lower()
        j = (a + b).lower()
        if hyphen_words.get(k, 0) or hyphen_words.get(j, 0):
            return hyphen_words.get(k, 0) > hyphen_words.get(j, 0)
        if spell.ok(a + b) or spell.ok(j):
            return False
        return spell.ok(a) and spell.ok(b) and len(a) > 1 and len(b) > 1

    chs = [c for c in manifest['chapters'] if 'slug' in c]
    # last PDF page of each section: the page before the next one, unless given here
    LAST = {'introduction-to-the-second-edition': 14, 'preface': 17, 'references': 238, 'glossary-of-terms-of-foreign-origin': 253}
    for i, c in enumerate(chs):
        c['_last'] = LAST.get(c['slug'], chs[i + 1]['pdf_page'] - 1 if i + 1 < len(chs) else 253)
    report = {}
    for num, ch in enumerate(chs, 1):
        if only and num != only:
            continue
        first, last = ch['pdf_page'], ch['_last']
        log = []
        blocks, notes = build_section(ocrdir, ch, first, last, log, hyph)
        for x in log:
            print('  ', x)
        texts = {}
        allmarks = []
        for bi, b in enumerate(blocks):
            if b['kind'] == 'p':
                texts[bi] = join_lines(b['lines'], hyph)
                allmarks += re.findall('⁣M([^@⁣]*)@(\\d+)@(\\d+)⁣', texts[bi])
        # footnotes: markers and notes in order, preferring the same page (a note may be printed
        # on the page before or after its marker)
        mp = [int(pg) for _, pg, _ in allmarks]
        npg = [n['page'] for n in notes]
        K, N = len(mp), len(npg)
        INF = 1e9
        dp = [[INF] * (N + 1) for _ in range(K + 1)]
        bt = [[None] * (N + 1) for _ in range(K + 1)]
        dp[0][0] = 0
        for i in range(K + 1):
            for j in range(N + 1):
                if dp[i][j] >= INF:
                    continue
                if i < K and j < N:
                    d = abs(mp[i] - npg[j])
                    c = 0 if d == 0 else 0.4 if d == 1 else 0.8 if d == 2 else 5
                    r, t = allmarks[i][0], str(j + 1)
                    c += 0 if r == t else 0.02 if (r.endswith(t) or t in r) else 0.05 if r else 0.04
                    if dp[i][j] + c < dp[i + 1][j + 1]:
                        dp[i + 1][j + 1] = dp[i][j] + c; bt[i + 1][j + 1] = 'm'
                if i < K and dp[i][j] + 1 < dp[i + 1][j]:
                    dp[i + 1][j] = dp[i][j] + 1; bt[i + 1][j] = 'd'
                sc = (0 if notes[j]['nomark'] else 1) if j < N else 0
                if j < N and dp[i][j] + sc < dp[i][j + 1]:
                    dp[i][j + 1] = dp[i][j] + sc; bt[i][j + 1] = 's'
        assign = [None] * K
        i, j = K, N
        while i or j:
            bb = bt[i][j]
            if bb == 'm':
                assign[i - 1] = j; i -= 1; j -= 1
            elif bb == 'd':
                i -= 1
            else:
                j -= 1
        got = {a for a in assign if a}
        for k, a in enumerate(assign):
            if a is None:
                MISMATCH.append((num, mp[k], 'extra marker', allmarks[k][2]))
                print('   EXTRA MARKER p%d y%s' % (mp[k], allmarks[k][2]))
            elif mp[k] != npg[a - 1]:
                print('   note %d on p%d, marker on p%d' % (a, npg[a - 1], mp[k]))
        for n in range(1, N + 1):
            if n not in got and not notes[n - 1]['nomark']:
                MISMATCH.append((num, npg[n - 1], 'note without marker', n))
                print('   NOTE WITHOUT MARKER %d p%d: %s' % (n, npg[n - 1], join_lines(notes[n - 1]['lines'], hyph)[:60]))
        with open(outdir + '/_marks-%02d.txt' % num, 'w') as fh:
            for k, a in enumerate(assign):
                fh.write('%s\t%s\t%s\t%s\n' % (a, allmarks[k][0], allmarks[k][1], allmarks[k][2]))
        it = iter(assign)
        md = []
        nmark = 0
        for bi, b in enumerate(blocks):
            if b['kind'] in ('h2', 'h3', 'h4'):
                md.append({'h2': '##', 'h3': '###', 'h4': '####'}[b['kind']] + ' ' + b['lines'][0][0])
                continue

            def sub(_m):
                nonlocal nmark
                a = next(it)
                if a is None:
                    return ''
                nmark += 1
                return '[^%d]' % a
            md.append(re.sub('⁣M[^⁣]*⁣', sub, texts[bi]))
        print('  note numbers read:', ' '.join(repr(b['num']) for b in notes))
        for i, b in enumerate(notes):
            md.append('[^%d]: %s' % (i + 1, join_lines(b['lines'], hyph)))
        open('%s/%02d-%s.md' % (outdir, num, ch['slug']), 'w').write('\n\n'.join(md).rstrip() + '\n')
        report[ch['slug']] = dict(pages='%d-%d' % (first, last), markers=nmark, notes=len(notes))
        print(num, ch['slug'], report[ch['slug']])
    json.dump(report, open(outdir + '/_report.json', 'w'), indent=1)
    json.dump(MISMATCH, open(outdir + '/_mismatch.json', 'w'))
    json.dump(STARTS, open(outdir + '/_starts.json', 'w'))
    print('pages to check:', len(MISMATCH))


if __name__ == '__main__':
    main()
