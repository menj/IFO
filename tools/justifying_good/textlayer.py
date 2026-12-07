"""textlayer.py WORKDIR: the PDF's own text layer (made by the microfilm vendor) as word boxes, per page.

Reads WORKDIR/jg.pdf with `pdftotext -bbox` and writes WORKDIR/abbyy.json, which page.py uses to
check each Tesseract word.
"""
import html
import json
import os
import re
import subprocess
import sys

work = sys.argv[1]
s = subprocess.run(['pdftotext', '-bbox', os.path.join(work, 'jg.pdf'), '-'], capture_output=True, check=True).stdout.decode('utf-8')
pages = []
for pm in re.finditer(r'<page width="([\d.]+)" height="([\d.]+)">(.*?)</page>', s, re.S):
    ws = [(float(a), float(b), float(c), float(d), html.unescape(t)) for a, b, c, d, t in
          re.findall(r'<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">(.*?)</word>', pm.group(3))]
    pages.append({'w': float(pm.group(1)), 'h': float(pm.group(2)), 'words': ws})
json.dump(pages, open(os.path.join(work, 'abbyy.json'), 'w'))
print(len(pages), 'pages', sum(len(p['words']) for p in pages), 'words')
