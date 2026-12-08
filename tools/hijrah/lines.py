"""Lines of the Tesseract (Latin) reading of each page, with position and size.

    python3 lines.py TSV_DIR FIRST LAST > lines.txt

Each line: page, indent from the page's text margin, median word height,
text. Used to find paragraph starts (indented lines) and headings (taller
or centred lines)."""
import csv, statistics, sys, os

def page_lines(path):
    rows = list(csv.reader(open(path, encoding='utf-8'), delimiter='\t', quoting=csv.QUOTE_NONE))
    lines = {}
    for r in rows[1:]:
        if len(r) < 12 or r[0] != '5' or not r[11].strip():
            continue
        k = (int(r[2]), int(r[3]), int(r[4]))
        lines.setdefault(k, []).append((int(r[6]), int(r[7]), int(r[8]), int(r[9]), r[11]))
    out = []
    for k, ws in lines.items():
        ws.sort()
        out.append((min(w[1] for w in ws), ws[0][0], ws[-1][0] + ws[-1][2],
                    statistics.median(w[3] for w in ws), ' '.join(w[4] for w in ws)))
    out.sort()
    return out

def main():
    d, a, b = sys.argv[1], int(sys.argv[2]), int(sys.argv[3])
    for p in range(a, b + 1):
        L = page_lines(os.path.join(d, f'{p}.tsv'))
        if not L:
            continue
        margin = sorted(l[1] for l in L)[len(L) // 4]
        for top, x0, x1, h, t in L:
            print(f'{p}\t{x0 - margin}\t{x1}\t{h:.0f}\t{t}')

if __name__ == '__main__':
    main()
