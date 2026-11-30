#!/usr/bin/env python3
"""Static integrity checks for Laravel migration names and embedded PostgreSQL SQL.

This fast, standard-library-only check complements the PostgreSQL 18 migration/RLS
integration job; it does not replace execution against PostgreSQL.
"""
from __future__ import annotations

import datetime
import json
import os
import re
import sys
from typing import Iterable

FILENAME_RE = re.compile(r"^(\d{4})_(\d{2})_(\d{2})_(\d{6})_([a-z0-9_]+)\.php$")
HEREDOC_RE = re.compile(
    r"<<<(['\"]?)([A-Za-z_][A-Za-z0-9_]*)\1\r?\n(.*?)\r?\n[ \t]*\2\b", re.S
)
DOLLAR_TAG_RE = re.compile(r"\$(?:[A-Za-z_][A-Za-z0-9_]*)?\$")
LONE_OPEN_RE = re.compile(r"\b(?:DO|AS)\s+\$(?![A-Za-z_$])", re.I)
LONE_CLOSE_RE = re.compile(r"\bEND\s*\$(?![A-Za-z_$])", re.I)
CLASS_RE = re.compile(r"return\s+new\s+class\s+extends\s+Migration")


def line_of(text: str, offset: int) -> int:
    return text.count("\n", 0, offset) + 1


def mask_sql_strings_and_comments(sql: str) -> str:
    """Mask SQL strings, quoted identifiers and comments, preserving line offsets.

    Handles nested PostgreSQL block comments, doubled quote escapes and E-string
    backslash escapes. Dollar-quoted bodies remain visible so malformed PL/pgSQL
    delimiters inside a DO/function block are detectable.
    """
    chars = list(sql)
    state = "code"
    block_depth = 0
    escape_string = False
    i = 0

    def blank(start: int, end: int) -> None:
        for pos in range(start, end):
            if chars[pos] != "\n":
                chars[pos] = " "

    while i < len(sql):
        ch = sql[i]
        nxt = sql[i + 1] if i + 1 < len(sql) else ""
        if state == "line_comment":
            if ch == "\n":
                state = "code"
            else:
                blank(i, i + 1)
            i += 1
            continue
        if state == "block_comment":
            if ch == "/" and nxt == "*":
                block_depth += 1
                blank(i, i + 2)
                i += 2
            elif ch == "*" and nxt == "/":
                block_depth -= 1
                blank(i, i + 2)
                i += 2
                if block_depth == 0:
                    state = "code"
            else:
                blank(i, i + 1)
                i += 1
            continue
        if state == "single_quote":
            blank(i, i + 1)
            if ch == "'":
                if nxt == "'":
                    blank(i + 1, i + 2)
                    i += 2
                    continue
                state = "code"
            elif ch == "\\" and escape_string and i + 1 < len(sql):
                blank(i + 1, i + 2)
                i += 2
                continue
            i += 1
            continue
        if state == "double_quote":
            blank(i, i + 1)
            if ch == '"':
                if nxt == '"':
                    blank(i + 1, i + 2)
                    i += 2
                    continue
                state = "code"
            i += 1
            continue

        if ch == "-" and nxt == "-":
            blank(i, i + 2)
            state = "line_comment"
            i += 2
            continue
        if ch == "/" and nxt == "*":
            blank(i, i + 2)
            state = "block_comment"
            block_depth = 1
            i += 2
            continue
        if ch == "'":
            blank(i, i + 1)
            previous = sql[i - 1] if i > 0 else ""
            before_previous = sql[i - 2] if i > 1 else ""
            escape_string = previous in "eE" and not (before_previous.isalnum() or before_previous == "_")
            state = "single_quote"
            i += 1
            continue
        if ch == '"':
            blank(i, i + 1)
            state = "double_quote"
            i += 1
            continue
        i += 1
    return "".join(chars)


def check_dollar_quotes(text: str) -> list[tuple[int, str]]:
    """Return line/message problems in PHP heredoc/nowdoc SQL bodies."""
    problems: list[tuple[int, str]] = []
    for match in HEREDOC_RE.finditer(text):
        body, base = match.group(3), match.start(3)
        visible = mask_sql_strings_and_comments(body)
        for regex, action in ((LONE_OPEN_RE, "opens"), (LONE_CLOSE_RE, "closes")):
            for hit in regex.finditer(visible):
                problems.append((
                    line_of(text, base + hit.start()),
                    "dollar-quote %s with a lone '$'; PostgreSQL needs '$$' or '$tag$'" % action,
                ))

        # Tags nest by matching the most recent opener; a closing tag must match it.
        stack: list[tuple[str, int]] = []
        for token in DOLLAR_TAG_RE.finditer(visible):
            previous = visible[token.start() - 1] if token.start() else ""
            if previous.isalnum() or previous in "_$":
                continue
            delimiter = token.group(0)
            if stack and stack[-1][0] == delimiter:
                stack.pop()
            else:
                stack.append((delimiter, token.start()))
        for delimiter, offset in stack:
            problems.append((
                line_of(text, base + offset),
                "unterminated dollar-quoted block opened with %s" % delimiter,
            ))
    return problems


def load_baseline(path: str | None) -> dict:
    """Load exact, immutable historical duplicate-sequence file sets."""
    if not path or not os.path.exists(path):
        return {}
    with open(path, encoding="utf-8") as handle:
        data = json.load(handle)
    return {
        "duplicate_sequences": {
            int(sequence): set(files)
            for sequence, files in data.get("duplicate_sequences", {}).items()
        },
        "complete_history_minimum_file_count": int(data.get("complete_history_minimum_file_count", 0)),
    }


def check_names(
    names: Iterable[str],
    strict_gaps: bool = False,
    baseline: dict | None = None,
    require_baseline: bool | None = None,
) -> tuple[list[str], list[str]]:
    """Return errors and warnings for migration filenames and sequence history."""
    baseline = baseline or {}
    duplicate_baseline = baseline.get("duplicate_sequences", {})
    if not duplicate_baseline and all(isinstance(key, int) for key in baseline):
        duplicate_baseline = baseline  # backward-compatible focused-test input
    errors: list[str] = []
    warnings: list[str] = []
    parsed: list[tuple[str, int, int]] = []
    names = list(names)

    for name in sorted(names):
        match = FILENAME_RE.match(name)
        if not match:
            errors.append("%s: invalid migration file name (expected YYYY_MM_DD_NNNNNN_snake_case_name.php)" % name)
            continue
        year, month, day, sequence, _slug = match.groups()
        try:
            date_value = datetime.date(int(year), int(month), int(day))
        except ValueError:
            errors.append("%s: invalid calendar date in migration file name" % name)
            continue
        parsed.append((name, date_value.year * 10000 + date_value.month * 100 + date_value.day, int(sequence)))

    by_sequence: dict[int, list[str]] = {}
    for name, _date, sequence in parsed:
        by_sequence.setdefault(sequence, []).append(name)

    if require_baseline is None:
        minimum = baseline.get("complete_history_minimum_file_count", 0)
        require_baseline = not minimum or len(names) >= minimum
    if require_baseline:
        for sequence, expected in sorted(duplicate_baseline.items()):
            actual = set(by_sequence.get(sequence, []))
            if actual != set(expected):
                errors.append(
                    "historical duplicate baseline mismatch for sequence %06d: expected [%s], found [%s]"
                    % (sequence, ", ".join(sorted(expected)), ", ".join(sorted(actual)))
                )

    for sequence, files in sorted(by_sequence.items()):
        if len(files) > 1:
            if require_baseline and sequence in duplicate_baseline and set(files) == set(duplicate_baseline[sequence]):
                warnings.append(
                    "known historical duplicate sequence %06d accepted by baseline: %s"
                    % (sequence, ", ".join(sorted(files)))
                )
            else:
                errors.append("duplicate migration sequence %06d in: %s" % (sequence, ", ".join(sorted(files))))

    by_slug: dict[str, list[str]] = {}
    for name, _date, _sequence in parsed:
        slug = FILENAME_RE.match(name).group(5)
        by_slug.setdefault(slug, []).append(name)
    for slug, files in sorted(by_slug.items()):
        if len(files) > 1:
            errors.append(
                "the same migration name '%s' appears in %d files: %s"
                % (slug, len(files), ", ".join(sorted(files)))
            )

    sequences = sorted(by_sequence)
    gaps = [(left, right) for left, right in zip(sequences, sequences[1:]) if right - left > 1]
    if gaps:
        message = "gaps in migration sequence numbers: %s" % ", ".join(
            "%06d -> %06d" % gap for gap in gaps[:5]
        )
        (errors if strict_gaps else warnings).append(message)

    ordered = sorted(parsed)
    for (name1, _date1, seq1), (name2, _date2, seq2) in zip(ordered, ordered[1:]):
        if seq2 < seq1:
            warnings.append(
                "sequence %06d (%s) runs after %06d (%s) because of its date prefix" % (seq2, name2, seq1, name1)
            )
    return errors, warnings


def check_directory(directory: str, strict_gaps: bool = False, baseline: dict | None = None):
    errors: list[str] = []
    warnings: list[str] = []
    try:
        names = [name for name in os.listdir(directory) if name.endswith(".php")]
    except OSError as exc:
        return ["cannot read %s: %s" % (directory, exc)], []

    found_errors, found_warnings = check_names(names, strict_gaps, baseline)
    errors.extend(found_errors)
    warnings.extend(found_warnings)
    for name in sorted(names):
        path = os.path.join(directory, name)
        with open(path, encoding="utf-8", errors="replace") as handle:
            source = handle.read()
        if not CLASS_RE.search(source):
            warnings.append("%s: does not declare 'return new class extends Migration'" % name)
        for line, message in check_dollar_quotes(source):
            errors.append("%s:%d: %s" % (path, line, message))
    return errors, warnings


def main(argv: list[str]) -> int:
    args = [arg for arg in argv if not arg.startswith("--")]
    strict = "--strict-gaps" in argv
    default_baseline = os.path.join(os.path.dirname(os.path.abspath(__file__)), "migration-sequence-baseline.json")
    baseline_path = next((arg.split("=", 1)[1] for arg in argv if arg.startswith("--baseline=")), default_baseline)
    baseline = load_baseline(baseline_path)
    directory = args[0] if args else "backend/database/migrations"
    if not os.path.isdir(directory):
        print("not a directory: %s" % directory, file=sys.stderr)
        return 2
    errors, warnings = check_directory(directory, strict, baseline)
    for warning in warnings:
        print("::warning::%s" % warning)
    for error in errors:
        print("::error::%s" % error)
    count = len([name for name in os.listdir(directory) if name.endswith(".php")])
    print("migration static check: %d file(s), %d error(s), %d warning(s)" % (count, len(errors), len(warnings)))
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
