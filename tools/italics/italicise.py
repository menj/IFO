#!/usr/bin/env python3
"""Italicise French, Latin and German words and phrases in the Markdown sources.

Only text outside existing *italics*, links and URLs is touched; the wording is
unchanged. Run: python3 tools/italics/italicise.py [--dry] PATH...
"""
import re, sys, pathlib
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import markdown_paths, read_text, write_text

from json_chapters import load_record, CHAPTER_NAME

PHRASES = r"""
creatio ex nihilo|ex nihilo|a priori|a posteriori|a fortiori|per se|sui generis|par excellence|
de jure|de facto|ad hoc|in toto|summum bonum|imago dei|status quo|ipso facto|prima facie|
sine qua non|bona fides|bona fide|modus vivendi|modus operandi|magnum opus|ex cathedra|
mutatis mutandis|ad infinitum|ad nauseam|ad hominem|reductio ad absurdum|deus ex machina|
tabula rasa|terra incognita|non sequitur|de novo|post hoc|ex post facto|in extenso|
raison d[’']être|coup d[’']état|fait accompli|tour de force|laissez-faire|carte blanche|
en masse|vis-à-vis|élan vital|élan|elan|
Weltanschauung|Lebensraum|Vergegenwärtigung|Heilsgeschichte|Sitz im Leben|Gestalt|
Zeitgeist|Volksgeist|Weltgeist|Aufklärung|Realpolitik|Kulturkampf|Kultur|Volk|
Der Judenstaat|Judenstaat|Neue (?:Freie )?Presse|Wissenschaft des Judenthums|Wissenschaft des Judentums|
Archives Israélites de France|Alliance Israélite Universelle|
Verein für Kultur und Wissenschaft (?:der|des) Juden(?:thums)?|
(?:Wissenschaftliche )?Zeitschrift für [A-ZÄÖÜa-zäöüß][\wäöüßÄÖÜ ]*?(?=[,.;:)\]]|$)|
Monatsschrift für [A-ZÄÖÜa-zäöüß][\wäöüßÄÖÜ ]*?(?=[,.;:)\]]|$)
"""
PAT = re.compile(r"(?<![\w*])(" + re.sub(r"\s*\n\s*", "", PHRASES).strip("|") + r")(?![\w*])", re.M)
SKIP = re.compile(r"(\[[^\]]*\]\([^)]*\)|https?://\S+|\[\^[^\]]*\]|<[^>]+>)")

def fix_plain(t):
    out = []
    for i, part in enumerate(SKIP.split(t)):
        out.append(part if i % 2 else PAT.sub(lambda m: "*" + m.group(1).rstrip() + "*" + m.group(1)[len(m.group(1).rstrip()):], part))
    return "".join(out)

def fix(text):
    # walk single-asterisk italics; leave ** bold markers as plain text
    res, buf, ital, i = [], [], False, 0
    while i < len(text):
        if text.startswith("**", i):
            buf.append("**"); i += 2; continue
        if text[i] == "*" and not (i > 0 and text[i-1] == "\\"):
            chunk = "".join(buf); buf = []
            res.append(chunk if ital else fix_plain(chunk)); res.append("*"); ital = not ital; i += 1; continue
        buf.append(text[i]); i += 1
    chunk = "".join(buf); res.append(chunk if ital else fix_plain(chunk))
    return "".join(res)

def main(args):
    dry = "--dry" in args
    files = []
    for a in (x for x in args if x != "--dry"):
        p = pathlib.Path(a)
        files += (sorted(p.rglob("*.md")) + sorted(p.rglob("*.txt")) + [x for x in sorted(p.rglob("*.json")) if CHAPTER_NAME.match(x.stem) and load_record(x)["format"] == "markdown"]) if p.is_dir() else [p]
    n = 0
    for f in files:
        lines = read_text(f).split("\n")
        new = [fix(l) for l in lines]
        for a, b in zip(lines, new):
            if a != b:
                n += 1
                if dry: print(f"{f}: {b[:0]}", re.findall(r"\*[^*]+\*", b)[:0] or "", sep="", end="")
        if new != lines and not dry:
            write_text(f, "\n".join(new))
    print(f"{n} lines changed")

if __name__ == "__main__":
    main(sys.argv[1:])
