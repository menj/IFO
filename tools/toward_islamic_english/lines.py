"""lines.py PAGE... : print OCR lines with left x and indent flag, from tie/lt tsv."""
import csv,sys
T='/tmp/claude-0/s/954477507484/scratchpad/tie/lt'
def lines(p):
    cur={}
    for r in list(csv.reader(open(f'{T}/{p}.tsv'),delimiter='\t',quoting=csv.QUOTE_NONE))[1:]:
        if len(r)<12 or r[0]!='5' or not r[11].strip(): continue
        k=(r[2],r[3],r[4]); x,y,w,h=map(int,r[6:10]); c=cur.setdefault(k,[[],x,y,x+w,float(r[10])])
        c[0].append(r[11]); c[1]=min(c[1],x); c[3]=max(c[3],x+w); c[4]=min(c[4],float(r[10]))
    return sorted(([' '.join(v[0]),v[1],v[2],v[3],v[4]] for v in cur.values()),key=lambda l:l[2])
if __name__=='__main__':
    for p in sys.argv[1:]:
        L=lines(p)
        for t,x,y,x2,c in L: print(p,x,y,x2,int(c),t)
