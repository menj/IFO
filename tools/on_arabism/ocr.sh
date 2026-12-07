#!/bin/bash
# OCR one split page (from split.py) into $AR_WORK/ocr/NNN.hocr, hOCR with character boxes.
# The 200-dpi scan is enlarged to 400 dpi first.
# Usage: AR_WORK=ar ./ocr.sh NNN   (e.g. ls $AR_WORK/pg | cut -c1-3 | xargs -P 4 -n 1 ./ocr.sh)
set -e
W=${AR_WORK:-ar}; n=$1
mkdir -p "$W/ocr" "$W/big"
[ -s "$W/ocr/$n.hocr" ] && exit 0
python3 -c "
import sys; from PIL import Image
im = Image.open(sys.argv[1]); im.resize((im.width * 2, im.height * 2), Image.LANCZOS).save(sys.argv[2])
" "$W/pg/$n.png" "$W/big/$n.png"
OMP_THREAD_LIMIT=1 tesseract "$W/big/$n.png" "$W/ocr/$n" --psm 6 -c hocr_char_boxes=1 txt hocr >/dev/null 2>&1
