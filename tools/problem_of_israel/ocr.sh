#!/bin/bash
# Second reading of the scan with Tesseract, to check the text layer against.
# Usage: ocr.sh book.pdf PAGE   (writes img/pPAGE-*.png and tess/PAGE.txt in the current folder)
# One thread per page: run several pages side by side, e.g.
#   seq 11 124 | xargs -P 4 -I{} bash ocr.sh book.pdf {}
set -e
pdf=$1; p=$2
mkdir -p img tess
pdftoppm -f "$p" -l "$p" -r 300 -gray -png "$pdf" "img/p$p"
OMP_THREAD_LIMIT=1 tesseract "$(ls img/p"$p"-*.png | head -1)" "tess/$p" -l eng --psm 6 >/dev/null 2>&1
