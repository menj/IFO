import json, re, sys
d = json.load(open('pages.json'))

def text_of(words):
    """Words to Markdown: italics/bold runs, raised note numbers as [^n]."""
    out = []; style = None; buf = []
    def flush():
        nonlocal buf, style
        if buf:
            t = ' '.join(buf)
            if style == 'i': t = '*' + t + '*'
            elif style == 'b': t = '**' + t + '**'
            elif style == 'bi': t = '***' + t + '***'
            out.append(t)
        buf = []
    for txt, font, size in words:
        if size < 8:
            flush(); style = None
            out.append('\x00SUP' + txt + '\x00'); continue
        st = ('b' if 'Bold' in font else '') + ('i' if 'Italic' in font else '')
        st = st or None
        if st != style:
            flush(); style = st
        buf.append(txt)
    flush()
    s = ' '.join(out)
    s = re.sub(r'\s*\x00SUP(\d+)\x00', r'[^\1]', s)
    return s

pages = []
for p in d:
    lines = p['lines']
    body, notes = [], []
    # Word-processor footnotes: size-10 lines and 6pt numbers at the foot.
    # Typed page notes: "(n)" lines after the last large gap near the foot.
    split = len(lines)
    for i in range(len(lines) - 1, 0, -1):
        gap = lines[i]['top'] - lines[i - 1]['top']
        if lines[i]['size'] == 10 or (lines[i]['top'] > 400 and gap > 50 and re.match(r'^\(\s*\d+\s*\)', ' '.join(w[0] for w in lines[i]['w']))):
            split = i
            if gap > 50: break
    body, notes = lines[:split], lines[split:]
    pages.append({'page': p['page'], 'body': body, 'notes': notes})

md = []
for pg in pages:
    n = pg['page']
    md.append(f'\n<!-- page {n} -->\n')
    prev = None
    for L in pg['body']:
        t = text_of(L['w'])
        if prev is None: kind = 'start'
        elif L['top'] - prev['top'] > 25: kind = 'para'
        else: kind = 'cont'
        if L['x0'] > 100: t = '>> ' + t
        md.append(('\n' if kind == 'para' else '') + t)
        prev = L
    if pg['notes']:
        md.append('\n--- notes')
        for L in pg['notes']:
            md.append(re.sub(r'^(\d+)\s', r'[\1] ', text_of(L['w']).replace('[^', '[')))
open('draft.md', 'w').write('\n'.join(md))
