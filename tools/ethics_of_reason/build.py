import json,re,sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from json_chapters import write_record
SLUG='the-ethics-of-reason-and-the-ethics-of-life'
R=sys.argv[1]  # path to the IFO repository
d=json.load(open('fixed.json')); ps=d['body'].split('\n\n'); notes=d['notes']
# rejoin paragraphs split by a page break
out=[]
for p in ps:
    if out and not out[-1].startswith('>') and not p.startswith('>') and not re.search(r'[.?!"”:)\]…;—-]\s*\**$',out[-1]) and re.match(r'[a-z]',p):
        out[-1]+=' '+p
    else: out.append(p)
ps=out
i_abbr=next(i for i,p in enumerate(ps) if p.startswith('**List of abbreviations**'))
i_text=next(i for i,p in enumerate(ps) if p.startswith('What ought I to do?'))
i_life=next(i for i,p in enumerate(ps) if p.startswith('The ethics which directs such criticism to Kant'))
abbr=ps[i_abbr+1:i_text]
chs=[('list-of-abbreviations','List of Abbreviations',2,abbr),
     ('the-ethics-of-reason','The Ethics of Reason: Kantian Ethics',3,ps[i_text:i_life]),
     ('the-ethics-of-life','The Ethics of Life: Nietzschean Ethics',53,ps[i_life:])]
book={"book":SLUG,"title":"The Ethics of Reason and the Ethics of Life",
 "_note":"Isma'il Raji al Faruqi's M.A. thesis in philosophy, Indiana University, May 1949, from a retyped copy of the typescript (PDF). The typescript has no section headings: it runs from the list of abbreviations straight through its argument, first on Kant and then on Nietzsche. The text is divided here where the discussion of Kant ends, and the two parts are named from the thesis's own title and subtitle. pdf_page is the page of the PDF where each part starts. The footnotes are named after the PDF page they stand on ([^p33-1]); the notes the typescript numbers through its opening pages keep their numbers.",
 "chapters":[]}
import os
bd=f'{R}/content/books/{SLUG}'; os.makedirs(bd,exist_ok=True)
for n,(slug,title,pg,paras) in enumerate(chs,1):
    text='\n\n'.join(paras)
    used=[]
    for m in re.findall(r'\[\^([^\]]+)\]',text):
        if m not in used: used.append(m)
    if used: text+='\n\n'+'\n'.join(f'[^{u}]: {notes[u]}' for u in used)
    write_record(f'{bd}/{n:02d}-{slug}.json', text.strip()+'\n', 'markdown')
    book['chapters'].append({"slug":slug,"title":title,"pdf_page":pg})
json.dump(book,open(f'{bd}/book.json','w'),ensure_ascii=False,indent=1); open(f'{bd}/book.json','a').write('\n')
print([ (c[0],len(c[3])) for c in chs])
