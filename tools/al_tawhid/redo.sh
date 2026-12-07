#!/bin/bash
p=$1; n=$(printf %03d $p)
rm -f pimg/s$n.png pimg/s$n.json
out=$(python3 $(dirname $0)/spread.py $p)
if [ -z "$out" ]; then
  src=pimg/b$n.png; [ -f $src ] || src=pimg/r$n.png
  [ -f $src ] || pdftoppm -f $p -l $p -r 400 -gray -png -singlefile tw.pdf pimg/r$n
  [ -f $src ] || src=pimg/r$n.png
  OMP_THREAD_LIMIT=1 tesseract $src work/ocr/$n --psm 6 -c hocr_char_boxes=1 txt hocr >/dev/null 2>&1
fi
