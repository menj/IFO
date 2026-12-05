import sys, re, collections, json
def tuples(data, table):
    out=[]
    for m in re.finditer(r"INSERT INTO `%s` \(([^)]*)\) VALUES\s*"%re.escape(table), data):
        cols=[c.strip(' `') for c in m.group(1).split(',')]
        i=m.end(); n=len(data)
        while i<n:
            while data[i] in ' \n\r\t,': i+=1
            if data[i]!='(': break
            i+=1; row=[]; 
            while True:
                while data[i] in ' \n': i+=1
                if data[i]=="'":
                    i+=1; buf=[]
                    while True:
                        c=data[i]
                        if c=='\\': buf.append({'n':'\n','r':'\r','t':'\t','0':'\0'}.get(data[i+1],data[i+1])); i+=2; continue
                        if c=="'":
                            if data[i+1]=="'": buf.append("'"); i+=2; continue
                            i+=1; break
                        buf.append(c); i+=1
                    row.append(''.join(buf))
                else:
                    j=i
                    while data[j] not in ',)': j+=1
                    row.append(data[i:j].strip()); i=j
                while data[i] in ' \n': i+=1
                if data[i]==',': i+=1; continue
                if data[i]==')': i+=1; break
            out.append(dict(zip(cols,row)))
            while i<n and data[i] in ' \n\r\t': i+=1
            if i<n and data[i]==';': break
    return out
