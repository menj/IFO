"""Parse Tesseract hOCR (with char boxes) into lines of words of chars."""
import re
from html.parser import HTMLParser


def _bbox(title):
    m = re.search(r'(?:x_bboxes|bbox) (\d+) (\d+) (\d+) (\d+)', title)
    return tuple(int(v) for v in m.groups()) if m else None


class _P(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.lines, self.stack, self.par = [], [], 0
        self.cur_line = self.cur_word = self.cur_char = None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        cls, title = a.get('class', ''), a.get('title', '')
        self.stack.append(cls)
        if cls == 'ocr_par':
            self.par += 1
        elif cls in ('ocr_line', 'ocr_caption', 'ocr_header', 'ocr_textfloat'):
            bb = _bbox(title)
            m = re.search(r'baseline (-?[\d.]+) (-?\d+)', title)
            xs = re.search(r'x_size ([\d.]+)', title)
            self.cur_line = dict(x0=bb[0], y0=bb[1], x1=bb[2], y1=bb[3], par=self.par,
                                 slope=float(m.group(1)) if m else 0.0,
                                 off=int(m.group(2)) if m else 0,
                                 xsize=float(xs.group(1)) if xs else 0, words=[])
            self.lines.append(self.cur_line)
        elif cls == 'ocrx_word' and self.cur_line is not None:
            bb = _bbox(title)
            c = re.search(r'x_wconf (\d+)', title)
            self.cur_word = dict(bbox=bb, conf=int(c.group(1)) if c else 0, chars=[])
            self.cur_line['words'].append(self.cur_word)
        elif cls == 'ocrx_cinfo' and self.cur_word is not None:
            self.cur_char = dict(bbox=_bbox(title), ch='')
            self.cur_word['chars'].append(self.cur_char)

    def handle_endtag(self, tag):
        cls = self.stack.pop() if self.stack else ''
        if cls == 'ocrx_cinfo':
            self.cur_char = None
        elif cls == 'ocrx_word':
            self.cur_word = None

    def handle_data(self, data):
        if self.cur_char is not None:
            self.cur_char['ch'] += data


def page_lines(path):
    p = _P()
    p.feed(open(path, encoding='utf-8').read())
    out = []
    for ln in p.lines:
        ln['words'] = [w for w in ln['words'] if w['chars'] and ''.join(c['ch'] for c in w['chars']).strip()]
        if not ln['words']:
            continue
        for w in ln['words']:
            w['text'] = ''.join(c['ch'] for c in w['chars'])
        ln['text'] = ' '.join(w['text'] for w in ln['words'])
        # baseline y (image coords) at a given x
        ln['base'] = lambda x, ln=ln: ln['y1'] + ln['off'] + ln['slope'] * (x - ln['x0'])
        # typical x-height-ish: median height of lowercase letters without ascenders/descenders
        hs = sorted(c['bbox'][3] - c['bbox'][1] for w in ln['words'] for c in w['chars'] if c['ch'] in 'acemnorsuvwxz')
        ln['xh'] = hs[len(hs) // 2] if hs else 0
        # the baseline from the letters that sit on it (the pages are deskewed, so it is level)
        bots = sorted(c['bbox'][3] for w in ln['words'] for c in w['chars'] if c['ch'] in 'acemnorsuvwxz')
        if len(bots) >= 5:
            ln['base'] = lambda x, b=bots[len(bots) // 2]: b
        ln['conf'] = sum(w['conf'] for w in ln['words']) / len(ln['words'])
        hs = sorted(c['bbox'][3] - c['bbox'][1] for w in ln['words'] for c in w['chars'] if c['ch'].isalpha())
        ln['h'] = hs[len(hs) // 2] if hs else 0
        out.append(ln)
    return out
