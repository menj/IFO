#!/bin/bash
# crop.sh OUT tok tok ... : crops of each token wherever it occurs in the OCR text
out=$1; shift; args=()
for t in "$@"; do for f in $(grep -l -- "$t" work/ocr/*.txt); do p=$(basename $f .txt); args+=("$((10#$p)):$t"); done; done
CE_WORK=work python3 $(dirname $0)/tokcrop.py $out "${args[@]}"
