"""Settled draft + fixes.py -> the seven chapters of Part Four.

    python3 build.py SETTLED.md [--write]

Without --write it only reports what is still open."""
import json, os, re, sys
from fixes import F, FINAL, H, LATE, PRINTED

SLUG = 'the-great-asian-religions'
HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, '../../content/books', SLUG)
CH = [('introduction', 'Introduction', 'Introduction', 329, 340),
      ('knowledge', 'Knowledge', 'Chapter 26', 341, 344),
      ('religion-and-religions', 'Religion and Religions', 'Chapter 27', 345, 353),
      ('the-moment-of-islam-in-the-history-of-revelation', 'The Moment of Islām in the History of Revelation', 'Chapter 28', 354, 360),
      ('god', 'God', 'Chapter 29', 361, 367),
      ('man', 'Man', 'Chapter 30', 368, 380),
      ('society', 'Society', 'Chapter 31', 381, 399)]
SMALL = 'and of the to in for or as an a on'.split()
INDENT = 2
NOTE = ('The Great Asian Religions: An Anthology, compiled by Wing-tsit Chan, Isma‘il Rāgī al Fārūqī, Joseph M. Kitagawa and P. T. Raju '
        '(New York: Macmillan, 1969). Only Part Four, "Islam", pp. 307-377, by al Faruqi, is given; Parts One to Three are by the other '
        'compilers and are left out. pdf_page is the page of the PDF where each chapter starts (printed page = PDF page - 22).')
bad = []


def title(h):
    """The contents pages of the book print these headings in upper and lower case."""
    def w(m):
        s = m[0]
        if s in ('A.H.', 'A.', 'B.', 'AL') or not s.isupper() or len(s) < 2:
            return 'al' if s == 'AL' else s
        l = s.lower()
        if l in SMALL and not re.search(r'[:.;] ?\*?$', h[:m.start()]):
            return l
        i = next(i for i, c in enumerate(l) if c.isalpha())
        return l[:i] + l[i].upper() + l[i + 1:]
    h = re.sub(r"[^\s*(\-,;:]+(?:\.H\.)?", w, h)
    return h.replace('ibn', 'ibn').replace('-minded', '-Minded').replace('-worldliness', '-Worldliness').replace('Ibn al', 'ibn al')


def heading(p, t, h):
    lvl, text = h.split(' ', 1)
    words = re.findall(r"[^\W_]+(?:[’‘][^\W_]+)*", re.sub(r'[*]', '', text))
    junk = r"(?:[^\w]*(?:\b[^\W_]{1,3}\b[^\w]*){0,2}?)"
    pat = r"(?:^|\n)[§¶\s]*(?:\bM\b, )?" + junk.join(''.join(re.escape(c) for c in w) for w in words) + r'[^\w¶§(]*(?:\b[iaBp]{1,2}\b\s*)?'
    m = re.search(pat, t)
    if not m:
        m = re.search(pat.replace('–', '.'), t, re.I)
    if not m:
        bad.append((p, 'heading', h))
        return t
    return t[:m.start()] + '\n\n' + '#' * (len(lvl) + 1) + ' ' + title(text) + '\n¶' + t[m.end():].lstrip('¶§ \n')


def same(t):
    return re.sub(r'⟦([^¦⟧]*)¦([^⟧]*)⟧', lambda m: m[1] if m[1] == m[2] else m[0], t)


def page(p, t):
    t = same(t)
    f = F.get(p, [])
    if isinstance(f, str):
        t = f
    else:
        for e in f:
            e = (same(e[0]),) + tuple(e[1:])
            if e[0] == e[1] or same(e[0]) == e[1]:
                continue
            n = t.count(e[0])
            if n != 1 and len(e) < 3 or not n:
                bad.append((p, n, e[0]))
            t = t.replace(e[0], e[1])
    for a, b in LATE:
        t = t.replace(a, b)
    t = re.sub(r'⟦(examination,|spokesmen\.)(?:\[\^\d\])?[^⟧]*⟧', lambda m: m[1] + ('[^2]' if m[1][0] == 'e' else '[^3]'), t)
    t = re.sub(r'⟦([^¦⟧]+)¦[^⟧]*⟧', lambda m: m[1] if m[1] in ('“wholly-other,”', '“scriptured,”') else m[0], t)
    for a, b in PRINTED.get(p, []):
        if t.count(a) != 1:
            bad.append((p, t.count(a), a))
        t = t.replace(a, b)
    t = t.replace('ď’', 'd’').replace('fi al', 'fī al').replace('fi Uṣūl', 'fī Uṣūl').replace('fi ‘U', 'fī ‘U').replace('fi ‘I', 'fī ‘I').replace('fi Mud', 'fī Mud').replace('fi Shu', 'fī Shu')
    t = t.replace('- ing ', 'ing ')
    for h in H.get(p, []):
        t = heading(p, t, h)
    return t


def log():
    """List every repair in tools/sources/fixes.json, under the chapter it falls in."""
    path = os.path.join(HERE, '../sources/fixes.json')
    fx = json.load(open(path))
    for k in [k for k in fx if k.startswith(SLUG + '/')]:
        del fx[k]
    flat = lambda s: re.sub(r'\s+', ' ', re.sub('[§¶]', '', s)).strip()
    for n, (slug, _, _, a, b) in enumerate(CH, 1):
        ocr, printed = [], []
        for p in range(a, b + 1):
            f = F.get(p, [])
            if isinstance(f, str):
                ocr.append([f'[PDF page {p}: the reading of the whole page]', '[transcribed anew from the page image]'])
            else:
                ocr += [[flat(e[0]), flat(e[1])] for e in f if flat(same(e[0])) != flat(e[1])]
            printed += [[flat(x), flat(y)] for x, y in PRINTED.get(p, [])]
        text = json.load(open(f'{OUT}/{n:02d}-{slug}.json'))['content']
        ocr += [[flat(x), flat(y)] for x, y in FINAL if x != 'Muhammad' and y in text and len(y) > 4]
        fx[f'{SLUG}/{n:02d}-{slug}.json'] = ocr
        if printed:
            fx[f'{SLUG}/{n:02d}-{slug}.json (printed misspellings)'] = printed
    with open(path, 'w') as fh:
        json.dump(fx, fh, ensure_ascii=False, indent=INDENT)
        fh.write('\n')


def main():
    s = open(sys.argv[1]).read()
    P = {int(m[1]): m[2].strip() for m in re.finditer(r'<<(\d+)>>\n(.*?)(?=\n\n<<|\Z)', s, re.S)}
    rec = []
    for n, (slug, ttl, label, a, b) in enumerate(CH):
        t = ''
        for p in range(a, b + 1):
            x = page(p, P[p])
            t += ('\n' if t else '') + x
        # a line that opens with neither indent nor heading carries on the paragraph before
        t = re.sub(r'§¶|¶§', '¶', t)
        out, brk = [], True
        for ln in t.split('\n'):
            if not ln.strip():
                continue
            if ln.startswith('#'):
                out.append(ln.strip())
            elif ln.startswith('|'):
                out[-1] += '  \n' + ln[1:]
            elif ln[0] == '¶' or not out:
                out.append(ln.lstrip('¶§').strip())
            elif ln[0] == '§' and re.search(r'[.!?)”:]\*?$', out[-1]) and re.match(r'[A-Z“]', ln[1:]) and 'praise belongs' in ln + out[-1] or 'The Messenger of God believes' in ln:
                out.append(ln.lstrip('§').strip())
            else:
                ln = ln.lstrip('§').strip()
                m = re.search(r'([^\W\d_]+)-$', out[-1])
                if m:
                    w = re.match(r'[^\W\d_]+', ln)[0]
                    keep = m[1].lower() in ('self', 'non') or m[1] == 'All'
                    out[-1] = (out[-1] if keep else out[-1][:-1]) + ln
                    joins.append(m[1] + '|' + w)
                else:
                    out[-1] += ' ' + ln
        t = '\n\n'.join(out)
        t = t.replace('  \n', '\x00')
        t = re.sub(r'  +', ' ', t).replace('\x00', '  \n')
        t = re.sub(r'(?<=\w)— (?=[\w*(])', '—', t)
        t = re.sub(r'(?<=[\w”,;]) —(?=\w)', '—', t)
        # italic marks: brackets and stops outside, runs joined
        t = re.sub(r'\*\(([^*()]+)\)(\.?)\*', r'(*\1*)\2', t)
        t = re.sub(r'\*\(([^*()]+)([,.])\*', r'(*\1*\2', t)
        t = re.sub(r'(?<!\*)\*([^*\n]+?)([,:;]+)\*(?!\*)', r'*\1*\2', t)
        t = re.sub(r'\*([^*\n]+?)\)\*', r'*\1*)', t)
        t = re.sub(r"\*([^*\n]+?)’s\*", r'*\1*’s', t)
        for x, y in FINAL:
            if x in t:
                used.add(x)
            t = t.replace(x, y)
        t = re.sub(r'(?<=\w)\*(?=\*[A-Z])', '*', t)
        t = re.sub(r'(?<=[^\s.“‘]) (?=[?!;])', '', t)
        t = re.sub(r'(?<=\w) (?=”)', '', t)
        t = re.sub(r'\*\(([^*()]+)\*\)', r'(*\1*)', t)
        t = re.sub(r'\*(\(?)([\d:–]+)(\)?)\*', r'\1\2\3', t)
        t = re.sub(r'— (?=\w)', '—', t)
        t = re.sub(r'(?<=\w)(?=\. \. \.[;,])', ' ', t)
        t = re.sub(r'(?<=[\w)]) ?(\. \. \.) ?(?=\w)', r' \1 ', t)
        t = re.sub(r'(?<=[.)]) ?(\. \. \.) ?(?=[\w(])', r' \1 ', t)
        if n == 0:
            t = t.replace('misunderstood.!', 'misunderstood.[^1]').replace('examination,?', 'examination,[^2]').replace('examination,”', 'examination,[^2]')
        # paragraphs that the page break split
        rec.append((slug, ttl, label, a, t.strip() + '\n'))
    for r in rec:
        for m in re.finditer(r'.{0,25}(?:[⟦⟧¦⁇§¶|<>@&$©®°™`„]|\w[ ]’ |“‘|‘“|““|””|[!?]\d|\bi i\b| , |(?<!\.) \. [a-z]).{0,25}', r[4]):
            bad.append((r[0], 'open', m[0]))
        if r[4].count('*') % 2:
            bad.append((r[0], 'asterisks'))
        for q in r[4].split('\n\n'):
            if q.count('*') % 2:
                bad.append((r[0], 'odd *', q[:90]))
    bad.extend(('unused', x) for x, _ in FINAL if x not in used)
    for b in bad:
        print(b)
    print('joins', joins)
    if '--write' in sys.argv:
        os.makedirs(OUT, exist_ok=True)
        for i, r in enumerate(rec):
            with open(f'{OUT}/{i + 1:02d}-{r[0]}.json', 'w') as fh:
                json.dump({'format': 'markdown', 'content': r[4]}, fh, ensure_ascii=False, indent=2)
                fh.write('\n')
        book = {'book': SLUG, 'title': 'The Great Asian Religions: An Anthology', '_note': NOTE,
                'chapters': [{'slug': r[0], 'title': r[1], 'label': '' if r[1] == r[2] else r[2], 'pdf_page': r[3]} for r in rec]}
        with open(f'{OUT}/book.json', 'w') as fh:
            json.dump(book, fh, ensure_ascii=False, indent=1)
            fh.write('\n')
        log()
        print('written', len(rec), sum(len(r[4].split()) for r in rec), 'words')


joins, used = [], set()
if __name__ == '__main__':
    main()
