"""On Arabism: OCR (hOCR with char boxes) of the split pages -> chapter Markdown for the IFO importer.

Usage: python3 build.py OCRDIR BOOKJSON OUTDIR [--only N]
Page numbers here are those of the split pages (split.py): printed page n is split page n + 11.
"""
import collections
import json
import re
import statistics
import sys

sys.path.insert(0, __file__.rsplit('/', 1)[0])
from hocr import page_lines  # noqa: E402
import supers  # noqa: E402
import supnum  # noqa: E402
import spell  # noqa: E402

QUOTES = set('\'"‘’“”`´')
PAGE_NO = re.compile(r'^[\dIVXLCivxlc\]\[|!lJ,.:;\'’ _-]{1,9}$')
NUMLIKE = r'[0-9Il|!\]\[iJSOo]'


def raised(ln, c):
    x = (c['bbox'][0] + c['bbox'][2]) / 2
    return c['bbox'][3] < ln['base'](x) - max(6, 0.35 * (ln['xh'] or 28))


def is_sup(ln, c):
    """A superscript note-number glyph: raised, but taller than a quotation mark."""
    x = (c['bbox'][0] + c['bbox'][2]) / 2
    h = c['bbox'][3] - c['bbox'][1]
    up = ln['base'](x) - c['bbox'][3]
    if c['ch'].isalpha() and c['ch'] not in 'IlOoS':
        return False
    return h >= 17 and 12 <= up <= 22


def word_text(ln, w, mark, sup=None):
    """Word text; when a superscript follows it, drop the OCR junk it became and add mark."""
    if not sup:
        return w['text']
    if len(sup) > 6:  # forced marker: given word text
        t = sup[6] if sup[6] is not None else w['text'] + '{}'
        return t.replace('{}', mark)
    keep = [c['ch'] for c in w['chars'] if (c['bbox'][0] + c['bbox'][2]) / 2 < sup[0] - 1 or c['ch'].isalpha() and (c['bbox'][0] + c['bbox'][2]) / 2 < sup[0] + 4
            or c['ch'] in '.,;:' and c['bbox'][0] < sup[0] - 4]
    return ''.join(keep) + mark


def line_text(ln, sups, li, mark='\u2063M\u2063'):
    return ' '.join(word_text(ln, w, mark, sups.get((li, wi))) for wi, w in enumerate(ln['words']))


SECTIONS = json.load(open(__file__.rsplit('/', 1)[0] + '/sections.json'))
OFFSET = 11  # split page = printed page + OFFSET


def chapter_ranges(manifest):
    # numbered by position among all chapters, as the importer names the files; a chapter with no
    # section here (the one-paragraph Acknowledgement) is written by hand and skipped
    chs = [c for c in manifest['chapters'] if 'slug' in c]
    return [(i + 1, c, SECTIONS[c['slug']]['pages'][0], SECTIONS[c['slug']]['pages'][1]) for i, c in enumerate(chs) if c['slug'] in SECTIONS]


def fuzzy_num(s):
    t = s.translate(str.maketrans({'I': '1', 'l': '1', '|': '1', '!': '1', ']': '1', '[': '1', 'i': '1', 'J': '1',
                                   'S': '5', 'O': '0', 'o': '0'}))
    return int(t) if t.isdigit() else None


def align(reads, n, labels=None):
    """Map detected markers (with OCR'd digits) onto note numbers 1..n, in order.
    labels: the number printed for each note, where the print numbers some notes twice."""
    def cost(r, j):
        t = str(labels[j - 1]) if labels else str(j)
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


def new_par_like(ln, margin):
    return False


def norm(s):
    return re.sub(r'[^a-z]', '', s.lower())


def pitch(ln):
    """Width per character of a long line (smaller type sets more characters to the line)."""
    n = len(ln['text'])
    return (ln['x1'] - ln['x0']) / n if n > 30 else None


def caps(t):
    letters = [c for c in t if c.isalpha()]
    return bool(letters) and sum(c.isupper() for c in letters) >= 0.8 * len(letters)


def ln_page(ls):
    return ls[0]['page'] if ls else 0




def manual_heading(ls, li, page, used=()):
    """A heading of manual.json "headings" on line li: (spec, number of lines) or None."""
    for h in MANUAL.get('headings', []):
        if id(h) in used or (h[0] is not None and h[0] != page):
            continue
        if h[1] in ls[li]['text'] and len(ls[li]['text']) < 95:
            return h, h[4]
    return None


# Checked against the page images: markers the detector missed or invented, and note numbers OCR misread.
HKINDS = ('h0', 'h2', 'h3', 'h4', 'h5', 'h6')
ROMAN = re.compile(r'^[IVXLC]+$')
# Arabic particles in transliterated titles and names
PARTICLES = {'al', 'wa', 'fi', 'ibn', 'bin', 'ud', 'li', 'min', 'ila', 'an', 'bi', 'ul', 'abu', 'bn'}


def junk_line(text):
    """Scanner noise read as text: mostly capital clusters and short fragments that are not words."""
    toks = re.findall(r'[A-Za-z]+', text)
    junk = [t for t in toks if (re.match(r'^[A-Z]{2,}$', t) or (len(t) <= 3 and t.islower()))
            and not ROMAN.match(t) and not spell.ok(t.lower()) and t.lower() not in PARTICLES]
    good = [t for t in toks if len(t) >= 3 and (spell.ok(t) or spell.ok(t.lower()))]
    return len(junk) >= 2 and len(junk) >= len(good) * 0.5


MANUAL = json.load(open(__file__.rsplit('/', 1)[0] + '/manual.json'))


def build_chapter(ocrdir, num, ch, first, last, log):
    pages = []
    for p in range(first, last + 1):
        ls = page_lines('%s/%03d.hocr' % (ocrdir, p))
        # drop page numbers (top or bottom, short, number-like)
        # scanner noise read as a short line: not one real word of three letters or more
        # (a word ending a sentence is kept: the tail of a hyphenated word, "phets." after "pro-")
        ls = [l2 for l2 in ls if len(l2['text']) > 20 or any(spell.ok(x) for x in re.findall(r'[A-Za-z]{3,}', l2['text']))
              or re.search(r'\d', l2['text']) or re.search(r'[a-z]{3,}[.?!’”]', l2['text'])]
        # a blot at the foot of the page read as a line of stray capitals ("ee 4 ESE ES ey eae")
        # (only among the last lines of the page, below the text block)
        ls = [l2 for i, l2 in enumerate(ls) if i < len(ls) - 3 or not (junk_line(l2['text']) or (
            len(l2['text'].strip()) < 25 and not any(spell.ok(x) for x in re.findall(r'[A-Za-z]{3,}', l2['text']))
            and not PAGE_NO.match(l2['text'].strip()) and not re.search(r'bid|cit|Qur|\d:\d|\bpp?\.|^\W*\d{1,3}\s*[.,]', l2['text'])))]
        # noise lines the rules above miss, listed by hand
        ls = [l2 for l2 in ls if not any(dp == p and sub in l2['text'] for dp, sub in MANUAL.get('drop_lines', []))]
        # page numbers: a short number-like line (one with a digit anywhere; a roman numeral only first or last)
        ls = [l2 for i, l2 in enumerate(ls) if not (PAGE_NO.match(l2['text'].strip())
                                                   and (re.search(r'\d', l2['text']) or i in (0, len(ls) - 1)))]
        sups = {k: v + (supnum.read(p, v), p) for k, v in supers.find(p, ls).items()}
        for dp, dsub in MANUAL.get('drop', []):
            if dp == p:
                k = next((k for k in sorted(sups) if (abs(sups[k][1] - dsub) < 15 if isinstance(dsub, int)
                                                    else dsub in ls[k[0]]['words'][k[1]]['text'])), None)
                if k is None:
                    log.append('DROP NOT FOUND p%d %s' % (p, dsub))
                else:
                    del sups[k]
        for fp, fsub, fnum, *keep in MANUAL.get('markers', []):
            if fp == p:
                k = next((li, wi) for li, l2 in enumerate(ls) for wi, w in enumerate(l2['words']) if fsub in w['text'])
                b = ls[k[0]]['words'][k[1]]['bbox']
                sups[k] = (b[2], b[1], b[2] + 1, b[3], fnum, p, keep[0] if keep else None)
        for li, ln in enumerate(ls):
            ln['page'] = p
            ln['sups'] = {wi: v for (l2, wi), v in sups.items() if l2 == li}
        pages.append(ls)

    allx = [ln['xh'] for ls in pages for ln in ls if ln['xh']]
    body_xh = statistics.median(allx) if allx else 28
    pitches = [pitch(ln) for ls in pages for ln in ls if pitch(ln)]
    body_pitch = statistics.median(pitches) if pitches else 22

    blocks = []  # (kind, text) kind: p, h2, h3, h4, q, note
    notes_count = [0]
    offset = [0]
    used = set()
    notes_mode = False
    cur = None  # current paragraph: dict(kind, lines)

    def flush():
        nonlocal cur
        if cur and cur['lines']:
            blocks.append(cur)
        cur = None

    for pi, ls in enumerate(pages):
        if not ls:
            continue
        full = [ln for ln in ls if ln['x1'] - ln['x0'] > 1200]
        margin = statistics.median(sorted(ln['x0'] for ln in full)[:max(1, len(full) // 2)]) if full else min(ln['x0'] for ln in ls)
        right = statistics.median([ln['x1'] for ln in full]) if full else max(ln['x1'] for ln in ls)
        start = 0
        if pi == 0:
            # skip the part and chapter titles on the opening page (lines set in capitals, before any section heading)
            while start < len(ls) and not manual_heading(ls, start, ln_page(ls)) and caps(ls[start]['text']):
                start += 1
        skip_to = -1

        def ind(l2):
            return 25 < l2['x0'] - margin < 200 and not (l2['xh'] and l2['xh'] < body_xh * 0.9)
        blk = [ind(l2) and any(0 <= j < len(ls) and ind(ls[j]) and abs(ls[j]["x0"] - l2["x0"]) < 20 for j in (i - 1, i + 1))
               for i, l2 in enumerate(ls)]
        for li in range(start, len(ls)):
            ln = ls[li]
            if li <= skip_to:
                continue
            hd = None if notes_mode else manual_heading(ls, li, ln['page'], used)
            if hd:
                spec, n = hd
                used.add(id(spec))
                flush()
                htxt = spec[3]
                blocks.append(dict(kind='h%d' % spec[2], lines=[(htxt, ln)], page=ln['page']))
                log.append('heading p%d (h%d): %s' % (ln['page'], spec[2], htxt))
                skip_to = li + n - 1
                continue
            text = ' '.join(word_text(ln, w, '\u2063M%s@%d@%d@%d@%d@%d\u2063' % (ln['sups'][wi][4], ln['sups'][wi][5], ln['sups'][wi][1], ln['sups'][wi][0], ln['sups'][wi][2], ln['sups'][wi][3]) if wi in ln['sups'] else '', ln['sups'].get(wi)) for wi, w in enumerate(ln['words']))
            t = ln['text'].strip()
            small = ln['xh'] and ln['xh'] < body_xh * 0.9
            # this line and the next ones in note type: more characters to the inch than the body
            nxt = sorted(pitch(l2) for l2 in [ln] + ls[li + 1:li + 4] if pitch(l2))
            small_run = bool(nxt) and nxt[len(nxt) // 2] < body_pitch * 0.9
            if not notes_mode and small_run and re.match(r'^\s*[1Il|]\s*[.,]', t):
                flush()
                notes_mode = True
            if notes_mode:
                m = re.match(r'^[\s.,‘’\'"_-]*(' + NUMLIKE + r'{1,3})\s*[.,:;]\s*(.*)$', ln['text'])
                if not m:
                    # the number without its full stop: only the note expected next
                    m2 = re.match(r'^[\s.,‘’\'"_-]*(\d{1,3}) +(\S.*)$', ln['text'])
                    if m2 and int(m2.group(1)) + offset[0] == notes_count[0] + 1:
                        m = m2
                forced = next((f for f in MANUAL.get('note_starts', []) if f[0] == ln['page'] and ln['text'].startswith(f[1])), None)
                nx = sorted(l2['x0'] for l2 in ls if re.match(r'^\s*' + NUMLIKE + r'{1,3}\s*[.,:;]\s', l2['text']))
                hanging = ln['x0'] < (statistics.median(nx[:max(1, len(nx) // 2 + 1)]) if nx else margin) + 30
                want = notes_count[0] + 1
                fz = fuzzy_num(m.group(1)) if m else None
                close = fz is not None and len(str(fz)) == len(str(want)) and sum(a != b for a, b in zip(str(fz), str(want))) == 1 and want > 9
                if fz is not None:
                    fz += offset[0]  # notes numbered again from a lower number in print
                if forced:
                    label = re.match(r'^[\s.,‘’\'"_-]*(\S+)\s*', ln['text'])
                    rest = ln['text'][label.end():]
                    m = type('M', (), {'group': lambda self, i, t=rest, n=forced[2]: str(n) if i == 1 else t})()
                    if len(forced) > 3 and forced[3]:  # the print numbers this note (and those after it) lower
                        printed = fuzzy_num(re.sub(r'\W', '', label.group(1)))
                        offset[0] = forced[2] - printed
                    fz = forced[2]
                accept = forced or m and hanging and (fz in (want, want + 1, want + 2) or close or (fz is None and not re.match(r'^[A-Z]{2,}', m.group(1))))
                if m and hanging and not accept:
                    log.append('p%d: ignored note-like line %r (wanted %d): %s' % (ln['page'], m.group(1), want, ln['text'][:60]))
                if accept:
                    if fz in (want + 1, want + 2):
                        for missing in range(want, fz):
                            log.append('p%d: NOTE %d NOT FOUND (next read is %d)' % (ln['page'], missing, fz))
                            flush()
                            blocks.append(dict(kind='note', lines=[('[[MISSING NOTE %d]]' % missing, ln)], page=ln['page'], num=str(missing)))
                        notes_count[0] = fz
                    else:
                        notes_count[0] += 1
                    flush()
                    cur = dict(kind='note', lines=[(m.group(2), ln)], page=ln['page'], num=m.group(1), printed=notes_count[0] - offset[0])
                elif cur is None:
                    cur = dict(kind='note', lines=[(ln['text'], ln)], page=ln['page'], bad=True)
                else:
                    cur['lines'].append((ln['text'], ln))
                continue
            indent = ln['x0'] - margin
            if blk[li]:
                # an indented block in body type: a prose quotation (one paragraph) or verse (short lines)
                if cur is None or cur['kind'] != 'q' or not cur.get('blk'):
                    flush()
                    cur = dict(kind='q', lines=[], page=ln['page'], qmargin=ln['x0'], blk=True)
                elif cur['lines'] and cur['lines'][-1][1]['x1'] < right - 120:
                    cur['lines'].append(('\n\n', ln))
                cur['lines'].append((text, ln))
                continue
            centred = indent > 90 and right - ln['x1'] > 90 and abs(indent - (right - ln['x1'])) < 160
            if centred and not small and len(t) < 90 and not new_par_like(ln, margin):
                # a centred line that is not a heading: verse; keep its line breaks
                if cur is None or cur['kind'] != 'q':
                    flush()
                    cur = dict(kind='q', lines=[], page=ln['page'], qmargin=ln['x0'])
                elif cur['lines']:
                    cur['lines'].append(('\n\n', ln))
                cur['lines'].append((text, ln))
                continue
            if small and len(t) > 0:
                # quotation set in smaller type
                if cur is None or cur['kind'] != 'q':
                    flush()
                    cur = dict(kind='q', lines=[], page=ln['page'], qmargin=ln['x0'])
                elif indent > 30 + (cur['qmargin'] - margin) and cur['lines']:
                    cur['lines'].append(('\n\n', ln))
                cur['lines'].append((text, ln))
                continue
            new_par = 25 < indent < 200
            if cur is None or cur['kind'] != 'p' or new_par:
                flush()
                cur = dict(kind='p', lines=[], page=ln['page'])
            cur['lines'].append((text, ln))
    flush()
    return blocks


def join_lines(lines, hyph):
    out = ''
    for text, _ln in lines:
        if text == '\n\n':
            out = out.rstrip() + '\n\n'
            continue
        text = text.strip()
        if not text:
            continue
        if not out or out.endswith('\n\n'):
            out += text
            continue
        if out.endswith('-') and not out.endswith('--') and re.search(r'[A-Za-z]-$', out):
            m1 = re.search(r'([A-Za-z⁣M]+)-$', out)
            m2 = re.match(r'([A-Za-z]+)', text)
            if m1 and m2 and hyph(m1.group(1), m2.group(1)):
                out = out + text  # keep the hyphen
            else:
                out = out[:-1] + text
        else:
            out += ' ' + text
    return out


def main():
    ocrdir, bookjson, outdir = sys.argv[1:4]
    only = int(sys.argv[sys.argv.index('--only') + 1]) if '--only' in sys.argv else None
    manifest = json.load(open(bookjson))
    # how often the book prints each hyphenated pair joined or hyphenated, for line-end hyphens
    hyphen_words = json.load(open(__file__.rsplit('/', 1)[0] + '/hyphen_counts.json'))

    import spell

    def hyph(a, b):
        """Keep the hyphen at a line break? Book usage first, then the dictionary."""
        k = (a + '-' + b).lower()
        j = (a + b).lower()
        if hyphen_words.get(k, 0) or hyphen_words.get(j, 0):
            return hyphen_words.get(k, 0) > hyphen_words.get(j, 0)
        if spell.ok(a + b) or spell.ok(j):
            return False
        return spell.ok(a) and spell.ok(b) and len(a) > 1 and len(b) > 1

    report = {}
    gaps = []
    for num, ch, first, last in chapter_ranges(manifest):
        if only and num != only:
            continue
        log = []
        blocks = build_chapter(ocrdir, num, ch, first, last, log)
        for x in log:
            print('  ', x)
        body = [b for b in blocks if b['kind'] != 'note']
        notes = [b for b in blocks if b['kind'] == 'note']
        md = []
        nmark = 0
        texts = {}
        allmarks = []
        for bi, b in enumerate(body):
            if b['kind'] not in HKINDS:
                texts[bi] = join_lines(b['lines'], hyph)
                allmarks += re.findall('\u2063M([^@\u2063]*)@(\\d+)@(\\d+)@(\\d+)@(\\d+)@(\\d+)\u2063', texts[bi])
        assign = align([m[0] for m in allmarks], len(notes), [b.get('printed') or i + 1 for i, b in enumerate(notes)])
        for k, (r, pg, *_b) in enumerate(allmarks):
            if assign[k] is None:
                print('   DROPPED marker read %r on p%s' % (r, pg))
        with open(outdir + '/_marks-%02d.txt' % num, 'w') as fh:
            for k, a in enumerate(assign):
                fh.write('\t'.join(map(str, (a,) + tuple(allmarks[k]))) + '\n')
        pg_of = {a: allmarks[k][1] for k, a in enumerate(assign) if a}
        pos_of = {a: (int(allmarks[k][1]), int(allmarks[k][2])) for k, a in enumerate(assign) if a}
        got = {a for a in assign if a}
        for n in range(1, len(notes) + 1):
            if n not in got:
                gaps.append([num, n, pos_of.get(n - 1), pos_of.get(n + 1), first, last])
                print('   NO MARKER for note %d (between p%s and p%s): %s' % (n, pg_of.get(n - 1), pg_of.get(n + 1), join_lines(notes[n - 1]['lines'], hyph)[:50]))
        it = iter(assign)
        for bi, b in enumerate(body):
            if b['kind'] in HKINDS:
                lv = int(b['kind'][1])
                md.append(('#' * lv + ' ' + b['lines'][0][0]) if lv else '**' + b['lines'][0][0] + '**')
                continue
            text = texts[bi]

            def sub(_m):
                nonlocal nmark
                a = next(it)
                if a is None:
                    return ''
                nmark += 1
                return '[^%d]' % a
            text = re.sub('\u2063M[^\u2063]*\u2063', sub, text)
            if b['kind'] == 'q':
                md.append('\n>\n'.join('> ' + para.strip() for para in text.split('\n\n')))
            else:
                md.append(text)
        seq = [b.get('num') for b in notes]
        print('  printed note numbers:', ' '.join(str(x) for x in seq))
        for i, b in enumerate(notes):
            text = re.sub('\u2063M[^\u2063]*\u2063', '', join_lines(b['lines'], hyph))
            md.append('[^%d]: %s' % (i + 1, text))
        fname = '%s/%02d-%s.md' % (outdir, num, ch['slug'])
        open(fname, 'w').write('\n\n'.join(md).rstrip() + '\n')
        report[ch['slug']] = dict(pages='%d-%d' % (first, last), markers=nmark, notes=len(notes),
                                  bad_notes=sum(1 for b in notes if b.get('bad')))
        print(num, ch['slug'], report[ch['slug']])
    json.dump(report, open(outdir + '/_report.json', 'w'), indent=1)
    json.dump(gaps, open(outdir + '/_gaps.json', 'w'))


if __name__ == '__main__':
    main()
