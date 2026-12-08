"""Apply the repairs to the joined OCR readings and write the chapter files.
Usage: python3 build.py /path/to/IFO"""
import re, sys, json, importlib.util, os
R = sys.argv[1]; HERE = os.path.dirname(os.path.abspath(__file__))
SRC = f'{R}/tools/sources/toward-islamic-english'; OUT = f'{R}/content/books/toward-islamic-english'
def load(n):
    sp = importlib.util.spec_from_file_location(n, f'{HERE}/{n}.py'); m = importlib.util.module_from_spec(sp); sp.loader.exec_module(m); return m
JOBS = [('01-what-is-islamic-english.md', 'fixes_essay'), ('03-general-rules.md', 'fixes_rules')]
log = {}
# Chapter II is set by hand as HTML from the scan (tables and inline Arabic); its raw OCR is kept in
# tools/sources/toward-islamic-english/02-the-needed-rectification-in-transliteration.txt.
C2 = 'toward-islamic-english/02-the-needed-rectification-in-transliteration.html'
log[C2] = [['Arabic letters, vowel signs and words misread by the OCR', 'transcribed from the scan'],
    ['non-phoñetical', 'non-phonetical'], ['those who.', 'those who'], ["al Qur'àn al Karm", 'al Qur’ān al Karīm'],
    ['Qur’änic', 'Qur’ānic'], ['(iman)', '(īmān)'], ['$, sh', 's, sh'], ['d, t, z, 1, n}', 'd, t, z, l, n)'],
    ['partiĉle. “This rule', 'particle. This rule'], ['separateď', 'separated'], ['kamzah', 'hamzah'],
    ['qat .', 'qaṭ‘'], ['marbūtah', 'marbūṭah'], ['kan, hun', 'han, hun'], ['maqşūrah', 'maqṣūrah'],
    ['théir', 'their'], ['Shīf, Suùdī, “bbāsī', 'Shī‘ī, Su‘ūdī, ‘Abbāsī'], ['Shıʻite', 'Shi‘ite'],
    ['‘ine prepositions', 'The prepositions'], ['Ismāñ, Ishþāq', 'Ismā‘īl, Isḥāq'], ['waşl', 'waṣl']]
log[C2 + ' (printed misspellings)'] = [['Finial', 'Final'], ['dipthongs', 'diphthongs'], ['whould', 'should'], ['tabwīn', 'tanwīn']]
for name, mod in JOBS:
    t = open(f'{SRC}/{name}').read()
    for old, new, kind in load(mod).FIX:
        c = t.count(old)
        if c != 1: sys.exit(f'{name}: {c} matches for {old[:70]!r}')
        t = t.replace(old, new)
        if kind in ('ocr', 'printed') and old != new:
            log.setdefault(f'toward-islamic-english/{name}' + (' (printed misspellings)' if kind == 'printed' else ''), []).append([re.sub(r'\s+', ' ', old), re.sub(r'\s+', ' ', new)])
    t = re.sub(r'(?m)^<\d+> ', '', t).strip() + '\n'
    os.makedirs(OUT, exist_ok=True); open(f'{OUT}/{name}', 'w').write(t)
fx = json.load(open(f'{R}/tools/sources/fixes.json'))
for k in [k for k in fx if k.startswith('toward-islamic-english/')]: del fx[k]
fx.update(log)
json.dump(fx, open(f'{R}/tools/sources/fixes.json', 'w'), ensure_ascii=False, indent=1); open(f'{R}/tools/sources/fixes.json', 'a').write('\n')
print('ok', {k: len(v) for k, v in log.items()})
