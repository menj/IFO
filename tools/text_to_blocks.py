"""Turn a chapter copied as plain text from the 2024 site into block markup.

Usage: python3 text_to_blocks.py IN.txt OUT.html [--skip N] [--stop TEXT]
- --skip N drops the first N lines (page chrome); --stop ends at the first line starting with TEXT.
- Repairs listed for IN.txt in sources/fixes.json are applied first.
- Roman-numeral lines such as "II Christianization of Scripture" become h2.
- A "Footnotes" section becomes a numbered list with links back to the markers (a digit
  right after closing punctuation, e.g. life".1) in the text.
- Bible references (Genesis 12, Rom. 4, Gal. 3) link to thebible.exposed.
- Lines like "A. Title" / "B. Title" become h2; "1. Title" (short, no full stop) become h3.
- Runs of lines that are not separated by a blank line and follow a line ending in ":" become a list.
- Qur'an references such as (15:9), 74:1 or (12:2; 20:113) link to corpus.quran.com.
- Garbled honorifics from copy-and-paste are restored.
"""
import re, sys, html

SAW = 'صلى الله عليه وسلم'
SWT = 'سبحانه وتعالى'

def fix_arabic(t):
    t = t.replace('(??? ???? ???? ????)', '(<span lang="ar" dir="rtl">' + SAW + '</span>)')
    t = t.replace('(?????? ??????)', '(<span lang="ar" dir="rtl">' + SWT + '</span>)')
    return t

def link_quran(t):
    def one(m):
        s, v = int(m.group(1)), int(m.group(2))
        if not (1 <= s <= 114 and 1 <= v <= 286):
            return m.group(0)
        return '<a href="https://corpus.quran.com/translation.jsp?chapter=%d&amp;verse=%d">%s</a>' % (s, v, m.group(0))
    # inside parentheses that hold only references, or after "Surah"
    def group(m):
        return '(' + re.sub(r'(\d{1,3}):(\d{1,3})', one, m.group(1)) + ')'
    t = re.sub(r'\(((?:\d{1,3}:\d{1,3}(?:;\s*)?)+)\)', group, t)
    t = re.sub(r'(?<=Surah )(\d{1,3}):(\d{1,3})', one, t)
    return t

BIBLE = 'https://thebible.exposed/bible/'
BOOKS = r'(?:Genesis|Exodus|Leviticus|Numbers|Deuteronomy|Isaiah|Jeremiah|Ezekiel|Hosea|Psalms?|Matthew|Mark|Luke|John|Acts|Romans|Rom\.|Galatians|Gal\.|Hebrews|Heb\.)'

def link_bible(t):
    return re.sub(r'\b(' + BOOKS + r' \d{1,3}(?::\d{1,3}(?:-\d{1,3})?)?)', lambda m: '<a href="%s">%s</a>' % (BIBLE, m.group(1)), t)

FOOTNOTES = []

def footnote_refs(t):
    if not FOOTNOTES:
        return t
    return re.sub(r'([”"’.,;])(\d{1,2})(?=\s|$)', lambda m: '%s<sup class="ifo-fnref"><a href="#fn-%s" id="fnref-%s">%s</a></sup>' % (m.group(1), m.group(2), m.group(2), m.group(2)) if int(m.group(2)) <= len(FOOTNOTES) else m.group(0), t)

def inline(t):
    return footnote_refs(link_bible(link_quran(fix_arabic(html.escape(t, quote=False)))))

def main():
    src, out = sys.argv[1], sys.argv[2]
    skip = int(sys.argv[sys.argv.index('--skip') + 1]) if '--skip' in sys.argv else 0
    raw = open(src, encoding='utf-8').read()
    import json, os
    fx = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'sources', 'fixes.json')
    for a, b in json.load(open(fx, encoding='utf-8')).get(os.path.basename(src), []):
        if a not in raw:
            sys.exit('fix not found in %s: %r' % (src, a[:60]))
        raw = raw.replace(a, b)
    lines = raw.split('\n')[skip:]
    stop = sys.argv[sys.argv.index('--stop') + 1] if '--stop' in sys.argv else None
    if stop:
        for k, l in enumerate(lines):
            if l.startswith(stop):
                lines = lines[:k]; break
    lines = [l for l in lines if not l.startswith('TAGS')]
    # footnotes
    if 'Footnotes' in [l.strip() for l in lines]:
        k = [l.strip() for l in lines].index('Footnotes')
        FOOTNOTES.extend(x.strip() for x in lines[k + 1:] if x.strip())
        lines = lines[:k]
    blocks, i, prev = [], 0, ''
    while i < len(lines):
        l = lines[i].strip()
        if not l:
            i += 1; continue
        if re.match(r'^(?:I|II|III|IV|V|VI|VII|VIII|IX|X)\s+[A-Z]', l) and len(l) < 90 and not l.endswith('.'):
            blocks.append('<!-- wp:heading -->\n<h2 class="wp-block-heading">%s</h2>\n<!-- /wp:heading -->' % inline(l)); prev = l; i += 1; continue
        if l.startswith('From CHAPTER ') or l.startswith('From Chapter '):
            blocks.append('<!-- wp:paragraph {"className":"ifo-source-note"} -->\n<p class="ifo-source-note"><em>%s</em></p>\n<!-- /wp:paragraph -->' % inline(l)); prev = l; i += 1; continue
        if re.match(r'^[A-Z]\.\s+\S', l) and len(l) < 90 and not l.endswith('.'):
            blocks.append('<!-- wp:heading -->\n<h2 class="wp-block-heading">%s</h2>\n<!-- /wp:heading -->' % inline(l)); prev = l; i += 1; continue
        if re.match(r'^\d+\.\s+\S', l) and len(l) < 90 and not l.endswith('.'):
            blocks.append('<!-- wp:heading {"level":3} -->\n<h3 class="wp-block-heading">%s</h3>\n<!-- /wp:heading -->' % inline(l)); prev = l; i += 1; continue
        if prev.endswith(':'):
            items = []
            while i < len(lines) and lines[i].strip() and len(items) < 20:
                items.append(lines[i].strip()); i += 1
                if i < len(lines) and not lines[i].strip():
                    break
            if len(items) > 1:
                # the last run-on line that does not read as a list item ends the list
                body = ''.join('<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->\n' % inline(x) for x in items[:-1])
                blocks.append('<!-- wp:list {"ordered":true} -->\n<ol class="wp-block-list">\n%s</ol>\n<!-- /wp:list -->' % body)
                blocks.append('<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->' % inline(items[-1]))
                prev = items[-1]; continue
            i -= len(items)
        blocks.append('<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->' % inline(l)); prev = l; i += 1
    if FOOTNOTES:
        items = ''.join('<!-- wp:list-item -->\n<li id="fn-%d">%s <a href="#fnref-%d" aria-label="Back to the text">↩</a></li>\n<!-- /wp:list-item -->\n' % (n + 1, link_bible(html.escape(f, quote=False)), n + 1) for n, f in enumerate(FOOTNOTES))
        blocks.append('<!-- wp:heading {"level":2,"className":"ifo-footnotes-title"} -->\n<h2 class="wp-block-heading ifo-footnotes-title">Notes</h2>\n<!-- /wp:heading -->')
        blocks.append('<!-- wp:list {"ordered":true,"className":"ifo-footnotes"} -->\n<ol class="wp-block-list ifo-footnotes">\n%s</ol>\n<!-- /wp:list -->' % items)
    open(out, 'w', encoding='utf-8').write('\n\n'.join(blocks) + '\n')
    print(len(blocks), 'blocks')

main()
