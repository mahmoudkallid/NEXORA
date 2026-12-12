"""Generate source maps and syntax checks without executing the reviewed apps."""
from __future__ import annotations

import concurrent.futures
import hashlib
import json
import re
import subprocess
import sys
from html.parser import HTMLParser
from pathlib import Path

from review_sources import COURSE, FRONT, OUT

sys.stdout.reconfigure(encoding="utf-8")


def save(name, value):
    (OUT / name).write_text(json.dumps(value, ensure_ascii=False, indent=2), encoding="utf-8")


class Scripts(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=False)
        self.scripts = []
        self.references = []
        self.current = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "script" and not attrs.get("src") and attrs.get("type", "") in {"", "text/javascript", "module", "application/javascript"}:
            self.current = {"line": self.getpos()[0], "module": attrs.get("type") == "module", "code": ""}
        for attribute in ("src", "href"):
            if attrs.get(attribute):
                self.references.append({"tag": tag, "attribute": attribute, "value": attrs[attribute], "line": self.getpos()[0]})

    def handle_data(self, data):
        if self.current is not None:
            self.current["code"] += data

    def handle_endtag(self, tag):
        if tag == "script" and self.current is not None:
            self.scripts.append(self.current)
            self.current = None


course_inventory = json.loads((OUT / "course-inventory.json").read_text(encoding="utf-8"))
frontend_inventory = json.loads((OUT / "frontend-inventory.json").read_text(encoding="utf-8"))
source_map = []
syntax_jobs = []
integrity = []
for row in course_inventory["files"]:
    if row["category"] not in {"course-source", "teacher-package"}:
        continue
    path = COURSE / row["path"]
    data = path.read_bytes()
    integrity.append({"path": row["path"], "matches_archive": hashlib.sha256(data).hexdigest() == row["sha256"]})
    if path.suffix not in {".php", ".js", ".json", ".md", ".xml", ".stub", ".css"}:
        continue
    code = data.decode("utf-8-sig", errors="replace")
    item = {"path": row["path"], "category": row["category"], "lines": len(code.splitlines())}
    patterns = {
        "classes": r"\b(?:class|trait|interface)\s+(\w+)",
        "methods": r"\bfunction\s+(\w+)\s*\(",
        "views": r"\bview\(\s*['\"]([^'\"]+)",
        "blade_parents_and_partials": r"@(?:extends|include)\(\s*['\"]([^'\"]+)",
        "gates": r"(?:Gate::authorize|@canAbility)\(\s*['\"]([^'\"]+)",
        "route_names": r"(?:route|->name)\(\s*['\"]([^'\"]+)",
        "relations": r"\$this->(hasMany|belongsTo|morphToMany|morphedByMany|hasOne)\(",
        "form_fields": r"\bname=[\"']([^\"']+)",
    }
    for name, pattern in patterns.items():
        found = list(dict.fromkeys(re.findall(pattern, code)))
        if found:
            item[name] = found
    source_map.append(item)
    if path.suffix == ".php" and not path.name.endswith(".blade.php"):
        syntax_jobs.append(("php", row["path"], path, None, False))
save("course-source-map.json", source_map)
save("course-source-integrity.json", integrity)

frontend_map = []
for row in frontend_inventory["files"]:
    path = FRONT / row["path"]
    if path.suffix.lower() not in {".js", ".html", ".css", ".cjs", ".py"}:
        continue
    code = path.read_text(encoding="utf-8-sig")
    item = {"path": row["path"], "lines": len(code.splitlines()), "sha256": row["sha256"]}
    for name, pattern in {
        "functions": r"\bfunction\s+(\w+)\s*\(",
        "globals": r"\bwindow\.([A-Za-z_$][\w$]*)\s*=",
        "storage_literals": r"[\"'](nexora\.[\w.-]+)[\"']",
        "form_fields": r"\bname=[\"']([^\"']+)",
        "events": r"addEventListener\([\"']([^\"']+)",
    }.items():
        values = list(dict.fromkeys(re.findall(pattern, code)))
        if values:
            item[name] = values
    if path.suffix.lower() == ".html":
        parser = Scripts()
        parser.feed(code)
        item["references"] = parser.references
        item["inline_script_count"] = len(parser.scripts)
        for block in parser.scripts:
            syntax_jobs.append(("inline-js", f"{row['path']}:{block['line']}", path, block["code"], block["module"]))
    elif path.suffix.lower() in {".js", ".cjs"}:
        syntax_jobs.append(("js", row["path"], path, None, False))
    frontend_map.append(item)
save("frontend-source-map.json", frontend_map)


def check(job):
    kind, label, path, code, module = job
    if kind == "php":
        command = ["php", "-l", str(path)]
    elif kind == "js":
        command = ["node", "--check", str(path)]
    else:
        command = ["node", "--check", "--input-type=" + ("module" if module else "commonjs")]
    result = subprocess.run(command, input=code, capture_output=True, text=True, encoding="utf-8", errors="replace", timeout=30)
    row = {"kind": kind, "path": label, "passed": result.returncode == 0}
    if result.returncode:
        row["diagnostic"] = (result.stdout + result.stderr).strip()
    return row


with concurrent.futures.ThreadPoolExecutor(max_workers=4) as executor:
    checks = list(executor.map(check, syntax_jobs))
save("syntax-checks.json", checks)
print("COURSE SOURCE MAP", len(source_map))
print("COURSE HASH MATCHES", sum(r["matches_archive"] for r in integrity), "/", len(integrity))
print("FRONTEND SOURCE MAP", len(frontend_map))
print("SYNTAX CHECKS", len(checks), "PASS", sum(r["passed"] for r in checks))
for row in checks:
    if not row["passed"]:
        print(json.dumps(row, ensure_ascii=False))
