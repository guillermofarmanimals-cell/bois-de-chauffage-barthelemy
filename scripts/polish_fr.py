#!/usr/bin/env python3
"""Light post-edit of systematic translation misses. Safe to re-run."""
import csv
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CATALOG = ROOT / "data" / "catalog.json"
INDEX = ROOT / "data" / "index.json"
CSV_PATH = ROOT / "export" / "catalogue-fr.csv"

REPLACEMENTS = [
    ("pour l'hospitalité", "pour la restauration"),
    ("pour l’hospitalité", "pour la restauration"),
    ("de l'hospitalité", "de la restauration"),
    ("l'hospitalité", "la restauration"),
    ("l’hospitalité", "la restauration"),
    ("hospitalité", "restauration"),
    ("bois de chauffage de caroubier", "bois de caroubier"),
    ("bois de chauffage de Caroubier", "bois de caroubier"),
    ("caroube rouge", "caroubier rouge"),
    ("Caroube rouge", "Caroubier rouge"),
    ("caroube", "caroubier"),
    ("Caroube", "Caroubier"),
    ("Pousses barbecue", "Sarments pour barbecue"),
    ("Rameaux de vigne", "Sarments de vigne"),
    ("rameaux de vigne", "sarments de vigne"),
    ("Palette de bon bois de hêtre", "Palette de bois de hêtre"),
    ("Forfait bois", "Pack de bois"),
    ("en houx et chênes", "de chêne vert et de chêne"),
    ("en houx", "de chêne vert"),
    ("houx", "chêne vert"),
    ("Easy-Light", "allumage facile"),
    ("easy-light", "allumage facile"),
]


def fix(value):
    if not isinstance(value, str):
        return value
    for a, b in REPLACEMENTS:
        value = value.replace(a, b)
    return value


def walk(node):
    if isinstance(node, dict):
        return {k: walk(v) for k, v in node.items()}
    if isinstance(node, list):
        return [walk(v) for v in node]
    return fix(node)


def main():
    catalog = walk(json.loads(CATALOG.read_text()))
    CATALOG.write_text(json.dumps(catalog, ensure_ascii=False, indent=2))
    index = json.loads(INDEX.read_text())
    by_slug = {p["slug"]: p for p in catalog["products"]}
    for p in index["products"]:
        src = by_slug[p["slug"]]
        p["name"] = src["name"]
    for c in index["categories"]:
        src = next(x for x in catalog["categories"] if x["slug"] == c["slug"])
        c["name"] = src["name"]
        c["metaTitle"] = src["metaTitle"]
        c["metaDescription"] = src["metaDescription"]
    for post in index["posts"]:
        src = next(x for x in catalog["posts"] if x["slug"] == post["slug"])
        post["title"] = src["title"]
    INDEX.write_text(json.dumps(index, ensure_ascii=False, indent=2))
    # Refresh the French name column in the CSV from the catalog.
    rows = []
    with CSV_PATH.open(encoding="utf-8") as f:
        reader = csv.DictReader(f)
        fields = reader.fieldnames
        for row in reader:
            prod = by_slug.get(row["slug"])
            if prod and row["sku"] == prod["sku"]:
                row["nom"] = prod["name"]
            elif prod:
                variant = next((v for v in prod["variants"] if v["sku"] == row["sku"]), None)
                if variant:
                    row["nom"] = f"{prod['name']} — {variant['label']}"
            rows.append(row)
    with CSV_PATH.open("w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=fields)
        writer.writeheader()
        writer.writerows(rows)
    print("polished", len(catalog["products"]), "products")


if __name__ == "__main__":
    main()
