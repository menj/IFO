"""Build content/seed.json from a WordPress SQL dump (posts, pages, guest-author meta) plus a media list."""
import sys, json, datetime, collections
import os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sqlposts_lib import tuples
# Usage: python3 make_seed.py DUMP.sql OUT/seed.json MEDIA.json [TABLE_PREFIX]
# seed_overrides.json (next to this script) supplies categories, assignments,
# slug renames and books.
src=sys.argv[1]; out=sys.argv[2]; media_json=sys.argv[3]; prefix=sys.argv[4] if len(sys.argv)>4 else '70MO0f179F_'
d=open(src,encoding='utf-8',errors='replace').read()
P=tuples(d,prefix+'posts'); M=tuples(d,prefix+'postmeta')
meta=collections.defaultdict(dict)
for m in M: meta[m['post_id']][m['meta_key']]=m['meta_value']
keep_meta=['BS_author_type','BS_guest_author_name','BS_guest_author_url','BS_guest_author_description']
items={'page':[],'post':[]}
for p in sorted(P,key=lambda x:(x['post_date'],int(x['ID']))):
    if p['post_type'] not in items or p['post_status']!='publish': continue
    mm={k:meta[p['ID']][k] for k in keep_meta if meta[p['ID']].get(k,'')}
    e={'slug':p['post_name'],'title':p['post_title'],'date':p['post_date'],'date_gmt':p['post_date_gmt'],'modified':p['post_modified'],
       'excerpt':p['post_excerpt'],'comment_status':p['comment_status'],'content':p['post_content'].replace('\r\n','\n')}
    if p['post_type']=='page': e['menu_order']=int(p['menu_order'])
    else: e['categories']=[]; e['tags']=[]
    if mm: e['meta']=mm
    items[p['post_type']].append(e)
media=json.load(open(media_json,encoding='utf-8'))
feat={}
for m in media:
    for slug in m.pop('featured_for'): feat[slug]=m['file']
for e in items['post']+items['page']:
    if e['slug'] in feat: e['featured']=feat[e['slug']]
import re, html
ov=json.load(open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'seed_overrides.json'),encoding='utf-8'))
by_slug={e['slug']:e for e in items['post']}
for cat,slugs in ov.get('assign',{}).items():
    for sl in slugs:
        if sl in by_slug: by_slug[sl]['categories']=[cat]
        else: print('WARN assign: no post', sl)
books=[]
used=set()
for b in ov.get('books',[]):
    book={k:v for k,v in b.items() if k!='chapters'}
    book.setdefault('content',''); book['chapters']=[]
    if 'file' in b:
        book['content']=open(os.path.join(os.path.dirname(os.path.abspath(__file__)),b['file']),encoding='utf-8').read()
        book.pop('file',None)
    for ch in b['chapters']:
        if 'file' in ch and 'from' in ch:
            src=by_slug.get(ch['from'])
            if not src: print('WARN book: no post', ch['from']); continue
            used.add(ch['from'])
            title=re.sub(r'^Islam and the Problem of Israel:\s*','',html.unescape(src['title'])).strip()
            slug=ch.get('slug') or re.sub(r'[^a-z0-9]+','-',title.lower()).strip('-')
            c={'slug':slug,'title':ch.get('title',title),'label':ch.get('label',''),'content':open(os.path.join(os.path.dirname(os.path.abspath(__file__)),ch['file']),encoding='utf-8').read(),
               'excerpt':src['excerpt'],'date':src['date'],'date_gmt':src['date_gmt'],'modified':src['modified'],'comment_status':src['comment_status'],'old_slugs':[src['slug']] if src['slug']!=slug else []}
            for k in ('featured','meta'):
                if k in src: c[k]=src[k]
            for k in ('featured','tags'):
                if k in ch: c[k]=ch[k]
            book['chapters'].append(c); continue
        if 'file' in ch:
            here=os.path.dirname(os.path.abspath(__file__))
            c={'slug':ch['slug'],'title':ch['title'],'label':ch.get('label',''),'content':open(os.path.join(here,ch['file']),encoding='utf-8').read(),
               'excerpt':ch.get('excerpt',''),'date':ch.get('date',''),'comment_status':'closed','old_slugs':ch.get('old_slugs',[])}
            for k in ('featured','tags','meta'):
                if k in ch: c[k]=ch[k]
            book['chapters'].append(c); continue
        src=by_slug.get(ch['from'])
        if not src: print('WARN book: no post', ch['from']); continue
        used.add(ch['from'])
        title=re.sub(r'^Islam and the Problem of Israel:\s*','',html.unescape(src['title'])).strip()
        slug=ch.get('slug') or re.sub(r'[^a-z0-9]+','-',title.lower().replace("'",'').replace('’','')).strip('-')
        c={'slug':slug,'title':ch.get('title',title),'label':ch.get('label',''),'content':src['content'],'excerpt':src['excerpt'],'date':src['date'],'date_gmt':src['date_gmt'],'modified':src['modified'],'comment_status':src['comment_status'],'old_slugs':[src['slug']] if src['slug']!=slug else []}
        for k in ('featured','meta'):
            if k in src: c[k]=src[k]
        book['chapters'].append(c)
    books.append(book)
items['post']=[e for e in items['post'] if e['slug'] not in used]
for e in items['post']:
    new=ov.get('rename',{}).get(e['slug'])
    if new: e['old_slugs']=[e['slug']]; e['slug']=new
here=os.path.dirname(os.path.abspath(__file__))
for a in ov.get('posts_add',[]):
    e={'slug':a['slug'],'title':a['title'],'date':a.get('date',''),'excerpt':a.get('excerpt',''),'comment_status':'closed',
       'content':open(os.path.join(here,a['file']),encoding='utf-8').read(),'categories':a.get('categories',[]),'tags':a.get('tags',[])}
    if 'featured' in a: e['featured']=a['featured']
    if 'meta' in a: e['meta']=a['meta']
    items['post'].append(e)
for slug,r in ov.get('pages_replace',{}).items():
    pg=[e for e in items['page'] if e['slug']==slug]
    if not pg: print('WARN pages_replace: no page', slug); continue
    pg[0]['content']=open(os.path.join(here,r['file']),encoding='utf-8').read()
    if 'title' in r: pg[0]['title']=r['title']
    if r.get('refresh_modified'): pg[0].pop('modified',None)
missing=[e['slug'] for e in items['post'] if not e.get('categories')]
if missing: print('WARN uncategorised:', missing)
seed={'$schema':'ifo-seed/1','source':'ismailfa_site SQL dump (latest post %s)'%max(x['date'] for x in items['post'])[:10],
      'generated':datetime.date.today().isoformat(),
      'categories':ov['categories'],
      'media':media,'pages':items['page'],'posts':items['post'],'books':books}
json.dump(seed,open(out,'w',encoding='utf-8'),ensure_ascii=False,indent=1)
print(len(items['page']),'pages',len(items['post']),'posts',len(books),'books',sum(len(b['chapters']) for b in books),'chapters', sum(1 for x in items['post'] if 'meta' in x),'with guest author')
print(collections.Counter(x['meta'].get('BS_guest_author_name') for x in items['post'] if 'meta' in x))
