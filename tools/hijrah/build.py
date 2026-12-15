"""Write the chapter files of The Hijrah from the joined text.

    python3 build.py JOINED.md /path/to/IFO

Applies the repairs in fixes.py (each must match exactly once, those in
ALL wherever they occur), sets the headings (HEADS: the run-in headings of
the book become headings of their own), turns the note numbers into
[^n] markers, adds the notes (notes.md, read from the scan's pages 82-85)
to the chapter that refers to them, and writes the three chapter files
and book.json into content/books/the-hijrah/. The applied repairs are
saved beside the joined text as fixed.json for fixlog.py."""
import json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from fixes import FIX, ALL
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import write_record

BOOK = 'the-hijrah'
HERE = os.path.dirname(os.path.abspath(__file__))

# (text after the repairs, the same with its heading set apart)
HEADS = [
    ("<9> The “Hijrah” and its Celebration", "@@1 The “Hijrah” and its Celebration"),
    ("(SAAS). Iqamat al-Hijrah or its Vergegenwärtigung", "(SAAS).\n\n@@2 Iqāmat al-Hijrah or its Vergegenwärtigung"),
    ("It becomes a category of consciousness. A. SEEKING THE ISLAMIC STATE : DA‘WAH TO\n\n<15> MUSLIMS 1. The Essence of the Hijrah",
     "It becomes a category of consciousness.\n\n## A. SEEKING THE ISLAMIC STATE : DA‘WAH TO MUSLIMS\n\n### 1. The Essence of the Hijrah"),
    ("of the law.15 2. Islam and the State", "of the law.15\n\n### 2. Islam and the State"),
    ("<26> a Universalism. The Islamic", "#### a. Universalism\n\n<26> The Islamic"),
    ("<30> b. Sovereignty. National", "#### b. Sovereignty\n\n<30> National"),
    ("<35> c. Freedom. It is", "#### c. Freedom\n\n<35> It is"),
    ("<38> d. Comprehensiveness. The Islamic", "#### d. Comprehensiveness\n\n<38> The Islamic"),
    ("by means of education. 3. Planning for the Islamic State", "by means of education.\n\n### 3. Planning for the Islamic State"),
    ("<41> (a) Genesis through Agreement. The", "#### (a) Genesis through Agreement\n\n<41> The"),
    ("<42> (b) Building the State through Education. By", "#### (b) Building the State through Education\n\n<42> By"),
    ("<45> (1) Educating the Mind. First", "##### (1) Educating the Mind\n\n<45> First"),
    ("<46> (2) Reforming the Heart. The second", "##### (2) Reforming the Heart\n\n<46> The second"),
    ("<47> (3) Organizing the Arms (al-Arkan.) Minds", "##### (3) Organizing the Arms (al-Arkan)\n\n<47> Minds"),
    ("(Qur’an 22; 40; 47 : 7). 4. The Islamic State and you.", "(Qur’an 22; 40; 47 : 7).\n\n### 4. The Islamic State and You"),
    ("<50> (a) Muslim Failure. Muslims", "#### (a) Muslim Failure\n\n<50> Muslims"),
    ("<51> (b) The Crucial Need for Planning. There", "#### (b) The Crucial Need for Planning\n\n<51> There"),
    ("for the Islamic state is complete. B. SPREADING ISLAM : DA‘WAH TO NON-MUSLIMS", "for the Islamic state is complete.\n\n## B. SPREADING ISLAM : DA‘WAH TO NON-MUSLIMS"),
    ("<54> 1. The Marvel of the Spread of Islam.", "### 1. The Marvel of the Spread of Islam"),
    ("Muslim Hijrah or emigration. 2. The Spiritual Bankruptcy of the West", "Muslim Hijrah or emigration.\n\n### 2. The Spiritual Bankruptcy of the West"),
    ("<55> (a) In the Realm of Knowledge of Man and Nature. Exposure", "#### (a) In the Realm of Knowledge of Man and Nature\n\n<55> Exposure"),
    ("<58> (b) In the Realm of Religion. To", "#### (b) In the Realm of Religion\n\n<58> To"),
    ("education, government or business. 3. The Positive Appeal of Islam", "education, government or business.\n\n### 3. The Positive Appeal of Islam"),
    ("with its billion souls. 4. Muslim Hijrah or Emigration.", "with its billion souls.\n\n### 4. Muslim Hijrah or Emigration"),
    ("<63> (a) The New Muhajirun (Emigres). Muslims", "#### (a) The New Muhajirun (Emigres)\n\n<63> Muslims"),
    ("<65> (b) The Un-Islamic Emigre Mentality. Muslim", "#### (b) The Un-Islamic Emigre Mentality\n\n<65> Muslim"),
    ("<67> (c) The Terrible Price of Emigration. Viewed", "#### (c) The Terrible Price of Emigration\n\n<67> Viewed"),
    ("<68> (d) The Lost-Found Muhajirun: The Afro-Americans. 1f the", "#### (d) The Lost-Found Muhajirun: The Afro-Americans\n\n<68> If the"),
    ("<70> 5. The Meaning of Hijrah for the Contemporary muhajir.", "### 5. The Meaning of Hijrah for the Contemporary Muhajir"),
    ("<70> (a) The Muhajir’s Awakening through Fire. Allah", "#### (a) The Muhajir’s Awakening through Fire\n\n<70> Allah"),
    ("<74> (b) Da‘wah to Non-Muslims: The Only Justification Jor Hijrah. Whether", "#### (b) Da‘wah to Non-Muslims: The Only Justification for Hijrah\n\n<74> Whether"),
    ("<74> (1) The Temporary Student. No", "##### (1) The Temporary Student\n\n<74> No"),
    ("<77> (2) The Permanent Resident. As", "##### (2) The Permanent Resident\n\n<77> As"),
    ("<79> i\n\n<79> Igamat Al-Hijrah and World Order", "@@3 Iqāmat al-Hijrah and World Order"),
]

CHAPTERS = [
    ('the-hijrah-and-its-celebration', 'The “Hijrah” and its Celebration', 'I'),
    ('iqamat-al-hijrah-or-its-vergegenwartigung', 'Iqāmat al-Hijrah or its Vergegenwärtigung', 'II'),
    ('iqamat-al-hijrah-and-world-order', 'Iqāmat al-Hijrah and World Order', 'III'),
]
PDF_PAGE = [9, 14, 79]


def once(t, old, new, done):
    n = t.count(old)
    if n != 1:
        print(f'!! {n}x: {old[:70]!r}', file=sys.stderr)
        return t
    done.append((old, new))
    return t.replace(old, new)


def main():
    src, ifo = sys.argv[1], sys.argv[2]
    t = open(src).read()
    t = t[:t.index('<82> NOTES')].rstrip() + '\n'
    applied = []
    for old, new, kind in FIX:
        n = t.count(old)
        if n != 1:
            print(f'!! fix {n}x: {old[:70]!r}', file=sys.stderr)
            continue
        t = t.replace(old, new)
        applied.append([old, new, kind])
    for old, new, kind in ALL:
        n = t.count(old)
        if not n:
            print(f'!! all 0x: {old!r}', file=sys.stderr)
        t = t.replace(old, new)
        applied += [[old, new, kind]] * n
    # French spacing before ; ? ! (the print's house style) closed up.
    for m in re.findall(r'\S \s*[;?!]', t):
        pass
    n = len(re.findall(r'(?<=\S) +(?=[;?!])', t))
    t = re.sub(r'(?<=\S) +(?=[;?!])', '', t)
    applied.append(['space before ; ? !', 'closed up', f'format ({n})'])
    # The print's double quotes come out of the OCR as runs of two or three
    # single and double marks (‘‘ ’’ ““ ‘“‘ ...); each run becomes one “ or ”.
    def quote(m):
        before = t[m.start() - 1] if m.start() else ' '
        return '“' if before in ' \n(—' else '”'
    n = len(re.findall(r'[‘’“”]{2,}', t))
    t = re.sub(r'[‘’“”]{2,}', quote, t)
    applied.append(['runs of quote marks', '“ or ”', f'format ({n})'])
    # straight apostrophes from the PDF text layer; the print sets ’ throughout
    n = t.count("'")
    t = t.replace("'", '’')
    applied.append(["'", '’', f'format ({n})'])
    done = []
    for old, new in HEADS:
        t = once(t, old, new, done)
    # note markers, in order
    pos, notes = 0, {}
    for n in range(1, 32):
        m = re.compile(r'(?<=[A-Za-z.,;:”’)!?\]])' + str(n) + r'(?=[\s,.;:)]|$)').search(t, pos)
        if not m:
            print('!! note marker not found:', n, file=sys.stderr)
            continue
        t = t[:m.start()] + f'[^{n}]' + t[m.end():]
        pos = m.start()
    for line in open(os.path.join(HERE, 'notes.md')):
        m = re.match(r'\[\^(\d+)\]: ', line)
        if m:
            notes[int(m[1])] = line.strip()
    t = re.sub(r'<\d+> ?', '', t)
    parts = re.split(r'^@@(\d) .*$', t, flags=re.M)
    assert len(parts) == 7, len(parts)
    out = os.path.join(ifo, 'content', 'books', BOOK)
    os.makedirs(out, exist_ok=True)
    for i, (slug, title, label) in enumerate(CHAPTERS):
        body = parts[2 + 2 * i].strip()
        body = re.sub(r'\n{3,}', '\n\n', body)
        refs = [int(x) for x in re.findall(r'\[\^(\d+)\]', body)]
        if refs:
            body += '\n\n' + '\n'.join(notes[r] for r in refs)
        write_record(os.path.join(out, f'{i + 1:02d}-{slug}.json'), body + '\n', 'markdown')
    book = {
        'book': BOOK,
        'title': 'The Hijrah: The Necessity of Its Iqāmat or Vergegenwärtigung',
        '_note': "Isma'il R. al Faruqi, The Hijrah: The Necessity of Its Iqamat or Vergegenwartigung (Islamabad: National Hijra Council, 1405 A.H./1985 A.C.), from a scan of the first edition. pdf_page is the page of the PDF where each chapter starts. The book's endnotes are given at the end of the chapter that refers to them.",
        'chapters': [dict(slug=s, title=ti, label='Chapter ' + lb, pdf_page=pp)
                     for (s, ti, lb), pp in zip(CHAPTERS, PDF_PAGE)],
    }
    json.dump(book, open(os.path.join(out, 'book.json'), 'w'), ensure_ascii=False, indent=1)
    json.dump(applied, open(os.path.join(os.path.dirname(os.path.abspath(src)), 'fixed.json'), 'w'), ensure_ascii=False, indent=0)
    print(len(applied), 'repairs')


if __name__ == '__main__':
    main()
