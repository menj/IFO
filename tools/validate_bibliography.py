"""Validate the bibliography's reconciliation, source coverage and seed."""
from collections import Counter
from hashlib import sha1
from html.parser import HTMLParser
import json
from pathlib import Path

root = Path(__file__).resolve().parent.parent
archive = root / "tools/sources/bibliography"
source = (archive / "supplied-2026-12-15.md").read_text(encoding="utf-8")
record = json.loads((archive / "reconciliation.json").read_text(encoding="utf-8"))
legacy = (archive / "legacy-page.html").read_bytes()
html = (root / "tools/content/pages/bibliography.html").read_text(encoding="utf-8")
seed = json.loads((root / "content/seed.json").read_text(encoding="utf-8"))
page = next(p for p in seed["pages"] if p["slug"] == "bibliography")
overrides = json.loads((root / "tools/seed_overrides.json").read_text(encoding="utf-8"))
assert overrides["pages_replace"]["bibliography"]["file"] == "content/pages/bibliography.html"
assert overrides["pages_replace"]["bibliography"]["refresh_modified"] is True
assert page["content"] == html, "Seed content differs from the editorial source"
assert "modified" not in page, "The new content must not retain the obsolete modified date"
assert record["legacy_git_blob_sha"] == sha1(
    b"blob " + str(len(legacy)).encode() + b"\x00" + legacy
).hexdigest()
expected = [i for i, line in enumerate(source.splitlines(), 1) if line.startswith("- ")]
covered = [n for section in record["coverage"] for entry in section["source_lines"] for n in entry]
assert Counter(covered) == Counter(expected), "Source rows lost or repeated"
assert len(expected) == record["source_row_count"] == 137


class BibliographyParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.section = None
        self.headings = []
        self.counts = Counter()
        self.anchors = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "h2":
            self.section = attrs["id"]
            self.headings.append(self.section)
        elif tag == "li":
            self.counts[self.section] += 1
        elif tag == "a" and attrs.get("href", "").startswith("#"):
            self.anchors.append(attrs["href"][1:])


parser = BibliographyParser()
parser.feed(html)
ids = [section["id"] for section in record["coverage"]]
assert parser.headings == ["bibliography-contents"] + ids
assert parser.anchors == ids
assert parser.counts["bibliography-contents"] == len(ids)
for stats, section in zip(record["sections"], record["coverage"], strict=True):
    assert parser.counts[section["id"]] == stats["entries"] == len(section["source_lines"])
    assert stats["sourceRows"] == sum(len(row) for row in section["source_lines"])
assert sum(parser.counts[i] for i in ids) == 130
assert len(ids) == 13
print("Bibliography: 137 source rows, 130 grouped records, 13 categories; source and seed agree.")
