"""Repair OCR errors in the converted chapters; every change is recorded as a [from, to] pair.

Usage: python3 post.py RAWDIR OUTDIR FIXES_JSON MANUAL_JSON
RAWDIR holds the converter output (unrepaired). Repairs, in order:
  1. exact pairs from MANUAL_JSON ({file: [[from, to], ...]}), checked against the page images;
  2. mechanical rules for OCR artefacts (RULES: doubled quote marks read for one, misread "Ibid.",
     specks read as punctuation, tildes or stray letters);
  3. word fixes for every file (MANUAL_JSON "*", whole words);
  4. exact pairs applied after the rules (MANUAL_JSON "late"), for what the rules leave;
  5. misspellings printed in the book (MANUAL_JSON "printed"), logged apart.
Each step must find what it fixes, or the run stops. The log goes to FIXES_JSON under on-arabism/<file>.
"""
import json
import os
import re
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import write_record

RULES = [
    # one curly double quote read as a cluster of quote marks (checked on the page images: the print has a plain double quote)
    (r'‘““|‘“‘|““|“‘', '“'), (r'’””|’”’|”’|””|”"', '”'),
    (r'’’', '”'), (r'‘‘', '“'),
    # italic "Ibid." misread
    (r'(?<![A-Za-z])(?:/bid|Wid|Ihid|Jbid|Lbid|lbid|fbid|IJbid|Ihbid|Tbid|bid)(?=[.,])', 'Ibid'),
    # stray vertical bars from the page edge
    (r' \|(?= |$)', ''), (r'^\| ', ''),
    # specks on the scan read as a full stop between words, or doubled at a sentence end
    (r'(?<=[\w,;’”\]]) \.(?= +[\w“‘(\[])', ''), (r'(?<=[\w”’]\.|\.[”’]) \.(?=\s|$)', ''),
    (r'(?<=\S)  +(?=\S)', ' '),
    # space before closing punctuation left by a removed artefact
    (r' ([,;:])(?= )', r'\1'),
    # a dash read as a cluster of dashes and hyphens
    (r'-+—[—-]*|—[—-]+', '—'),
    # the OCR reading of a note number left beside its marker ("’2*[^125]", "[^60] ®° that")
    (r'(?<=[\w’”.,;:?)])\d*[*°®}+%~«»][\d*°®}+%~]*(?=\[\^\d+\])', ''),
    (r'(?<=\]) [*°®%«»]+[\d*°®]*(?= )', ''),
    # specks read as underscores, asterisks, degree signs or guillemets between words
    (r' _+\.?(?= )', ''), (r'(?<=\w)_(?=\w)', ' '), (r'(?<= )_(?=\w)', ''),
    (r' [*°«»](?= )', ''),
    # the italic capital I read as a brace; a closing parenthesis read as a brace
    (r'\{ ', 'I '), (r'(?<=\w)\}', ')'),
    (r'\{(?=t |slam)', 'I'), (r'\(\{', '('),
    # a dash read as tildes, or as a dash with a speck beside it
    (r'~~ ?', '—'), (r'—[~_]|~—', '—'),
    # a lone hyphen, tilde, brace, bar or other speck between words (the book prints dashes as em dashes)
    (r'(?<!\d) [-~©\\}+](?= (?!\d))', ''),
    (r'(?<=\w)_ ', ' '), (r'‘_', '‘'),
    # specks after the last word of a paragraph or note
    (r'(?<=[\w.,;:?!’”)\]]) [-—~©\\°*¢;,.:»_]+(?: [-—~©\\°*¢;,.:»_]+)*$', ''),
    # specks read as a short "word" or a lone quote mark after the last sentence of a paragraph or note ("Ibid. oe")
    (r'(?<=[.?!’”)]) (?:a|so|oe|ee|ne|mo|oo|co|es|c|[‘“”’])(?: (?:a|so|oe|ee|ne|mo|oo|co))*\.?$', ''),
    # a speck read as a straight apostrophe between words (the book's quotation marks are all curly)
    (r"(?<=\S) '(?= )", ''),
    # a speck read as a full stop, comma or colon in the space between two words ("shall.never")
    (r'(?<=[a-z])[.,;:](?=[a-z]{2,})', ' '),
    # "e" read as a cent sign in "i.e." and "e.g."
    (r'(?<=i\.)¢(?=\.)|¢(?=\.g\.)', 'e'),
    # an opening single quote at the start of a note read as a degree sign or asterisk
    (r'(?<=^\[\^\d\]: )[°*](?=[A-Z])|(?<=^\[\^\d\d\]: )[°*](?=[A-Z])|(?<=^\[\^\d\d\d\]: )[°*](?=[A-Z])', '‘'),
    # a speck read as a full stop after a word in the middle of a sentence (not after an abbreviation)
    (r'(?<=[a-z’])(?<!\bop)(?<!\btr)(?<!\bed)(?<!\bloc)(?<!\betc)(?<!\bp)(?<!\bpp)(?<!\bcf)(?<!\blit)(?<!\bviz)'
     r'(?<!\bvol)(?<!\bff)(?<!\bcit)(?<!\bseq)(?<!\bseg)(?<!\bUniv)(?<!\bIbid)(?<!\bibid)(?<!\bOp)(?<!\bTr)(?<!\bSt)'
     r'(?<!\bno)(?<!\bca)(?<!\btrans)(?<!\bVol)(?<!\bChap)(?<!\bchap)(?<!\bCf)(?<!\bsec)(?<!\besp)(?<!\bcol)(?<!\bart)(?<!\bvs)(?<!\bLiterally)(?<!\bep)(?<!\b[b-z])(?<!\.[a-z])\.(?= (?!it\b|i\.e|oo|co\b|es\b|tha\b|c\b|a\b(?! [a-z]))[a-z])', ''),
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


def close_quotes(text, pairs):
    """A closing double quote read as a single one just before a note marker, where a double quote is open."""
    out = []
    for para in text.split('\n\n'):
        def fix(m, para=para):
            before = para[:m.start()]
            lo = max(before.rfind('“'), before.rfind('‘'))
            if lo >= 0 and before[lo] == '“' and '”' not in before[lo:]:
                pairs.append(['’[^', '”[^'])
                return '”['
            return m.group(0)
        out.append(para if para.startswith('[^') else re.sub(r'’\[(?=\^\d+\])', fix, para))
    return '\n\n'.join(out)


def repair(text, manual):
    pairs = []
    for a, b in manual:
        if a not in text:
            raise SystemExit('manual fix not found: %r' % a)
        text = text.replace(a, b)
        pairs.append([a, b])
    for pat, rep in RULES:
        for m in list(re.finditer(pat, text, re.M)):
            pairs.append([m.group(0), m.expand(rep)])
        text = re.sub(pat, rep, text, flags=re.M)
    text = close_quotes(text, pairs)
    return text, pairs


def main():
    rawdir, outdir, fixes_path, manual_path = sys.argv[1:5]
    manual = json.load(open(manual_path)) if os.path.exists(manual_path) else {}
    fixes = json.load(open(fixes_path))
    used = set()
    for f in sorted(os.listdir(rawdir)):
        if not re.match(r'\d\d-.*\.md$', f) or f == 'printed':
            continue
        text = open(os.path.join(rawdir, f)).read()
        text, pairs = repair(text, manual.get(f, []))
        text = wordfix(text, pairs, manual.get('*', []), used)
        # exact pairs for what is left once the rules have run (specks beside a dash, a lost paragraph break)
        for a, b in manual.get('late', {}).get(f, []):
            if a not in text:
                raise SystemExit('late fix not found: %r' % a)
            text = text.replace(a, b)
            pairs.append([a, b])
        # misspellings printed in the book itself, corrected on the owner's instruction; logged apart from the OCR repairs
        printed = []
        text = wordfix(text, printed, manual.get('printed', {}).get('*', []), used)
        # printed misprints in one file (e.g. a section misnumbered), as exact text
        for a, b in manual.get('printed', {}).get(f, []):
            if a not in text:
                raise SystemExit('printed fix not found: %r' % a)
            text = text.replace(a, b)
            printed.append([a, b])
        if printed:
            seen = {}
            for a, b in printed:
                seen[(a, b)] = seen.get((a, b), 0) + 1
            fixes['on-arabism' + '/' + f + ' (printed misspellings)'] = [[a, b] if n == 1 else [a, b, n] for (a, b), n in seen.items()]
        write_record(os.path.join(outdir, f), text)
        # collapse identical mechanical repairs into one entry with a count
        seen = {}
        for a, b in pairs:
            seen.setdefault((a, b), 0)
            seen[(a, b)] += 1
        fixes['on-arabism' + '/' + f] = [[a, b] if n == 1 else [a, b, n] for (a, b), n in seen.items()]
        print(f, len(pairs), 'repairs')
    unused = [a for a, _ in manual.get('*', []) + manual.get('printed', {}).get('*', []) if a not in used]
    if unused:
        raise SystemExit('word fixes not found: %r' % unused)
    json.dump(fixes, open(fixes_path, 'w'), ensure_ascii=False, indent=1)


if __name__ == '__main__':
    main()
