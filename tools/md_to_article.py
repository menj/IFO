#!/usr/bin/env python3
"""Turn an edited article text into block markup.

Usage: python3 tools/md_to_article.py tools/sources/FILE.md tools/content/articles/SLUG.html

The edited text keeps a small part of Markdown, one block per paragraph,
blocks separated by blank lines:

  ##, ###, ####     headings
  *italic*  **bold**  [text](address)
  > text            quotation
  - text            bulleted list, one item to a line
  ~ text            note by the site (class "ifo-source-note")
  [^1]              note marker; "[^1]: text" at the end of the file is the note
                    (numbered from 1 without gaps; [^*] is an unnumbered note)
  Source: ...       printed after the notes

Arabic is wrapped in <span lang="ar" dir="rtl">. Anything unbalanced (an open
italic, a marker without its note) stops the run.
"""
import html
import re
import sys
from pathlib import Path

ARABIC = re.compile(r"[﴿؀-ۿ][؀-ۿ﴾﴿\s:]*[؀-ۿ﴾](?:\.$)?")


def emphasis(text):
    """Stars to <em>/<strong>; closes in the order opened."""
    out, open_tags = [], []
    for part in re.split(r"(\*{1,3})", text):
        if not re.fullmatch(r"\*{1,3}", part):
            out.append(part)
            continue
        stars = len(part)
        while stars:
            top = open_tags[-1] if open_tags else ""
            if top == "em" or (top == "strong" and stars >= 2):
                out.append(f"</{open_tags.pop()}>")
                stars -= 1 if top == "em" else 2
            else:
                tag = "strong" if stars >= 2 else "em"
                open_tags.append(tag)
                out.append(f"<{tag}>")
                stars -= 2 if tag == "strong" else 1
    if open_tags:
        raise SystemExit(f"Unclosed {open_tags}: {text[:120]}")
    return "".join(out)


def inline(text, seen):
    text = html.escape(text, quote=False)

    def marker(m):
        n = m.group(1)
        if n in seen:
            raise SystemExit(f"Note {n} is marked twice")
        seen.append(n)
        ident = "star" if n == "*" else n
        label = "\x01" if n == "*" else n
        return f'<sup class="ifo-fnref"><a href="#fn-{ident}" id="fnref-{ident}">{label}</a></sup>'

    text = re.sub(r"\[\^(\*|\d+)\]", marker, text)
    text = re.sub(r"\[([^\]]+)\]\((\S+?)\)", r'<a href="\2">\1</a>', text)
    text = emphasis(text).replace("\x01", "*")
    return ARABIC.sub(lambda m: f'<span lang="ar" dir="rtl">{m.group()}</span>', text)


def convert(source):
    blocks = [b.strip() for b in re.split(r"\n\s*\n", source) if b.strip()]
    body, tail, notes, seen = [], [], {}, []
    for block in blocks:
        if re.match(r"- ", block):
            items = "\n\n".join(
                f"<!-- wp:list-item -->\n<li>{inline(i, seen)}</li>\n<!-- /wp:list-item -->"
                for i in re.split(r"\n?^- ", block, flags=re.M)[1:]
            )
            body.append(f'<!-- wp:list -->\n<ul class="wp-block-list">{items}</ul>\n<!-- /wp:list -->')
            continue
        block = re.sub(r"\s*\n\s*", " ", block)
        note = re.match(r"\[\^(\*|\d+)\]:\s*(.*)", block)
        if note:
            if note.group(1) in notes:
                raise SystemExit(f"Note {note.group(1)} is given twice")
            notes[note.group(1)] = note.group(2)
            continue
        heading = re.match(r"(#{2,4}) (.*)", block)
        if heading:
            level = len(heading.group(1))
            attrs = "" if level == 2 else f' {{"level":{level}}}'
            body.append(
                f"<!-- wp:heading{attrs} -->\n"
                f'<h{level} class="wp-block-heading">{inline(heading.group(2), seen)}</h{level}>\n'
                "<!-- /wp:heading -->"
            )
        elif block.startswith("> "):
            body.append(
                '<!-- wp:quote -->\n<blockquote class="wp-block-quote"><!-- wp:paragraph -->\n'
                f"<p>{inline(block[2:], seen)}</p>\n"
                "<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->"
            )
        elif block.startswith("~ "):
            body.append(
                '<!-- wp:paragraph {"className":"ifo-source-note"} -->\n'
                f'<p class="ifo-source-note">{inline(block[2:], seen)}</p>\n<!-- /wp:paragraph -->'
            )
        else:
            target = tail if block.startswith("Source: ") else body
            target.append(f"<!-- wp:paragraph -->\n<p>{inline(block, seen)}</p>\n<!-- /wp:paragraph -->")

    if set(seen) != set(notes):
        raise SystemExit(f"Markers and notes differ: {set(seen) ^ set(notes)}")
    numbers = [n for n in seen if n != "*"]
    if numbers != [str(i + 1) for i in range(len(numbers))]:
        raise SystemExit(f"Notes out of order: {numbers}")
    if notes:
        back = '<a href="#fnref-{0}" aria-label="Back to the text">↩</a>'
        body.append(
            '<!-- wp:heading {"level":2,"className":"ifo-footnotes-title"} -->\n'
            '<h2 class="wp-block-heading ifo-footnotes-title">Notes</h2>\n<!-- /wp:heading -->'
        )
        if "*" in notes:
            body.append(
                f'<!-- wp:paragraph -->\n<p id="fn-star">* {inline(notes["*"], [])} {back.format("star")}</p>\n'
                "<!-- /wp:paragraph -->"
            )
        if numbers:
            items = "\n\n".join(
                f'<!-- wp:list-item -->\n<li id="fn-{n}">{inline(notes[n], [])} {back.format(n)}</li>\n<!-- /wp:list-item -->'
                for n in numbers
            )
            body.append(
                '<!-- wp:list {"ordered":true,"className":"ifo-footnotes"} -->\n'
                f'<ol class="wp-block-list ifo-footnotes">\n{items}\n</ol>\n<!-- /wp:list -->'
            )
    return "\n\n".join(body + tail) + "\n"


if __name__ == "__main__":
    if len(sys.argv) != 3:
        raise SystemExit(__doc__)
    Path(sys.argv[2]).write_text(convert(Path(sys.argv[1]).read_text(encoding="utf-8")), encoding="utf-8")
