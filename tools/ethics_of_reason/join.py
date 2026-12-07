import json, re
import os
exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'convert.py')).read().split("md = []")[0])   # reuse pages + text_of
paras = []      # each: dict(kind, text, page)
notes = {}      # label -> text
def add_line(kind, t, page, newpara):
    if newpara or not paras or paras[-1]['kind'] != kind:
        paras.append({'kind': kind, 'text': t, 'page': page})
    else:
        p = paras[-1]
        if kind == 'verse':
            p['text'] += '  \n' + t
        elif re.search(r'[A-Za-z]-$', p['text']) and not re.search(r'\b(?:self|well|so|non|ill)-$', p['text']):
            p['text'] = p['text'][:-1] + t
        else:
            p['text'] += ' ' + t
for pg in pages:
    n = pg['page']
    # notes of this page
    page_notes = {}
    cur = None
    for L in pg['notes']:
        t = text_of(L['w'])
        m = re.match(r'^\[\^(\d+)\]\s*|^\(\s*(\d+)\s*\)\.?\s*-?\s*', t)
        if m:
            num = m.group(1) or m.group(2)
            label = num if m.group(1) else f'p{n}-{num}'
            cur = label; notes[label] = t[m.end():].strip(); page_notes[num] = label
        elif cur:
            notes[cur] += ' ' + t.strip()
    prev = None
    for i, L in enumerate(pg['body']):
        t = text_of(L['w'])
        # typed note markers "(n)" that match a note on this page
        def mark(m):
            num = m.group(1)
            if f'p{n}-{num}' in notes: return f'[^p{n}-{num}]'
            return m.group(0)
        t = re.sub(r'\s*\((\d)\)(?=[\s.,;:]|$)', lambda m: mark(m) if mark(m) != m.group(0) else m.group(0), t)
        kind = 'verse' if L['x0'] > 100 else 'p'
        newpara = prev is None and (not paras or paras[-1].get('closed', True)) or (prev is not None and L['top'] - prev['top'] > 25)
        add_line(kind, t, n, newpara)
        prev = L
    if pg['body']:
        last = pg['body'][-1]
        paras[-1]['closed'] = last['x1'] < 520 or paras[-1]['kind'] == 'verse'
out = []
for p in paras:
    t = p['text']
    t = re.sub(r'\s+([,.;:])(?=\s|$)', r'\1', t) if False else t
    out.append(f"<{p['page']}> " + (('> ' + t.replace('\n', '\n> ')) if p['kind'] == 'verse' else t))
out.append('\n=== NOTES')
for k, v in notes.items(): out.append(f'[^{k}]: {v}')
open('joined.md', 'w').write('\n\n'.join(out))
print(len(paras), len(notes))
