"""Join the merged words of The Hijrah into paragraphs, unrepaired.

    python3 join.py MERGE.json OUT.md

Each paragraph starts with its page, as <12>. An indented line starts a
paragraph; a line ending in a hyphen is joined to the next, without the
hyphen when hunspell knows the joined word. Page numbers and stray marks
in the top margin are dropped."""
import json, re, subprocess, sys, unicodedata, collections

def fold(w):
    w = w.replace('ʻ', '‘').replace('ʼ', '’').replace('`', '‘')
    return ''.join(c for c in unicodedata.normalize('NFD', w) if not unicodedata.combining(c))

def letters(w):
    return re.sub(r'[^a-z]', '', fold(w).lower())

def known(words):
    words = sorted(set(words))
    bad = set(subprocess.run(['hunspell', '-d', 'en_US,en_GB', '-l'], input='\n'.join(words),
                             capture_output=True, text=True).stdout.split())
    return {w: w not in bad for w in words}

def main():
    d = json.load(open(sys.argv[1]))
    lines = []  # (page, indent, height, text)
    for p in sorted(d, key=int):
        L = d[p]
        if not L:
            continue
        margin = sorted(l[0] for l in L)[len(L) // 4]
        for i, (x, y, h, ws) in enumerate(L):
            t = ' '.join(w[0] for w in ws)
            ind = x - margin
            if i == 0 and ind > 400 and len(t) < 8:
                continue  # page number
            lines.append((int(p), ind, h, t))
    paras, cur = [], None
    for p, ind, h, t in lines:
        if cur is None or ind > 60:
            cur = [p, t]
            paras.append(cur)
            continue
        prev = cur[1]
        if prev.endswith('-') and not prev.endswith('--'):
            cur[1] = prev[:-1] + '\x00' + t
        elif prev.endswith('—'):
            cur[1] = prev + t
        else:
            cur[1] = prev + ' ' + t
    # resolve hyphen joins
    joins = re.findall(r"([A-Za-z]+)\x00([A-Za-z]+)", '\n'.join(c[1] for c in paras))
    K = known([a + b for a, b in joins])
    out = []
    for p, t in paras:
        t = re.sub(r"([A-Za-z]+)\x00([A-Za-z]+)",
                   lambda m: m[1] + m[2] if K.get(m[1] + m[2]) else m[1] + '-' + m[2], t)
        t = t.replace('\x00', '-')
        out.append(f'<{p}> {t}')
    open(sys.argv[2], 'w').write('\n\n'.join(out) + '\n')

if __name__ == '__main__':
    main()
