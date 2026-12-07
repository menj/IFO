"""General repairs of the scan's text layer, to normal.md, each logged in normal_log.json.

1. Quotation marks: the OCR reads a double quote as two singles or a mix ('‘‘', '“‘', '”’', '’’'); a run of
   them at the start or end of a word becomes one double quote.
2. A space shifted by one letter: 'ofJ ews', 'ofIs rael', 'ofi ts' become 'of Jews', 'of Israel', 'of its'.
3. Words run together: an unknown word that splits in exactly one way into dictionary words, at least one
   of them a short function word ('bea', 'ifit', 'Noone', 'didnotshake'), is split.
Words are checked with hunspell (en_GB and en_US)."""
import json, re, subprocess, sys
src = open(sys.argv[1] if len(sys.argv) > 1 else 'joined.md').read()
log = []
def known_set(words):
    words = sorted(set(words))
    bad = set(subprocess.run(['hunspell', '-d', 'en_GB,en_US', '-l'], input='\n'.join(words), capture_output=True, text=True).stdout.split())
    return {w for w in words if w not in bad}

# 1. quotation marks
OPEN = r"(?:‘“‘|‘““|““|‘‘|“‘|‘“|'‘)"
CLOSE = r"(?:’”’|”’|’’|””)"
def q(pattern, rep, t):
    def f(m):
        log.append(['quotes', m.group(0), m.expand(rep)]); return m.expand(rep)
    return re.sub(pattern, f, t)
t = q(r"(^|[\s(\[—-])" + OPEN + r"(?=\S)", r"\1“", src)
t = q(r"(?<=\S)" + CLOSE + r"(?=$|[\s),.;:?!—-])", "”", t)

# 2. shifted spaces: the last one or two letters of a word belong to the next ('ofJ ews', 'ofIs rael', 'oft he')
FUNC = ['himself', 'itself', 'herself', 'there', 'of', 'in', 'to', 'for', 'as', 'by', 'on', 'at', 'and', 'the', 'a', 'an', 'from', 'with', 'that', 'is', 'his', 'its', 'their']
PAT = r"\b([A-Za-z]+) (?=([a-z]+)\b(?![-’'‘]))"
words = set()
for x, y in re.findall(PAT, t):
    words.update([x, y] + [x[-k:] + y for k in (1, 2)])
K = known_set(words)
def shift_all(t):
    out = []; pos = 0
    for m in re.finditer(PAT, t):
        if m.start() < pos: continue
        x, y = m.group(1), m.group(2)
        if x in K and not (x == 'oft' or (x == 'off' and y not in K)): continue
        for k in (1, 2):
            p, c = x[:-k], x[-k:]
            if p in FUNC and (c + y) in K:
                new = f"{p} {c}{y}"
                out.append(t[pos:m.start()] + new); log.append(['space', f"{x} {y}", new])
                pos = m.end() + len(y); break
    out.append(t[pos:]); return ''.join(out)
t = shift_all(t)

# 3. words run together
SHORT = {'a', 'an', 'as', 'be', 'if', 'it', 'is', 'of', 'no', 'not', 'did', 'and', 'for', 'than', 'the', 'to', 'in', 'at', 'on', 'or', 'one', 'by', 'its', 'was', 'are', 'he', 'we', 'his', 'has', 'had', 'that', 'this', 'with', 'from', 'do', 'does', 'so', 'all', 'but', 'can', 'nor', 'which', 'who'}
# lowercase words only (names such as Hisham, Lydda, Islamica are left alone), and not these, which are right as printed
NOSPLIT = {'bene', 'islam', 'toto', 'signo', 'scandalon', 'patriarchat', 'naturalis', 'ings', 'nationa', 'sina', 'nother', 'thers', 'himselfa', 'itselfa', 'socalled'}
toks = {w for w in re.findall(r"\b[a-z]{3,}\b", t) if w not in NOSPLIT}
K = known_set(toks)
unknown = [w for w in toks if w not in K]
pieces = set()
for w in unknown:
    for i in range(1, len(w)):
        pieces.add(w[:i]); pieces.add(w[i:])
        for j in range(i + 1, len(w)):
            pieces.add(w[i:j]); pieces.add(w[j:])
KP = known_set(pieces) | {'a', 'A', 'I'}
def splits(w):
    res = []
    for i in range(1, len(w)):
        l, r = w[:i], w[i:]
        if l in KP and r in KP and (l.lower() in SHORT or r.lower() in SHORT) and (len(l) > 1 or l in 'aA') and (len(r) > 1 or r == 'a'):
            res.append((l, r))
        for j in range(i + 1, len(w)):
            m_ = w[i:j]
            if l in KP and m_ in KP and r in KP and sum(x.lower() in SHORT for x in (l, m_, r)) >= 2 and all(len(x) > 1 or x in 'aA' for x in (l, m_, r[j - j:])) and len(r := w[j:]) > 1:
                res.append((l, m_, r))
    return res
SPLIT = {}
for w in unknown:
    s = splits(w)
    if len(s) == 1:
        SPLIT[w] = ' '.join(s[0])
def runon(m):
    w = m.group(0)
    if w in SPLIT:
        log.append(['split', w, SPLIT[w]]); return SPLIT[w]
    return w
t = re.sub(r"\b[a-z]{3,}\b", runon, t)
open('normal.md', 'w').write(t)
json.dump(log, open('normal_log.json', 'w'), ensure_ascii=False, indent=0)
import collections
print(collections.Counter(x[0] for x in log))
