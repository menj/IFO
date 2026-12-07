"""Count how the book itself spells each word (hyphenated or not), for line-end hyphens.

Usage: python3 make_hyphens.py OCRDIR > hyphen_counts.json
Counts every lower-case word of the OCR text, a hyphenated word as one, leaving out
the halves of words broken at the end of a line.
"""
import collections
import glob
import json
import re
import sys

c = collections.Counter()
for f in sorted(glob.glob(sys.argv[1] + '/*.txt')):
    lines = open(f, encoding='utf-8').read().split('\n')
    for i, line in enumerate(lines):
        toks = re.findall(r"[A-Za-z]+(?:-[A-Za-z]+)*-?", line)
        if toks and toks[-1].endswith('-'):
            toks.pop()  # broken at the line end
        if i and lines[i - 1].rstrip().endswith('-') and toks:
            toks.pop(0)  # its second half
        for t in toks:
            c[t.lower()] += 1
json.dump(dict(sorted(c.items())), sys.stdout, indent=0)
