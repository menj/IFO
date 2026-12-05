"""Build content/seed.json from a WordPress SQL dump (posts, pages, guest-author meta) plus a media list."""
import sys, json, datetime, collections
import os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sqlposts_lib import tuples
# Usage: python3 make_seed.py DUMP.sql OUT/seed.json MEDIA.json [TABLE_PREFIX]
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
seed={'$schema':'ifo-seed/1','source':'ismailfa_site SQL dump (latest post %s)'%max(x['date'] for x in items['post'])[:10],
      'generated':datetime.date.today().isoformat(),
      'categories':[{'slug':'articles','name':'Articles'},{'slug':'books','name':'Books'},{'slug':'journal','name':'Journal'},{'slug':'obituary','name':'Obituary'},{'slug':'reviews','name':'Reviews'}],
      'media':media,'pages':items['page'],'posts':items['post']}
json.dump(seed,open(out,'w',encoding='utf-8'),ensure_ascii=False,indent=1)
print(len(items['page']),'pages',len(items['post']),'posts', sum(1 for x in items['post'] if 'meta' in x),'with guest author')
print(collections.Counter(x['meta'].get('BS_guest_author_name') for x in items['post'] if 'meta' in x))
