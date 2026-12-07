import pdfplumber, sys, json, re
P = sys.argv[1]
out = []
with pdfplumber.open(P) as pdf:
    for pno, pg in enumerate(pdf.pages, 1):
        words = pg.extract_words(extra_attrs=['fontname', 'size'], keep_blank_chars=False, use_text_flow=True, x_tolerance=1.5)
        lines = []
        for w in words:
            w['font'] = w['fontname'].split('+')[1]
            w['size'] = round(w['size'], 1)
            # superscript markers: raise them into their line
            top = w['top']
            for L in lines:
                if abs(L['top'] - top) < 4 or (w['size'] < 8 and 0 < L['top'] - top < 9 and w['x0'] >= L['x0'] - 2):
                    L['w'].append(w); break
            else:
                lines.append({'top': top, 'x0': w['x0'], 'w': [w]})
        for L in lines:
            L['w'].sort(key=lambda w: w['x0'])
            L['x0'] = L['w'][0]['x0']; L['x1'] = max(w['x1'] for w in L['w'])
            L['size'] = max(w['size'] for w in L['w'] if w['size'] >= 8) if any(w['size'] >= 8 for w in L['w']) else 6
        lines.sort(key=lambda L: L['top'])
        out.append({'page': pno, 'lines': [{'top': round(L['top'], 1), 'x0': round(L['x0'], 1), 'x1': round(L['x1'], 1), 'size': L['size'],
            'w': [[w['text'], w['font'], w['size']] for w in L['w']]} for L in lines]})
json.dump(out, open('pages.json', 'w'))
