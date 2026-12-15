"""Apply fixes.py to normal.md and write the chapter files and book.json into the repository.
Usage: python3 build.py /path/to/IFO   (run in the folder holding normal.md)"""
import json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import fixes
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import write_record
R = sys.argv[1]; SLUG = 'islam-and-the-problem-of-israel'
t = open('normal.md').read()
log = []
for old, new, kind in fixes.FIX:
    assert t.count(old) == 1, old
    t = t.replace(old, new); log.append([kind, old, new])
for old, new, kind in fixes.ALL:
    n = t.count(old); assert n >= 1, old
    t = t.replace(old, new); log += [[kind, old, new]] * n
# Chapters: slugs of the chapters already on the site are kept.
META = {
 'I': ('the-three-cornered-nature-of-the-problem', 'The Three-Cornered Nature of the Problem'),
 'II': ('apercu-of-jewish-history-in-the-christian-west-prior-to-the-emancipation', 'Aperçu of Jewish History in the Christian West Prior to the Emancipation'),
 'III': ('the-emancipation-and-its-aftermath', 'The Emancipation and Its Aftermath'),
 'IV': ('the-romantic-relapse-of-europe', 'The Romantic Relapse of Europe'),
 'V': ('zionism-the-european-jews-counsel-of-despair', 'Zionism: The European Jew’s Counsel of Despair'),
 'VI': ('jewish-universalism-and-ethnocentrism', 'Jewish Universalism and Ethnocentrism'),
 'VII': ('zionism-as-religion', 'Zionism as Religion'),
 'VIII': ('zionism-as-politics', 'Zionism as Politics'),
 'IX': ('islam-and-judaism', 'Islam and Judaism'),
 'X': ('islam-and-zionism', 'Islam and Zionism'),
}
parts = re.split(r'(?m)^=== CHAPTER (\S+) \| .*? \| (\d+)$', t)
book = {"book": SLUG, "title": "Islam and the Problem of Israel",
        "_note": "Isma'il Raji al-Faruqi, Islam and the Problem of Israel (London: Islamic Council of Europe, 1980), from the scan of the 2003 edition (Kuala Lumpur: The Other Press) at the Internet Archive. Order and titles follow its table of contents; pdf_page is the page of that scan where each chapter starts (book page = pdf_page - 10). The index is not reproduced. Transliteration marks lost in the scan's text are not restored; ‘ayn and hamza are kept as ‘ and ’.",
        "chapters": []}
bd = f'{R}/content/books/{SLUG}'; os.makedirs(bd, exist_ok=True)
for n, i in enumerate(range(1, len(parts), 3), 1):
    num, page, body = parts[i], int(parts[i + 1]), parts[i + 2]
    slug, title = META[num]
    body = re.sub(r'(?m)^<\d+> ', '', body).strip()
    write_record(f'{bd}/{n:02d}-{slug}.json', body + '\n', 'markdown')
    book['chapters'].append({"slug": slug, "title": title, "label": f"Chapter {num}", "pdf_page": page})
json.dump(book, open(f'{bd}/book.json', 'w'), ensure_ascii=False, indent=1); open(f'{bd}/book.json', 'a').write('\n')
json.dump(log, open('fixed_log.json', 'w'), ensure_ascii=False, indent=0)
print(len(book['chapters']), 'chapters,', len(log), 'repairs')
