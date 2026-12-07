"""Read the printed number of a superscript marker from the page image."""
import json
import os
import subprocess
import tempfile

from PIL import Image

import supers

_CF = os.path.join(os.path.dirname(__file__), 'supnum_cache.json')  # readings already made, keyed by page and box
_C = json.load(open(_CF)) if os.path.exists(_CF) else {}


def read(p, box):
    k = '%d:%s' % (p, ','.join(map(str, box)))
    if k not in _C:
        _C[k] = _read(p, box)
        json.dump(_C, open(_CF, 'w'), indent=0, sort_keys=True)
    return _C[k]


def _ocr(img, psm):
    with tempfile.NamedTemporaryFile(suffix='.png', delete=False) as f:
        img.save(f.name)
    out = subprocess.run(['tesseract', f.name, '-', '--psm', str(psm), '-c', 'tessedit_char_whitelist=0123456789'],
                         capture_output=True, text=True, env=dict(os.environ, OMP_THREAD_LIMIT='1')).stdout.strip()
    os.remove(f.name)
    return out


def _read(p, box):
    """The grey page image around the marker, enlarged; a line read first, then a word, then larger."""
    x0, y0, x1, y1 = box
    page = Image.open(os.path.join(supers.WORK, 'big', '%03d.png' % p)).convert('L')
    crop = page.crop((x0 - 10, y0 - 10, x1 + 10, y1 + 10))
    for scale, psm in ((3, 7), (3, 8), (5, 7)):
        im = crop.resize((crop.width * scale, crop.height * scale), Image.LANCZOS)
        pad = Image.new('L', (im.width + 80, im.height + 80), 255)
        pad.paste(im, (40, 40))
        out = _ocr(pad, psm)
        if out:
            return out
    return ''
