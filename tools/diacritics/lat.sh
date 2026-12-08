#!/bin/bash
# Read one page of a scan with Tesseract's Latin-script model, which keeps
# macrons and other marks: the page image (300 dpi, grey) goes to WORK/img/PAGE.png
# and the words with their boxes to WORK/tsv/PAGE.tsv. Needs pdftoppm and the
# tesseract "Latin" script model (Debian: tesseract-ocr-script-latn).
# Usage: lat.sh WORK PDF PAGE   (e.g. seq 9 85 | xargs -P 4 -I{} bash lat.sh work book.pdf {})
d=$1; pdf=$2; p=$3
mkdir -p "$d/img" "$d/tsv"
[ -s "$d/tsv/$p.tsv" ] && exit 0
pdftoppm -f "$p" -l "$p" -r 300 -gray -png "$pdf" "$d/img/p$p"
f=$(ls "$d"/img/p"$p"-*.png | head -1); mv "$f" "$d/img/$p.png"
OMP_THREAD_LIMIT=1 tesseract "$d/img/$p.png" "$d/tsv/$p" -l Latin --psm 4 tsv >/dev/null 2>&1
