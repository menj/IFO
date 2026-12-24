"""Settle the differences of the two readings that need no eye.

    python3 settle.py DRAFT.md SETTLED.md

Takes the reading whose words hunspell knows; drops the page heads and
numbers; rejoins words split at a line end. What is left as ⟦a¦b⟧ is
settled by hand in fixes.py, against the page images."""
import re, subprocess, sys, unicodedata
from marks import marks, MAP


def fold(w):
    return ''.join(c for c in unicodedata.normalize('NFD', w) if not unicodedata.combining(c))


def bare(w):
    return re.sub(r"^[^A-Za-z]+|[^A-Za-z]+$", '', fold(w)).replace('’', "'")


KN = {}


def know(ws):
    ws = sorted({w for w in ws if w and w not in KN})
    if ws:
        bad = set(subprocess.run(['hunspell', '-d', 'en_US,en_GB', '-l'], input='\n'.join(ws), capture_output=True, text=True).stdout.split())
        KN.update({w: w not in bad for w in ws})


# scraps of words and Arabic words that only look run together
KEEP = set('tion sion lga aqi akl Akl Ahl ahl ayer Caa Ayod Suna wina erea commentan Resurrector Alor Adab Bida asa fpa anda thena thema andis andal'.split())


def main():
    t = open(sys.argv[1]).read()
    t = t.replace('ʻ', '‘').replace('ʼ', '’')
    t = re.sub(r'‘‘|‘‘', '“', t).replace('’’', '”')
    t = re.sub(r"’'|'’", '’', t).replace("'", '’')
    t = re.sub(r'‘’(?=\w)', '‘', t)
    # the marks Tesseract confuses with the macron
    t = re.sub(r'āã|āä|äā|ãā|āå|åā|āa(?=[a-z])|ää', 'ā', t)
    t = re.sub(r'(?<=[A-Za-z])[äãå]|[äãå](?=[a-z])', 'ā', t)
    t = t.replace('ī̄', 'ī').replace('fslām', 'Islām').replace('Islāām', 'Islām')
    parts = re.split(r'(⟦[^⟧]*⟧)', t)
    toks = [bare(w) for p in parts if p.startswith('⟦') for s in p[1:-1].split('¦') for w in s.replace('*', '').split()]
    know(toks)
    out, left = [], 0
    for n, p in enumerate(parts):
        if p.startswith('⟦'):
            a, b = p[1:-1].split('¦')
            if a and b and re.sub(r'\W', '', fold(a)) == re.sub(r'\W', '', fold(b)):
                if re.search(r"\w[’‘]s?\b", b) and not re.search(r'\w[’‘]', a):
                    out.append(b if not re.search('[āīū]', a) else a)
                    continue
                nxt = re.match(r'[ *“‘(]*(\w)', parts[n + 1]) if n + 1 < len(parts) else None
                x, y = a[-1], b[-1]
                low = nxt and nxt[1].islower()
                if {x, y} == {'.', ','}:
                    out.append(a[:-1] + (',' if low else '.') if nxt and not re.search(r'\bi\.e|[A-Z]\.$|pp?\.|vol\.', b) else p)
                elif x.isalnum() or y.isalnum():
                    out.append(a if x.isalnum() and low and y == '.' else a if y.isalnum() and x in ',;:' else a if y.isalnum() and not low else p)
                else:
                    out.append(p)
                continue
            if a and all(re.sub(r'[^a-z]', '', fold(w).lower()) in MAP for w in a.split()):
                out.append(a)
                continue
            A, B = [bare(w) for w in a.replace('*', '').split()], [bare(w) for w in b.replace('*', '').split()]
            ok = lambda W, s: bool(W) and all(w and KN[w] for w in W) and not re.search(r'[\\/|_{}<>=~^£©®]', s)
            marked = re.search(r'[āīūĀĪŪ]', a)
            if marked and re.search(r'Isl[aā]m|Qur', a):
                p = a
            elif ok(A, a) and not ok(B, b):
                p = a
            elif ok(B, b) and not ok(A, a) and not marked and len(A) == len(B):
                p = b
            elif re.sub(r'\W', '', fold(a)) == re.sub(r'\W', '', fold(b)):
                p = a
        out.append(p)
    t = ''.join(out)
    t = marks(t)
    # small words the slope test takes for italics
    for _ in range(2):
        t = re.sub(r'\*((?:We|we|A|a|Were|were|way|every|very|eye|her|it|my|W|[?“.,;:\d –-])+)\*', r'\1', t)
        t = re.sub(r'(?<=[^\s(—“¶§])\* ?wa ?\*(?=\S)', ' wa ', t)
        t = re.sub(r'(?<=\w)\* wa \*(?=\w)', ' wa ', t)
    t = re.sub(r'(\d) ?[—-] ?(?=\d)', r'\1–', t)
    t = re.sub(r'“ (?=\w)', '“', t)
    t = re.sub(r'\.(?: ?\.){3,}', '. . . .', t)
    t = re.sub(r'(\w)\.\.\. (?=[(A-Z])|(?<=\w) ?\. ?\. ?\. ?\.', lambda m: (m[1] or '') + '. . . .' + (' ' if m[1] else ''), t)
    t = re.sub(r'\. ?\. ?\.(?! ?\.)', '. . .', t)
    # page heads and numbers
    pages = []
    for pg in re.split(r'(?=<<\d+>>)', t):
        if not pg.strip():
            continue
        L = [l for l in pg.strip().split('\n')]
        n = int(re.match(r'<<(\d+)', L[0])[1])
        book = str(n - 22)
        L = [l for l in L if not re.fullmatch(rf'\W*({book}\W*Isl\S+|[A-Z][\w’ ,Islāam]*\W*{book}|{book})\W*', l)]
        pages.append('\n'.join(L))
    t = '\n\n'.join(pages)
    J = re.findall(r'([^\W\d_]+)-(\*?)¬(\*?)([^\W\d_]+)', t)
    know([bare(a + d) for a, _, _, d in J] + [bare(d) for *_, d in J])
    t = re.sub(r'([^\W\d_]+)-(\*?)¬(\*?)([^\W\d_]+)',
               lambda m: (m[1] + ('' if m[2] and m[3] else m[2] + m[3]) + m[4]) if KN[bare(m[1] + m[4])] or not KN.get(bare(m[4]), True) else m[1] + '-' + m[4] + '⁇', t)
    t = t.replace('¬', '').replace('⁇', '').replace('⟦¦_⟧ ', '')
    # words run together
    small = 'a|is|in|it|of|and|as|the|to|or|an|on|he|no|be|who|you|like|for|all|do|not|we|has|if'.split('|')
    W = set(re.findall(r"(?<![-‘’\w])[A-Za-z]{3,}(?![-‘’\w])", t))
    know(W)
    split = {'anda': 'and a', 'thena': 'then a', 'thema': 'them a', 'andis': 'and is', 'andal': 'and al'}
    for w in W:
        if KN[w] or w in KEEP:
            continue
        cand = [w[:i] + ' ' + w[i:] for i in range(1, len(w)) if w[:i].lower() in small or w[i:] in small]
        know([x for c in cand for x in c.split()])
        cand = [c for c in cand if all(KN[x] and (len(x) > 1 or x in 'aAIO') for x in c.split())]
        if cand:
            split[w] = max(cand, key=lambda c: sum(x.lower() in small for x in c.split()))
    print('split', split)
    t = re.sub(r"(?<![-‘’\w])[A-Za-z]{3,}(?![-‘’\w])", lambda m: split.get(m[0], m[0]), t)
    open(sys.argv[2], 'w').write(t + '\n')


if __name__ == '__main__':
    main()
