"""Repair OCR errors in the converted chapters; every change is recorded as a [from, to] pair.

Usage: python3 post.py RAWDIR OUTDIR FIXES_JSON MANUAL_JSON
RAWDIR holds the converter output (unrepaired). Repairs, in order:
  1. exact pairs from MANUAL_JSON ({file: [[from, to], ...]}), each checked against the page images;
  2. mechanical rules for OCR artefacts of the typescript (RULES);
  3. word fixes for every file (MANUAL_JSON "*", whole words);
  4. exact pairs applied after the rules (MANUAL_JSON "late");
  5. misspellings typed in the dissertation itself (MANUAL_JSON "printed"), logged apart.
Each step must find what it fixes, or the run stops. The log goes to FIXES_JSON under on-justifying-the-good/<file>.
"""
import json
import os
import re
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import write_record

SLUG = 'on-justifying-the-good'

# run after the manual pairs: a closing single quote of the typescript read as '!'
LATE_RULES = [
    (r'(‘[^’‘“”!\n]{1,40}?)!’?(?=[ ,.;:)\]—”]|$)', r'\1’'),
    # "op. cit." and "loc. cit." are underlined whole in the typescript
    (r'\*([Oo]p|[Ll]oc)\.\* cit\.', r'*\1. cit.*'),
]

HERE = os.path.dirname(os.path.abspath(__file__))

RULES = [
    # one double quote read as a cluster of quote marks
    (r'“[“‘"]+|‘“', '“'), (r'”[”’"]+|’”', '”'),
    # the typed note reference: space or specks left before it
    (r' +(?=\[\^p\d)', ''), (r'(?<=[\w.,;:?!”’)])[*°®+~<>@!]+(?=\[\^p\d)', ''),
    # a closing double quote misread as an opening one before a note reference
    (r'(?<=[\w.,;:?!)*]) ?“(?=\[\^p\d)', '”'),
    # stray vertical bars from the page edge, carets and specks between words
    (r' [|^](?= |$)', ''), (r'^[|^] ', ''), (r'(?<=\w)\^(?=\w)', ' '),
    # specks on the paper read as a full stop between words
    (r'(?<=[\w,;”’\]]) \.(?= +[\w“‘(\[*])', ''),
    (r'(?<=\S)  +(?=\S)', ' '),
    # space before closing punctuation left by a removed speck
    (r' ([,;:])(?= )', r'\1'),
    # "i.e." and "e.g." misread
    (r'\bi[.,] ?[eé¢][.,&]+(?=[, ])', 'i.e.'), (r'\bi\.e\.,(?=\s)', 'i.e.,'),
    # underlined "Ibid." and "op. cit." misread
    (r'(?<![A-Za-z])(?:Ipid|Ibia|tpia|Tpia|Ibld|lbid|Ihid|Tbid|tbid|Ibie|Ibiad|Ibid\s)(?=[.,])', 'Ibid'),
    (r'\bIbid\. ,', 'Ibid.,'),
    (r'\bop\. _?cit\.', 'op. cit.'), (r'\bov\. (?=\d)', 'pp. '), (r'\bvo\. (?=\d)', 'p. '),
    # the digit one read for the letter l or i in a word
    (r'\b1s\b', 'is'), (r'\b1t\b', 'it'), (r'\b1n\b', 'in'), (r'\b1f\b', 'if'),
    # the typewriter's "a" read as "@", its "4" (raised in the scan) as a caret; specks read as "»" or "_" before a word
    (r'(?<= )@&?(?= )', 'a'), (r'\^(?=\d)', '4'), (r'(?<= )»(?=\w)', ''), (r'(?<= )_ (?=\w)', ''),
    # specks after the last word of a paragraph or note
    (r'(?<=[\w.,;:?!’”)\]]) [-—~©\\°*¢;,.:»_|]+(?: [-—~©\\°*¢;,.:»_|]+)*$', ''),
]


def wordfix(text, pairs, glob_fixes, used):
    for a, b in glob_fixes:
        pat = ('(?<![\\w/])' if (a[0].isalnum() or a[0] == '/') else '') + re.escape(a) + ('(?![\\w])' if a[-1].isalnum() else '')
        n = len(re.findall(pat, text))
        if n:
            used.add(a)
            text = re.sub(pat, lambda _m: b, text)
            pairs.extend([[a, b]] * n)
    return text


def exact(text, fixes, pairs, what):
    for a, b in fixes:
        if a not in text:
            raise SystemExit('%s fix not found: %r' % (what, a))
        text = text.replace(a, b)
        pairs.append([a, b])
    return text


def tally(pairs):
    seen = {}
    for a, b in pairs:
        seen[(a, b)] = seen.get((a, b), 0) + 1
    return [[a, b] if n == 1 else [a, b, n] for (a, b), n in seen.items()]


def main():
    rawdir, outdir, fixes_path, manual_path = sys.argv[1:5]
    manual = json.load(open(manual_path)) if os.path.exists(manual_path) else {}
    fixes = json.load(open(fixes_path))
    used = set()
    for f in sorted(os.listdir(rawdir)):
        if not re.match(r'\d\d-.*\.md$', f):
            continue
        text = open(os.path.join(rawdir, f)).read()
        pairs = []
        hand = os.path.join(HERE, 'hand', f)
        if os.path.exists(hand):
            # a page the OCR cannot lay out (the two-column bibliography): transcribed from the page images
            text = open(hand).read()
            pairs.append(['OCR of the typescript pages', 'transcribed by hand from the page images (hand/%s)' % f])
        else:
            text = exact(text, manual.get(f, []), pairs, 'manual')
            for pat, rep in RULES:
                for m in list(re.finditer(pat, text, re.M)):
                    pairs.append([m.group(0), m.expand(rep)])
                text = re.sub(pat, rep, text, flags=re.M)
            text = wordfix(text, pairs, manual.get('*', []), used)
            text = exact(text, manual.get('late', {}).get(f, []), pairs, 'late')
            for pat, rep in LATE_RULES:
                for m in list(re.finditer(pat, text, re.M)):
                    pairs.append([m.group(0), m.expand(rep)])
                text = re.sub(pat, rep, text, flags=re.M)
        # misspellings typed in the dissertation, corrected on the owner's instruction; logged apart
        printed = []
        text = wordfix(text, printed, manual.get('printed', {}).get('*', []), used)
        text = exact(text, manual.get('printed', {}).get(f, []), printed, 'printed')
        # words underlined one by one in the typescript: one italic run, not several
        text = re.sub(r'(?<=[\w.,;:’”])\* \*(?=[\w‘“])', ' ', text)
        if printed:
            fixes[SLUG + '/' + f + ' (printed misspellings)'] = tally(printed)
        fixes[SLUG + '/' + f] = tally(pairs)
        write_record(os.path.join(outdir, f), text)
        print(f, len(pairs), 'repairs,', len(printed), 'printed')
    unused = [a for a, _ in manual.get('*', []) + manual.get('printed', {}).get('*', []) if a not in used]
    if unused:
        raise SystemExit('word fixes not found: %r' % unused)
    json.dump(fixes, open(fixes_path, 'w'), ensure_ascii=False, indent=1)


if __name__ == '__main__':
    main()
