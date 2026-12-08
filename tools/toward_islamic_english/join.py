"""join.py FIRST LAST > out: join OCR pages into paragraphs (indent = new paragraph), dropping page numbers."""
import sys,re,subprocess
sys.path.insert(0,'.'); from lines import lines
pars=[]; cur=None
hy=[]
for p in range(int(sys.argv[1]),int(sys.argv[2])+1):
    L=[l for l in lines(p) if not re.fullmatch(r'\d{1,3}',l[0].strip())]
    if not L: continue
    margin=sorted(l[1] for l in L)[len(L)//4]
    for t,x,y,x2,c in L:
        new = x>margin+40 or cur is None
        if new:
            if cur: pars.append(cur)
            cur=f'<{p}> '+t
        else:
            if cur.endswith('-') and not cur.endswith('--'):
                a=cur.rsplit(' ',1)[-1][:-1]; b=t.split(' ',1)[0]
                hy.append(a+b); cur=cur[:-1]+'\x00'+t
            else: cur+=' '+t
pars.append(cur)
words=set(re.sub(r'[^A-Za-z]','',w) for w in hy)
bad=set(subprocess.run(['hunspell','-d','en_US','-l'],input='\n'.join(words),capture_output=True,text=True).stdout.split())
def fix(m):
    a,b=m.group(1),m.group(2); w=re.sub(r'[^A-Za-z]','',a+b)
    return a+b if w not in bad else a+'-'+b
out=[re.sub(r'(\S+)\x00(\S+)',fix,x).replace('\x00',' ') for x in pars]
print('\n\n'.join(out))
