#!/bin/bash
# OCR one page of the PDF into $CE_WORK/ocr/NNN.hocr (hOCR with character boxes).
# Usage: CE_WORK=ce ./ocr.sh PAGE   (e.g. seq 1 345 | xargs -P 8 -n 1 ./ocr.sh)
set -e
W=${CE_WORK:-ce}; p=$1; n=$(printf %03d "$p")
mkdir -p "$W/ocr" "$W/pimg"
[ -s "$W/ocr/$n.hocr" ] && exit 0
pdftoppm -f "$p" -l "$p" -r 400 -gray -png -singlefile "$W/ce.pdf" "$W/pimg/$n"
OMP_THREAD_LIMIT=1 tesseract "$W/pimg/$n.png" "$W/ocr/$n" --psm 6 -c hocr_char_boxes=1 txt hocr >/dev/null 2>&1
rm -f -- "$W/pimg/$n.png"
