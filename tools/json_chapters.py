#!/usr/bin/env python3
"""Canonical chapter JSON, lossless migration and release validation.

Markdown, plain text and HTML are editorial input formats only. Their exact
UTF-8 bytes are represented by the JSON content string without normalization.
"""
import argparse
import json
import re
import subprocess
from pathlib import Path

FORMATS = {".md": "markdown", ".markdown": "markdown", ".txt": "text",
           ".html": "html", ".htm": "html"}
CHAPTER_NAME = re.compile(r"^\d{2,}-.+$")


def load_record(path):
    path = Path(path)
    record = json.loads(path.read_bytes().decode("utf-8"))
    if (not isinstance(record, dict) or record.get("format") not in set(FORMATS.values())
            or not isinstance(record.get("content"), str) or not record["content"].strip()):
        raise ValueError(f"Invalid or empty JSON chapter: {path}")
    return record


def write_record(path, content, format=None):
    path = Path(path)
    format = format or FORMATS.get(path.suffix.lower())
    if format not in set(FORMATS.values()) or not isinstance(content, str) or not content.strip():
        raise ValueError(f"Invalid chapter: {path}")
    dest = path.with_suffix(".json")
    record = {"format": format, "content": content}
    payload = (json.dumps(record, ensure_ascii=False, indent=2) + "\n").encode("utf-8")
    assert json.loads(payload) == record
    dest.write_bytes(payload)
    return dest


def read_text(path):
    path = Path(path)
    return load_record(path)["content"] if path.suffix.lower() == ".json" else path.read_bytes().decode("utf-8")


def write_text(path, content):
    path = Path(path)
    if path.suffix.lower() == ".json":
        return write_record(path, content, load_record(path)["format"])
    path.write_bytes(content.encode("utf-8"))
    return path


def markdown_paths(root):
    """Read editorial Markdown or canonical records with Markdown markup."""
    root = Path(root)
    paths = []
    for p in sorted(root.iterdir()):
        if not p.is_file():
            continue
        if p.suffix.lower() in {".md", ".markdown"}:
            if not p.with_suffix(".json").exists():
                paths.append(p)
        elif p.suffix.lower() == ".json" and CHAPTER_NAME.match(p.stem):
            if load_record(p)["format"] == "markdown":
                paths.append(p)
    return paths


def migrate(root, remove=False):
    root = Path(root)
    records = []
    for p in sorted(root.rglob("*")):
        if not p.is_file() or p.suffix.lower() not in FORMATS or not CHAPTER_NAME.match(p.stem):
            continue
        raw = p.read_bytes().decode("utf-8")
        dest = p.with_suffix(".json")
        expected = {"format": FORMATS[p.suffix.lower()], "content": raw}
        if dest.exists():
            if load_record(dest) != expected:
                raise ValueError(f"Conflicting chapter sources: {p} and {dest}")
        else:
            write_record(p, raw)
        if load_record(dest) != expected:
            raise ValueError(f"Round-trip mismatch: {p}")
        records.append(p)
    if remove:
        for p in records:
            p.unlink()
    print(f"Verified {len(records)} migrated files; originals {'removed' if remove else 'retained'}.")


def check(root):
    root = Path(root)
    records = 0
    for p in sorted(root.rglob("*")):
        if not p.is_file():
            continue
        if p.suffix.lower() in FORMATS:
            raise ValueError(f"Legacy deployable chapter file: {p}")
        if p.suffix.lower() == ".json":
            if p.name == "book.json":
                m = json.loads(p.read_bytes().decode("utf-8"))
                if not isinstance(m.get("chapters"), list) or not m["chapters"]:
                    raise ValueError(f"Invalid book manifest: {p}")
            else:
                load_record(p)
                if p.stem.endswith(".en") and not p.with_name(p.stem[:-3] + ".json").is_file():
                    raise ValueError(f"Translation has no source chapter: {p}")
                records += 1
    if not records:
        raise ValueError("No chapter records found")
    print(f"Validated {records} canonical JSON chapter and translation records.")


def verify_base(base):
    """Check every legacy deployable chapter against the exact base Git bytes."""
    names = subprocess.check_output(["git", "ls-tree", "-r", "--name-only", base, "--", "content/books"]).decode("utf-8").splitlines()
    count = 0
    for name in names:
        path = Path(name)
        if path.suffix.lower() not in FORMATS:
            continue
        before = subprocess.check_output(["git", "show", f"{base}:{name}"])
        after = load_record(path.with_suffix(".json"))
        if after["format"] != FORMATS[path.suffix.lower()] or after["content"].encode("utf-8") != before:
            raise ValueError(f"Source text changed during migration: {name}")
        count += 1
    print(f"Verified {count} legacy records byte-for-byte against the base commit.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    modes = parser.add_mutually_exclusive_group(required=True)
    modes.add_argument("--check", type=Path)
    modes.add_argument("--migrate", type=Path)
    modes.add_argument("--verify-base")
    parser.add_argument("--remove-legacy", action="store_true")
    args = parser.parse_args()
    if args.remove_legacy and args.migrate is None:
        parser.error("--remove-legacy requires --migrate")
    if args.check:
        check(args.check)
    elif args.migrate:
        migrate(args.migrate, args.remove_legacy)
    else:
        verify_base(args.verify_base)


if __name__ == "__main__":
    main()
