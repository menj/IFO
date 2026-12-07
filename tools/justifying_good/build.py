"""On Justifying the Good (typescript, 1952): page images and OCR -> chapter Markdown for the IFO importer.

Usage: JG_WORK=<work dir> python3 build.py BOOKJSON OUTDIR [--only SLUG]
The work dir holds the PDF's page images (pimg/NNN.png), Tesseract hOCR (ocr/NNN.hocr) and the PDF's own
text layer (abbyy.json); see README.md. Footnotes are numbered from 1 on each typed page; here each gets a
label of its own ([^p33-2]: PDF page 33, second note), and the importer numbers them through the chapter.
"""
import json
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from page import Page, raised_blobs, parse_notes, word_ok, DIGITLIKE, SUPCH  # noqa: E402

HERE = os.path.dirname(os.path.abspath(__file__))
SECTIONS = json.load(open(os.path.join(HERE, 'sections.json')))
MANUAL = json.load(open(os.path.join(HERE, 'manual.json')))
HYPHENS = '-~—'


def norm(s):
    return re.sub(r'[^a-z0-9]', '', s.lower())


def tiny(l):
    """A line that is only a raised note number or scanner dust."""
    t = l['text'].replace(' ', '')
    return len(t) <= 4 and not re.search(r'[A-Za-z]{2,}', t)


def page_parts(p, log, skip=0, carry_in=0):
    """One page: (body lines, markers {(line, word): note index}, notes [[number or None, text]])."""
    pg = Page(p)
    man = MANUAL.get(str(p), {})
    body = [l for l in pg.body if not tiny(l)]
    # a page number at the foot (the first page of a chapter)
    if body and pg.rule is None and len(body[-1]['text'].strip()) <= 6 and re.search(r'\d', body[-1]['text']):
        body.pop()
    body = body[skip:]  # the chapter's own title, on its first page
    drop = man.get('drop_lines', [])
    body = [l for l in body if not any(d in l['text'] for d in drop)]
    notes_raw = [] if man.get('no_notes') else parse_notes(pg)  # no_notes: the page's notes are struck through
    if 'note_starts' in man:  # the notes' first lines, given by hand: [start of line, ...]
        allnotes = [l for _, ls in notes_raw for l in ls]
        notes_raw = []
        for l in allnotes:
            if any(s in l['text'] for s in man['note_starts']):
                notes_raw.append(['1', [l]])
            elif notes_raw:
                notes_raw[-1][1].append(l)
            else:
                notes_raw.append([None, [l]])
    notes = []
    for num, ls in notes_raw:
        notes.append([num, note_text(ls, strip_number=num is not None)])
    starts = [i for i, n in enumerate(notes) if n[0] is not None]
    # the raised numbers in the text
    if 'markers' in man:  # given by hand: [start of line, word the number follows (its start)], in order
        marks = []
        for lsub, wsub in man['markers']:
            li = next((i for i, l in enumerate(body) if l['text'].startswith(lsub) or lsub in l['text']), None)
            if li is None:
                log.append('p%d: marker line not found: %s' % (p, lsub))
                continue
            wi = next((i for i, w in enumerate(body[li]['words']) if w['text'].startswith(wsub)), None)
            if wi is None:
                log.append('p%d: marker word not found: %s / %s' % (p, lsub, wsub))
                continue
            marks.append((li, wi, None))
    else:
        marks = []
        for li0, x0, x1, y0, y1 in raised_blobs(pg):
            l = pg.body[li0]
            if l not in body:
                continue
            li = body.index(l)
            ws = l['words']
            wi = max([i for i, w in enumerate(ws) if w['bbox'][0] < x0 - 5] or [-1])
            if wi < 0:
                continue  # before the first word of a line: a raised letter of a heading, not a note number
            if re.search(r'\([xX]\)', l['text']):
                continue  # a formula, its letters underlined: "(x) Vx . Nx . Px .⊃ Ox"
            marks.append((li, wi, x0))
    # corrections checked on the page image: numbers the detector missed, and marks it took for numbers
    for wsub in man.get('drop', []):
        k = next((k for k, (li, wi, x0) in enumerate(marks) if body[li]['words'][wi]['text'].startswith(wsub)), None)
        if k is None:
            log.append('p%d: drop not found: %s' % (p, wsub))
        else:
            del marks[k]
    for lsub, wsub in man.get('add', []):
        li = next((i for i, l in enumerate(body) if lsub in l['text']), None)
        wi = None if li is None else next((i for i, w in enumerate(body[li]['words']) if w['text'].startswith(wsub)), None)
        if wi is None:
            log.append('p%d: marker place not found: %s / %s' % (p, lsub, wsub))
            continue
        marks.append((li, wi, None))
    marks.sort(key=lambda m: (m[0], m[1]))
    if not starts and 'add' not in man:
        marks = []  # no notes on the page: what was found is not a note number
    own = starts[carry_in:]  # the first notes may belong to numbers on the page before
    if len(marks) != len(own) and not man.get('carry'):
        log.append('p%d: %d markers, %d notes' % (p, len(marks), len(starts)))
    pg.marks = [(body[li]['words'][wi]['text'], body[li]['text'][:40]) for li, wi, x0 in marks]
    mk = {}  # id(line) -> {word index: (note index, x of the raised number or None)}
    # which note each number refers to: in order, unless the typist renumbered the notes by hand (p. 99)
    order = man.get('order', list(range(len(own))))
    for k, (li, wi, x0) in enumerate(marks[:len(own)]):
        mk.setdefault(id(body[li]), {})[wi] = (own[order[k]], x0)
    # numbers whose notes were typed on the next page (carry: checked on the images)
    if man.get('carry'):
        for k, (li, wi, x0) in enumerate(marks[len(own):]):
            mk.setdefault(id(body[li]), {})[wi] = (('carry', k), x0)
    pg.order = starts[:carry_in] + [own[order[k]] for k in range(min(len(marks), len(own)))]
    pg.order += [i for i in starts if i not in pg.order]
    return pg, body, mk, notes


def strip_raised(l, w, x0):
    """The word without the characters Tesseract made of the raised number at x0 (or, x0 not known, of
    the raised characters at its end)."""
    if x0 is None:
        base, xh = l['base'](w['bbox'][0]), l['xh'] or 27
        cs = w['chars']
        k = len(cs)
        while k > 0 and cs[k - 1]['bbox'][3] < base - 0.3 * xh and not cs[k - 1]['ch'] in '"\'’”':
            k -= 1
        if k == len(cs):
            # nothing found raised: a number read on the line ("good.2", "end.k.") is dropped all the same
            t = re.sub(r'(?<=[A-Za-z.,;:!?"”’\')])[0-9+*]{1,2}$', '', w['fixed'])
            return re.sub(r'(?<=[a-z][.,;:!?"”’\')])[^\sA-Za-z.,;:!?"”’\')]?[0-9A-Za-z+*~<>!@]?\.?$', '', t)
        x0 = cs[k]['bbox'][0] + 3
    keep = ''.join(c['ch'] for c in w['chars'] if c['bbox'][0] < x0 - 3)
    if w['fixed'] != w['text']:  # corrected from the PDF's text layer: keep that reading's letters
        t = w['fixed']
        drop = len(w['text']) - len(keep)
        return t[:len(t) - drop] if drop > 0 else t
    return keep


NUMJUNK = re.compile(r'^[.,;:]?[0-9+*~^°<>@]{1,2}[.,;:]?$')


def line_tokens(l, marks, label):
    """[(text, underlined)] for a line, the note references put in."""
    out = []
    ws = l['words']
    for wi, w in enumerate(ws):
        m = marks.get(wi)
        t = w['fixed'] if m is None else strip_raised(l, w, m[1])
        if m is None and wi > 0 and marks.get(wi - 1) is not None and NUMJUNK.match(w['text']):
            # the raised number read as a word of its own after the word given the reference
            t = re.sub(r'[^.,;:!?]', '', w['text'])
            if out and t:
                out[-1][0] = re.sub(r'(\[\^[^\]]+\])$', t + r'\1', out[-1][0])
            continue
        if m is not None and not re.search(r'[A-Za-z]', t):
            t = re.sub(r'[^.,;:!?"”’\')]', '', t)  # the word is the number itself: keep only its punctuation
        if m is not None:
            t = t.rstrip() + '[^%s]' % label(m[0])
            if t.startswith('[^') and out:  # the number read as a word of its own
                out[-1][0] += t
                continue
        out.append([t, w['under']])
    return out


def note_text(ls, strip_number):
    toks = []
    for i, l in enumerate(ls):
        ws = l['words']
        for wi, w in enumerate(ws):
            t = w['fixed']
            if i == 0 and wi == 0 and strip_number:
                base = l['base'](l['x0'])
                xh = l['xh'] or 27
                cs = w['chars']
                k = 0
                while k < len(cs) and (cs[k]['bbox'][3] < base - 0.3 * xh or (DIGITLIKE.match(w['text']) and True)):
                    k += 1
                if DIGITLIKE.match(w['text']):
                    continue
                t = ''.join(c['ch'] for c in cs[k:])
                if not t:
                    continue
            toks.append([t, w['under']])
        toks.append(['\n', False])
    return toks


def italics(toks):
    """Join tokens into text, underlined runs as *italic*."""
    out = []
    i = 0
    while i < len(toks):
        t, u = toks[i]
        if t == '\n':
            out.append('\n')
            i += 1
            continue
        if not u:
            out.append(t)
            i += 1
            continue
        j = i
        run = []
        while j < len(toks) and toks[j][1] and toks[j][0] != '\n':
            run.append(toks[j][0])
            j += 1
        s = ' '.join(run)
        m = re.match(r'^([(\'"‘“]*)(.*?)([,;:)\'"’”?!]*(?:\[\^[^\]]+\])?[,;:)\'"’”?!]*)$', s)
        lead, core_, trail = m.groups() if m else ('', s, '')
        out.append(lead + ('*%s*' % core_ if core_ else '') + trail)
        i = j
    text = ''
    for o in out:
        if o == '\n':
            text += '\n'
        elif text and not text.endswith('\n'):
            text += ' ' + o
        else:
            text += o
    return text


def join_lines(lines):
    """Lines of a paragraph -> one string, words broken at the line end joined again."""
    s = ''
    for ln in lines:
        ln = ln.strip()
        if not ln:
            continue
        if not s:
            s = ln
            continue
        # the hyphen at the line end, perhaps misread ("=", "-.", "-|", "-—") or with a speck after it
        m = re.search(r'(\S*?)([%s=]+)[.|,*;:+\'`]*$' % HYPHENS, s)
        nxt = re.match(r'^[.|,;:]?\s*([A-Za-z]+)', ln)
        tailw = nxt.group(1) if nxt else ''
        dashy = m and (len(m.group(2)) > 1 or '—' in m.group(2))
        if m and dashy and m.group(1) and m.group(1)[-1].isalpha() and tailw:
            # a dash, or a hyphen read as one: a hyphen only when the halves make a word and the tail is none
            hw = re.sub(r'^.*?([A-Za-z]+)$', r'\1', m.group(1))
            if word_ok(hw + tailw) and not word_ok(tailw):
                s = s[:m.start(2)] + ln[nxt.start(1):]
            else:
                s += ' ' + ln
            continue
        if m and m.group(1) and m.group(1)[-1].isalpha():
            head = m.group(1)
            if nxt:
                ln = ln[nxt.start(1):]
            hw = re.sub(r'^.*?([A-Za-z]+)$', r'\1', head)
            if tailw and (word_ok(hw + tailw) and not (word_ok(hw) and word_ok(tailw) and hw[0].isupper())
                          or not word_ok(hw + tailw) and not (word_ok(hw) and word_ok(tailw))):
                s = s[:m.start(2)] + ln
            else:
                s = s[:m.start(2)] + '-' + ln
        else:
            # a hyphen at the line end lost in the reading ("im" / "portance"): join when the tail is no word
            hm = re.search(r'([A-Za-z]+)$', s)
            if hm and tailw and ln.startswith(tailw) and not word_ok(tailw) and word_ok(hm.group(1) + tailw) \
                    and (not word_ok(hm.group(1)) or len(tailw) <= 4):
                s += ln
            else:
                s += ' ' + ln
    return s


def tidy(s):
    s = re.sub(r'\s+', ' ', s).strip()
    s = re.sub(r'\s*(?:-{2,3}|—-|-—|—{1,2}|--—|-~|~-|=-|-=)\s*', '—', s)
    s = re.sub(r'(\w)~(\w)', r'\1-\2', s)
    s = curly(s)
    return s


def curly(s):
    out = []
    for i, c in enumerate(s):
        prev = s[i - 1] if i else ' '
        if c == '"':
            out.append('“' if prev in ' (—[\n‘' else '”')
        elif c == "'":
            out.append('‘' if prev in ' (—[\n“' else '’')
        else:
            out.append(c)
    return ''.join(out)


def heading_at(slug, p, body, li, used):
    for h in SECTIONS[slug].get('headings', []):
        hp, start, level, text = h
        if hp != p or id(h) in used or start.startswith('@'):
            continue
        if norm(start) in norm(body[li]['text']) and len(body[li]['text']) < 90:
            disp = text or body[li]['text'].strip()
            n = 1
            got = norm(body[li]['text'])
            while li + n < len(body) and len(got) < len(norm(disp)) - 3 and norm(disp).startswith(got):
                got += norm(body[li + n]['text'])
                n += 1
            return h, disp, level, n
    return None


def build(slug, log):
    sec = SECTIONS[slug]
    first, last = sec['pages']
    blocks = []  # [kind, [lines]] kind: p, q, h2, h3
    notes_out = []  # [label, tokens]
    used = set()
    carry, fills = [], {}
    for p in range(first, last + 1):
        pg, body, mk, notes = page_parts(p, log, sec.get('skip', 0) if p == first else 0, len(carry))
        labels = {}
        starts = [i for i, n in enumerate(notes) if n[0] is not None]
        for k, i in enumerate(starts):
            labels[i] = 'p%d-%d' % (p, k + 1)
        for k, ph in enumerate(carry):
            if k < len(starts):
                fills[ph] = labels[starts[k]]
            else:
                log.append('p%d: no note for a number on the page before' % p)
        carry = []

        def label(i, p=p, labels=labels):
            if isinstance(i, tuple):
                ph = 'CARRY-%d-%d' % (p, i[1])
                carry.append(ph)
                return ph
            return labels[i]
        # continuation of the last note of the page before
        for num, toks in notes:
            if num is None:
                if notes_out:
                    notes_out[-1][1] += toks
                else:
                    log.append('p%d: continued note with nothing before it' % p)
        for i in pg.order:  # the notes in the order the text refers to them
            notes_out.append([labels[i], notes[i][1]])
        left = pg.left
        prev = None
        li = 0
        inserts = [h for h in sec.get('headings', []) if h[0] == p and h[1].startswith('@')]
        while li < len(body):
            l = body[li]
            for h in inserts:
                if id(h) not in used and l['text'].startswith(h[1][1:]):
                    used.add(id(h))
                    blocks.append(['h%d' % h[2], [h[3]]])
                    prev = None
            hd = heading_at(slug, p, body, li, used)
            if hd:
                h, disp, level, n = hd
                used.add(id(h))
                blocks.append(['h%d' % level, [disp]])
                li += n
                prev = None
                continue
            toks = line_tokens(l, mk.get(id(l), {}), label)
            text = italics(toks)
            ind = l['x0'] - left
            nxt = body[li + 1] if li + 1 < len(body) else None
            single_next = nxt is not None and nxt['y0'] - l['y0'] < 75
            single_prev = prev is not None and l['y0'] - prev['y0'] < 75 and prev['page'] == p if prev is not None else False
            quote = ind > 60 and (single_next or single_prev) or (single_prev and blocks and blocks[-1][0] == 'q')
            if quote:
                qind = min(x['x0'] for x in body[max(0, li - 1):li + 2] if abs(x['y0'] - l['y0']) < 75 * 2) - left
                newpar = not (blocks and blocks[-1][0] == 'q' and (single_prev or prev is None and li == 0)) or ind > qind + 50 and single_prev
                if newpar:
                    blocks.append(['q', [text]])
                else:
                    blocks[-1][1].append(text)
            else:
                cont = blocks and blocks[-1][0] == 'p' and ind < 60
                if li == 0 and blocks and blocks[-1][0] == 'q' and ind > 60 and not single_next:
                    cont = False
                if cont:
                    blocks[-1][1].append(text)
                else:
                    blocks.append(['p', [text]])
            l['page'] = p
            prev = l
            li += 1
    for h in sec.get('headings', []):
        if id(h) not in used:
            log.append('%s: heading not found: %s' % (slug, h[1]))
    out = []
    for kind, ls in blocks:
        if kind.startswith('h'):
            out.append('#' * int(kind[1]) + ' ' + ls[0])
        elif kind == 'q':
            out.append('> ' + tidy(join_lines(ls)))
        else:
            out.append(tidy(join_lines(ls)))
    text = '\n\n'.join(out)
    for ph, lab in fills.items():
        text = text.replace('[^%s]' % ph, '[^%s]' % lab)
    if notes_out:
        text += '\n\n' + '\n'.join('[^%s]: %s' % (label, tidy(join_lines(italics(toks).split('\n'))))
                                   for label, toks in notes_out)
    return text + '\n'


def main():
    bookjson, outdir = sys.argv[1], sys.argv[2]
    only = sys.argv[sys.argv.index('--only') + 1] if '--only' in sys.argv else None
    book = json.load(open(bookjson))
    chs = [c for c in book['chapters'] if 'slug' in c]
    log = []
    for n, c in enumerate(chs, 1):
        if c['slug'] not in SECTIONS or (only and c['slug'] != only):
            continue
        md = build(c['slug'], log)
        with open(os.path.join(outdir, '%02d-%s.md' % (n, c['slug'])), 'w') as f:
            f.write(md)
    print('\n'.join(log))


if __name__ == '__main__':
    main()
