#!/usr/bin/env python3
"""Rebuild translated HTML from the Spanish source, keeping each text node's spaces."""
from __future__ import annotations

import json
import re
from pathlib import Path

from bs4 import BeautifulSoup, NavigableString

ROOT = Path(__file__).resolve().parents[1]
CACHE = json.loads((ROOT / "data/source/translation-cache.json").read_text())
ES = json.loads((ROOT / "data/source/es.json").read_text())
CAT = json.loads((ROOT / "data/catalog.json").read_text())

FIXES = [
    ("pour l'hospitalité", "pour la restauration"),
    ("pour l’hospitalité", "pour la restauration"),
    ("l'hospitalité", "la restauration"),
    ("l’hospitalité", "la restauration"),
    ("hospitalité", "restauration"),
]


def fix(text: str) -> str:
    for a, b in FIXES:
        text = text.replace(a, b)
    return text


def translate_html(html: str) -> str:
    if not html:
        return ""
    soup = BeautifulSoup(f"<div id='root'>{html}</div>", "lxml")
    root = soup.select_one("#root")
    missing = 0
    for node in list(root.descendants):
        if not isinstance(node, NavigableString):
            continue
        if node.parent and node.parent.name in ("script", "style"):
            continue
        raw = str(node)
        key = raw.strip()
        if not key or not re.search(r"[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]", key):
            continue
        if key not in CACHE:
            missing += 1
            continue
        lead = raw[: len(raw) - len(raw.lstrip())]
        trail = raw[len(raw.rstrip()) :]
        node.replace_with(lead + fix(CACHE[key]) + trail)
    for form in root.select("form"):
        form.decompose()
    translate_html.missing += missing
    return root.decode_contents()


translate_html.missing = 0

# Link maps from the French catalog.
link = {}
for p in CAT["products"]:
    link[p["sourceSlug"]] = f"/p/{p['slug']}"
for c in CAT["categories"]:
    link[c["sourceSlug"]] = f"/c/{c['slug']}"
    link[c["sourceSlug"] + ".html"] = f"/c/{c['slug']}"
for page in CAT["pages"]:
    link[page["sourceSlug"]] = f"/info/{page['slug']}"
for post in CAT["posts"]:
    link["noticias/post/" + post["sourceSlug"]] = f"/blog/{post['slug']}"


def rewrite(html: str) -> str:
    def repl(m):
        href = m.group(1)
        path = re.sub(r"^https?://tiendabiomasa\.com", "", href).split("?")[0].strip("/")
        path_html = path
        if path.endswith(".html"):
            path = path[: -len(".html")]
        for key in (path, path_html):
            if key in link:
                return f'href="{link[key]}"'
        if path in ("noticias",):
            return 'href="/blog"'
        if path.startswith("contact"):
            return 'href="/contact"'
        if path == "":
            return 'href="/"'
        return m.group(0)

    return re.sub(r'href="([^"]+)"', repl, html)


by_prod = {p["sourceSlug"]: p for p in CAT["products"]}
for src in ES["products"]:
    dst = by_prod[src["sourceSlug"]]
    dst["shortHtml"] = rewrite(translate_html(src.get("shortHtml") or ""))
    dst["descriptionHtml"] = rewrite(translate_html(src.get("descriptionHtml") or ""))

by_cat = {c["sourceSlug"]: c for c in CAT["categories"]}
for src in ES["categories"]:
    if src["sourceSlug"] not in by_cat:
        continue
    by_cat[src["sourceSlug"]]["descriptionHtml"] = rewrite(translate_html(src.get("descriptionHtml") or ""))

by_page = {p["sourceSlug"]: p for p in CAT["pages"]}
for src in ES["pages"]:
    if src["sourceSlug"] not in by_page:
        continue
    by_page[src["sourceSlug"]]["html"] = rewrite(translate_html(src.get("html") or ""))

by_post = {p["sourceSlug"]: p for p in CAT["posts"]}
for src in ES["posts"]:
    if src["sourceSlug"] not in by_post:
        continue
    by_post[src["sourceSlug"]]["html"] = rewrite(translate_html(src.get("html") or ""))

(ROOT / "data/catalog.json").write_text(json.dumps(CAT, ensure_ascii=False, indent=2))
print("missing cache keys", translate_html.missing)
