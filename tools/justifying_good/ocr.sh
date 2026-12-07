#!/bin/bash
# ocr.sh PAGE: one PDF page to a 300 dpi greyscale image and Tesseract hOCR with character boxes.
set -e
W=${JG_WORK:-jg}; p=$1; n=$(printf %03d "$p")
mkdir -p "$W/ocr" "$W/pimg"
[ -s "$W/ocr/$n.hocr" ] && exit 0
pdftoppm -f "$p" -l "$p" -r 300 -gray -png -singlefile "$W/jg.pdf" "$W/pimg/$n"
OMP_THREAD_LIMIT=1 tesseract "$W/pimg/$n.png" "$W/ocr/$n" --psm 6 -c hocr_char_boxes=1 txt hocr >/dev/null 2>&1
