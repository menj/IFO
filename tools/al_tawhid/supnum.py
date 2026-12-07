"""Read the printed number of a superscript marker from the page bitmap."""
import os, subprocess, tempfile
import numpy as np
from PIL import Image
import supers

import json
_CF = os.path.join(os.path.dirname(__file__), 'supnum_cache.json')  # readings already made, keyed by page and box
_C = json.load(open(_CF)) if os.path.exists(_CF) else {}


def read(p, box):
    k = '%d:%s' % (p, ','.join(map(str, box)))
    if k not in _C:
        _C[k] = _read(p, box)
        json.dump(_C, open(_CF, 'w'))
    return _C[k]


def _read(p, box):
    x0, y0, x1, y1 = box
    bw = supers.page_bitmap(p)
    crop = bw[max(0, y0 - 6):y1 + 6, max(0, x0 - 6):x1 + 6]
    img = Image.fromarray(np.where(crop, 0, 255).astype('uint8'))
    img = img.resize((img.width * 4, img.height * 4), Image.LANCZOS)
    pad = Image.new('L', (img.width + 80, img.height + 80), 255)
    pad.paste(img, (40, 40))
    with tempfile.NamedTemporaryFile(suffix='.png', delete=False) as f:
        pad.save(f.name)
        out = subprocess.run(['tesseract', f.name, '-', '--psm', '7', '-c', 'tessedit_char_whitelist=0123456789'],
                             capture_output=True, text=True, env=dict(os.environ, OMP_THREAD_LIMIT='1')).stdout.strip()
    os.remove(f.name)
    return out
