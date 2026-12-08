import re, json, importlib.util, sys, os
HERE = os.path.dirname(os.path.abspath(__file__))
def load(n):
    sp=importlib.util.spec_from_file_location(n, os.path.join(HERE, n+'.py')); m=importlib.util.module_from_spec(sp); sp.loader.exec_module(m); return m
raw=open('joined.md').read()
body,notes=raw.split('=== NOTES',1)
body=re.sub(r'(?m)^<\d+> ','',body).strip()
notes=notes.strip()
log=[]; fail=[]
EXTRA_NOTES={"p30-1":"Schopenhauer: Basis of Morality, p. 52.","p41-1":"Grundlegung: p.50",
 "p41-2":"Quoted in Nietzsche's Will to Power: II p.168","p41-3":"Grundlegung: p. 67","p52-1":"Nietzsche: Antichrist paragraph 11."}
for i in range(1,12):
    m=load(f'fixes{i}')
    for old,new,cat in m.FIX:
        c=body.count(old)
        if c!=1: fail.append((i,c,old[:90])); continue
        body=body.replace(old,new); 
        if old!=new: log.append((cat,old,new))
    for old,new,cat in getattr(m,'NOTEFIX',[]):
        c=notes.count(old)
        if c!=1: fail.append((i,'note',c,old[:90])); continue
        notes=notes.replace(old,new); log.append((cat,old,new))
    EXTRA_NOTES.update(getattr(m,'NOTES',{}))
# notes dict
nd={}
for ln in notes.splitlines():
    mm=re.match(r'\[\^([^\]]+)\]: (.*)',ln)
    if mm: nd[mm.group(1)]=mm.group(2)
nd.update(EXTRA_NOTES)
def tidy(t):
    t=re.sub(r'\* ([:,.;])',r'*\1',t)
    t=re.sub(r'(\S) +([,;:.?!])(?=\s|$)',lambda m: m.group(1)+m.group(2) if not m.group(1).endswith('.') else m.group(0),t)
    t=re.sub(r'[ \t]{2,}(?!\n)',' ',t)
    return t
body=tidy(body)
nd={k:tidy(v) for k,v in nd.items()}
used=re.findall(r'\[\^([^\]]+)\]',body)
missing=[u for u in used if u not in nd]; unused=[k for k in nd if k not in used]
json.dump({'body':body,'notes':nd,'log':log},open('fixed.json','w'),ensure_ascii=False,indent=1)
print('fixes applied',len(log),'fail',len(fail)); [print(' ',f) for f in fail]
print('missing notes',missing); print('unused notes',unused)
