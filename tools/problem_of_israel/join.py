"""Pages 11-124 of the scan (book pages 1-114) into chapters of paragraphs, unrepaired, to joined.md.

Each chapter starts with a line '=== CHAPTER <roman> | <title> | <pdf page>'. Paragraphs start with the
PDF page they begin on ('<52> '). Section headings ('A. ...', '1. ...') become '## ' and '### ' lines.
Footnotes at the foot of a page (smaller, closer lines after a gap) become [^pN-1] definitions."""
import json, re, collections
d = json.load(open('pages.json'))
FIRST, LAST = 11, 124
chapters = []
# running heads (book title on left pages, chapter title on right pages), compared without spaces or marks
HEADS = ['problemof', 'islamandzionism', 'islamandjudaism', 'zionismaspolitics', 'zionismasreligion', 'universalismandethno',
         'counselofdespair', 'emancipationandits', 'threecornered', 'apercuofjewish', 'romanticrelapse']
for pg in d[FIRST - 1:LAST]:
    p = pg['page']; L = [l for l in pg['lines'] if l['text'].strip()]
    if not L: continue
    # running head: the first line, above the text, holding the page number or title
    if 'CHAPTER' not in L[0]['text'] and any(h in re.sub(r'[^a-z]', '', L[0]['text'].lower()) for h in HEADS):
        L = L[1:]
    base = collections.Counter(round(l['x0']) for l in L).most_common(1)[0][0]
    # footnote block
    notes = []
    for j in range(len(L) - 1, 0, -1):
        if L[j]['top'] - L[j - 1]['top'] > 13.5:
            blk = L[j:]
            if all(l['size'] < 10 for l in blk) and len(blk) < 12 and blk[0]['top'] > 300 and len(L) - j < len(L) / 2:
                notes = blk; L = L[:j]
            break
    if 'CHAPTER' in L[0]['text']:
        num = L[0]['text'].split()[-1]
        j = 1; title = []
        while j < len(L) and not re.match(r'[A-H]\. ', L[j]['text']) and round(L[j]['x0']) > base + 15:
            title.append(L[j]['text']); j += 1
        chapters.append({'num': num, 'title': ' '.join(title), 'page': p, 'paras': []})
        L = L[j:]
    ch = chapters[-1]; paras = ch['paras']
    prev_top = None
    for l in L:
        t = l['text']; x = round(l['x0']); gap = (l['top'] - prev_top) if prev_top is not None else 0
        prev_top = l['top']
        if re.match(r'^[A-K]\. \S', t) and (gap > 15 or gap == 0) and len(t) < 75:
            paras.append({'kind': 'h2', 'text': t, 'page': p}); continue
        if re.match(r'^\d\. \S', t) and len(t) < 75 and (gap > 15 or gap == 0) and l['x1'] < 290:
            paras.append({'kind': 'h3', 'text': t, 'page': p}); continue
        newpara = x > base + 5 or not paras or paras[-1]['kind'] != 'p' or gap > 16
        if newpara:
            paras.append({'kind': 'p', 'text': t, 'page': p})
        else:
            q = paras[-1]
            if re.search(r'[A-Za-z]-$', q['text']):
                q['text'] = q['text'][:-1] + '\u00ad' + t   # decided below
            else:
                q['text'] += ' ' + t
    if notes:
        paras.append({'kind': 'note', 'text': ' '.join(l['text'] for l in notes), 'page': p})
# Line-end hyphens: keep the hyphen of a compound (non-Muslim, self-imposed), join a word broken in two.
import subprocess
pairs = set()
for ch in chapters:
    for q in ch['paras']:
        pairs.update(re.findall(r"([A-Za-z]+)\u00ad([A-Za-z]+)", q['text']))
words = sorted({l + r for l, r in pairs} | {w for p in pairs for w in p})
bad = set(subprocess.run(['hunspell', '-d', 'en_GB,en_US', '-l'], input='\n'.join(words), capture_output=True, text=True).stdout.split())
KEEP = {'self', 'anti', 'non', 'half', 'counter', 'world', 'co', 'neo', 'semi', 'ultra', 'quasi'}
def dehyph(m):
    l, r = m.group(1), m.group(2)
    if r[0].isupper() or l.lower() in KEEP:
        return l + '-' + r
    if (l + r) in bad and l not in bad and r not in bad and len(l) > 2 and len(r) > 2:
        return l + '-' + r
    return l + r
for ch in chapters:
    for q in ch['paras']:
        q['text'] = re.sub(r"([A-Za-z]+)\u00ad([A-Za-z]+)", dehyph, q['text']).replace('\u00ad', '')
out = []
for ch in chapters:
    out.append(f"=== CHAPTER {ch['num']} | {ch['title']} | {ch['page']}")
    for q in ch['paras']:
        pre = {'h2': '## ', 'h3': '### ', 'p': '', 'note': f"[^p{q['page']}-1]: "}[q['kind']]
        out.append(f"<{q['page']}> {pre}{q['text']}")
open('joined.md', 'w').write('\n\n'.join(out) + '\n')
