#!/bin/bash
# First OCR pass on the raw page (used only to tell English lines from Arabic ones): ocr1.sh PAGE
n=$(printf %03d $1); mkdir -p pimg work/ocr1
pdftoppm -f $1 -l $1 -r 400 -gray -png -singlefile tw.pdf pimg/r$n
OMP_THREAD_LIMIT=1 tesseract pimg/r$n.png work/ocr1/$n --psm 6 -c hocr_char_boxes=1 txt hocr >/dev/null 2>&1
