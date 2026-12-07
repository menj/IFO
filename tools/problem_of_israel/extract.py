"""Words of the Internet Archive scan's text layer, grouped into lines with position and size, to pages.json."""
import json, sys
import pdfplumber
out = []
with pdfplumber.open(sys.argv[1]) as pdf:
    for i, pg in enumerate(pdf.pages, 1):
        ws = pg.extract_words(extra_attrs=['size'], keep_blank_chars=False, x_tolerance=1.5)
        lines = []
        for w in sorted(ws, key=lambda w: (w['top'], w['x0'])):
            for L in lines:
                if abs(L['top'] - w['top']) < 4:
                    L['w'].append(w); break
            else:
                lines.append({'top': w['top'], 'w': [w]})
        res = []
        for L in lines:
            L['w'].sort(key=lambda w: w['x0'])
            res.append({'top': round(L['top'], 1), 'x0': round(L['w'][0]['x0'], 1), 'x1': round(L['w'][-1]['x1'], 1),
                        'size': round(sum(w['size'] for w in L['w']) / len(L['w']), 1),
                        'text': ' '.join(w['text'] for w in L['w'])})
        out.append({'page': i, 'lines': res})
json.dump(out, open('pages.json', 'w'), ensure_ascii=False)
