"""Read-only source review helpers; generated evidence lives under docs/review."""
from __future__ import annotations

import hashlib
import json
import re
import sys
import zipfile
from collections import Counter
from pathlib import Path

sys.stdout.reconfigure(encoding="utf-8")
WORKSPACE = Path(__file__).resolve().parents[1]
BASE = WORKSPACE.parent
COURSE = WORKSPACE / "reference/balqis-course/balqis-main/balqis-main"
FRONT = BASE / "فرونت/NEXORA-PHASE8-OWNER-NEON-LAMP-LOGIN-INTEGRATED/NEXORA-PHASE4-AUTH-MOVING-BORDER-ONLY-FIX/NEXORA-PHASE3-IMAGES-FULLY-VISIBLE-FIXED/NEXORA-PHASE3/nexora-frontend"
OUT = WORKSPACE / "docs/review"


def category(relative: Path, dataset: str) -> str:
    first = relative.parts[0]
    if dataset == "frontend":
        return "frontend-source" if relative.suffix.lower() in {".js", ".html", ".css", ".svg", ".py", ".cjs"} else "frontend-document-or-asset"
    if first in {"vendor", "node_modules"}:
        return "teacher-package" if first == "vendor" and relative.parts[1] == "melbedran" else "third-party-dependency"
    if first in {"storage"} or relative.parts[:2] == ("bootstrap", "cache"):
        return "runtime-generated"
    if first == "public":
        return "public-template-or-asset"
    if relative.name in {"composer.lock", "package-lock.json", ".phpunit.result.cache"}:
        return "dependency-lock-or-generated"
    if relative.suffix == ".sqlite":
        return "database-snapshot"
    if relative.name == ".env":
        return "environment-secrets"
    return "course-source"


def inventory() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    for name, root in [("course", COURSE), ("frontend", FRONT)]:
        rows = []
        if name == "course":
            archive = zipfile.ZipFile(BASE / "balqis-main.zip")
            prefix = "balqis-main/balqis-main/"
            entries = ((Path(i.filename.removeprefix(prefix)), archive.read(i)) for i in archive.infolist() if not i.is_dir() and i.filename.startswith(prefix))
        else:
            entries = ((p.relative_to(root), p.read_bytes()) for p in sorted(root.rglob("*")) if p.is_file())
        for rel, data in entries:
            p = root / rel
            row = {"path": rel.as_posix(), "bytes": len(data), "sha256": hashlib.sha256(data).hexdigest(), "category": category(rel, name)}
            if p.suffix.lower() in {".php", ".js", ".html", ".css", ".json", ".md", ".cjs", ".py", ".svg", ".xml"}:
                try:
                    row["lines"] = len(data.decode("utf-8-sig").splitlines())
                except UnicodeError:
                    row["encoding"] = "non-utf8"
            rows.append(row)
        (OUT / f"{name}-inventory.json").write_text(json.dumps({"root": str(root), "hash_source": "original-zip" if name == "course" else "filesystem", "files": rows}, ensure_ascii=False, indent=2), encoding="utf-8")
        print(name, len(rows), Counter(r["category"] for r in rows))
        for row in rows:
            if row["category"] in {"course-source", "teacher-package"}:
                print(row["path"], row["bytes"], row.get("lines", ""))


def read(dataset: str, selections: list[str], compact: bool = False) -> None:
    root = COURSE if dataset == "course" else FRONT
    paths = sorted({p for pattern in selections for p in root.glob(pattern) if p.is_file()})
    for p in paths:
        if p.name == ".env":
            print("Environment values withheld")
            continue
        data = p.read_text(encoding="utf-8-sig", errors="replace")
        print("\nFILE", p.relative_to(root).as_posix())
        if compact:
            # Read every line; suppress static presentation for an architecture view.
            data = re.sub(r'<style\b[^>]*>.*?</style>', '[CSS presentation omitted]', data, flags=re.S | re.I)
            data = re.sub(r'\{\{--.*?--\}\}', '', data, flags=re.S)
            data = re.sub(r'<!--.*?-->', '', data, flags=re.S)
            data = re.sub(r'\sclass="[^"]*"', '', data)
            data = re.sub(r'<svg\b.*?</svg>', '[static SVG omitted]', data, flags=re.S | re.I)
            data = re.sub(r'</?(?:div|span|section|article|main|header|footer|nav|table|thead|tbody|tr|td|th|ul|li|p|h[1-6]|strong|small|i|b|a)\b[^>]*>', lambda m: m[0] if '{{' in m[0] or '@' in m[0] else '', data)
            print('\n'.join(line.strip() for line in data.splitlines() if line.strip()))
            continue
        print("\n".join(f"{i}: {line}" for i, line in enumerate(data.splitlines(), 1)))


if __name__ == "__main__":
    if sys.argv[1] == "inventory":
        inventory()
    elif sys.argv[1] == "compact":
        read(sys.argv[2], sys.argv[3:], compact=True)
    else:
        read(sys.argv[1], sys.argv[2:])
