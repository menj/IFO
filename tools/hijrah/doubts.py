"""List the doubtful words of the joined text of The Hijrah, with context.

    python3 doubts.py MERGE.json JOINED.md > doubts.txt

Lists every word of the joined text that hunspell (en_US, en_GB) does not
know and that occurs fewer than three times in the book, or that holds a
character other than letters and ordinary punctuation; then every word
merge.py changed or flagged (l, n, d, ?). Each is checked against the
page image (check.py, find.py) and repaired in fixes.py."""
import collections, json, re, subprocess, sys

def main():
    d = json.load(open(sys.argv[1])); text = open(sys.argv[2]).read()
    core = lambda w: re.sub(r"^[^A-Za-z]+|[^A-Za-z]+$", '', w).replace('’', "'")
    toks = re.findall(r'<\d+>|\S+', text)
    cnt = collections.Counter(core(t).lower() for t in toks)
    bad = set(subprocess.run(['hunspell', '-d', 'en_US,en_GB', '-l'], input='\n'.join({core(t) for t in toks}),
                             capture_output=True, text=True).stdout.split())
    page = 0
    for i, t in enumerate(toks):
        if re.fullmatch(r'<\d+>', t):
            page = t
            continue
        c = core(t)
        if (c in bad and cnt[c.lower()] < 3) or re.search(r"[^\w\s’'‘“”\-—.,;:()?!]", t) or re.search(r"\w[^\w\s’'\-]+\w", t):
            print(page, ' '.join(toks[max(0, i - 4):i]), '[[' + t + ']]', ' '.join(toks[i + 1:i + 5]))
    print('---- merge flags')
    for p in sorted(d, key=int):
        for l in d[p]:
            for w in l[3]:
                if w[1] in ('l', 'n', 'd', '?') and w[0] != w[2]:
                    print(p, w[1], repr(w[2]), '->', repr(w[0]))

if __name__ == '__main__':
    main()
