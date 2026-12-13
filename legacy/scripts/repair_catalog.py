#!/usr/bin/env python3
"""Attach local gallery photos and natural French product names. Does not retranslate."""
from __future__ import annotations

import csv
import json
import re
import unicodedata
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BASE = "https://tiendabiomasa.com"

NAMES = {
    "palet-lena-haya-1m3": "Palette de bois de hêtre (1 m³)",
    "lena-de-algarrobo-saco-20kg": "Bois de caroubier rouge en sac de 20 kg",
    "limpiadorventanaschimeneas": "Nettoyant pour vitres de cheminée",
    "paquetefacilencendido": "Pack de bois d'allumage facile",
    "carbon-vegetal-marabu-15-kilos": "Charbon de bois de marabout 15 kg",
    "briquetasecologicas10kg": "Briquettes écologiques 9 kg",
    "sarmientos-de-vid-sdsarmientos": "Sarments de vigne S D'Sarmiento",
    "enciendefuegosgigante": "Allume-feu géant (3 unités)",
    "sarmientosbarbacoapuracepa": "Sarments de vigne pour barbecue Pura Cepa",
    "sacocarbonvegetalencinanacional": "Charbon de bois de chêne vert pour la restauration, 15 kg",
    "briquetas-carbon-vegetal-5kg": "Briquettes de charbon de bois 5 kg",
    "briquetasdemadera9kg": "Briquettes de bois 9 kg",
    "gel-combustible-tresestrellas": "Gel combustible pour fondue (500 ml)",
    "lena-de-haya-palet-envase-carton": "Bois de hêtre sur palette en carton (300 L / 600 L)",
    "briquetas-madera-oliver-para-chimeneas-7kg": "Briquettes de bois BOIS DE CHAUFFAGE BARTHELEMY pour cheminées, 7 kg",
    "lena-de-encina-saco-20kg": "Bois de chêne vert en sac de 20 kg",
    "serrin-lenasoliver-bolsa-23litros": "Sciure BOIS DE CHAUFFAGE BARTHELEMY en sac de 23 litres",
    "carbon-vegetal-calidad-10kg": "Charbon de bois de qualité pour barbecue, 10 kg",
    "lena-de-olivo-en-palet": "Bois d'olivier sur palette en carton (300 L / 600 L)",
    "carbon-vegetal-encina-quebracho-5kg": "Charbon de bois de chêne vert et quebracho, 5 kg",
    "lena-para-estufa-pequena-palet": "Bois pour petits poêles sur palette (1 m³ / 2 m³)",
    "cartucho-anti-hollin-crack-fuego": "Cartouche anti-suie Crack Fuego",
    "pinas-de-pino-para-encender-fuego": "Pommes de pin pour allumer le feu",
    "bolsadecarbonvegetalde10litros": "Sac de charbon de bois de 10 litres",
    "troncochimenea": "Bûche de cheminée",
    "deshollinador-quimico-pellets-freeflow": "Ramoneur chimique pour granulés Freeflow (10 cartouches)",
    "lena-de-encina-a-granel-paletizada": "Bois de chêne vert sur palette (1 m³ / 2 m³)",
    "lena-para-chimeneas-de-olivo-paletizada": "Bois d'olivier pour cheminées sur palette (1 m³ / 2 m³)",
    "briquetas-de-carbon-vegetal-3-kg": "Briquettes de charbon de bois 3 kg",
    "piedrasdelavaparabarbacoadegas": "Pierres de lave pour barbecue à gaz",
    "sarmiento-de-vid-don-sarmiento-4-kg": "Sarments de vigne Don Sarmiento, 4 kg",
    "sacolenaolivo": "Bois d'olivier en sac de 12 kg",
    "astillas-resinosas-madera-para-encender-fuego": "Copeaux de bois résineux pour l'allumage",
    "saco-pellets-enplusa1-tb": "Sac de granulés EN PLUS A1 BOIS DE CHAUFFAGE BARTHELEMY, 15 kg",
    "cajacerillasextralargas": "Boîte d'allumettes extra-longues (3 unités)",
    "paquetelenaencina": "Pack de bois de chêne vert et de chêne",
    "lena-a-domicilio-haya-2m3": "Bois de hêtre livré à domicile (2 m³)",
    "carbonvegetalbolsa2kg": "Charbon de bois en sac de 2 kg",
    "lena-pequena-para-estufas-1m3": "Petit bois pour poêles (1 m³)",
    "pellets-enerpellet-15kg": "Granulés Enerpellet, sac de 15 kg",
    "lena-de-haya-en-palet": "Bois de hêtre sur palette (1 m³ / 2 m³)",
    "big-bag-pellets-dinplus": "Big bag de granulés EN PLUS A1, 1 000 kg",
    "briquetasruf12kg": "Briquettes RUF de 12 kg",
    "carbon-vegetal-quebracho-hosteleria-18kg": "Charbon de quebracho pour la restauration, 18 kg",
    "lena-de-naranjo-en-palet": "Bois d'oranger pour paellas sur palette (1 m³ / 2 m³)",
    "lena-encina-y-roble-saco-14kg": "Bois de chêne vert et de chêne en sac de 14 kg",
    "pellets-ebepellet-saco-de-15-kg": "Granulés DIN PLUS Ebepellet, sac de 15 kg",
    "astillas-pino": "Copeaux de pin pour allumer le feu",
    "carbon-mineral-fragua-saco": "Charbon minéral pour forge en sac de 22 kg",
    "briquetas-cascara-almendra-briec": "Briquettes de coques d'amande",
    "carbon-vegetal-quebracho-blanco-15kg": "Charbon de bois de quebracho blanc, 15 kg",
    "lena-de-haya-saco-12kg": "Bois de hêtre en sac de 12 kg",
    "firedisc": "Fire Disc",
    "lena-de-haya-saco-20kg": "Bois de hêtre en sac de 20 kg",
    "cajacerillaslargas": "Boîte d'allumettes longues (3 unités)",
    "briquetas-madera-para-chimeneas-10kg": "Briquettes de bois pour cheminées, 10 kg",
    "lena-de-naranjo-saco-15kg": "Bois d'oranger pour paellas en sac de 15 kg",
    "pastillasencendido": "Pastilles d'allumage Tres Estrellas",
    "lena-de-encina-carrasca-saco-15kg": "Bois de chêne vert (carrasca) en sac de 15 kg",
    "enciendefuegos": "Allume-feu",
    "gel-encendido-barbacoa-chimenea": "Gel d'allumage pour barbecue et cheminée (1 litre)",
    "aserrin-madera-bolsa-35litros": "Sciure de bois en sac de 35 litres",
    "lena-encina-granel-paletizada-1m": "Bois de chêne vert en vrac sur palette (1 m³)",
    "lena-a-granel-para-encender-fuego-paletizada": "Bois d'allumage sur palette (1 m³ / 2 m³)",
    "palet-lena-para-estufas-pequenas-2m3": "Palette de bois pour petits poêles (2 m³)",
    "lena-de-olivo-saco-20kg": "Bois d'olivier en sac de 20 kg",
    "paletdelenaagraneldeencinacarrasca": "Bois de chêne vert en vrac sur palette (2 m³)",
    "lena-para-estufas-a-granel-paletizada": "Bois pour poêles sur palette (1 m³ / 2 m³)",
    "carbonautoencendido": "Sac de charbon de bois auto-allumant Ardemás",
    "lena-de-roble-palet-envase-carton": "Bois de chêne sur palette en carton (300 L / 600 L)",
    "gelencendidoalcogas": "Gel d'allumage Alcogas (500 ml)",
}

HTML_FIXES = [
    ("pour l'hospitalité", "pour la restauration"),
    ("pour l’hospitalité", "pour la restauration"),
    ("l'hospitalité", "la restauration"),
    ("l’hospitalité", "la restauration"),
    ("hospitalité", "restauration"),
    ("J'ensache", "Sac de"),
    ("j'ensache", "sac de"),
]


def slugify(s: str) -> str:
    s = unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode()
    s = re.sub(r"[^a-zA-Z0-9]+", "-", s).strip("-").lower()
    return (s or "produit")[:90]


def unescape_url(url: str) -> str:
    return url.replace("\\/", "/").split("?")[0]


def localize(url: str) -> str | None:
    url = unescape_url(url)
    if url.startswith("/media/"):
        return url
    m = re.search(r"/media/catalog/product/cache/[a-f0-9]+/(.+)$", url, re.I)
    if m:
        return "/media/catalog/product/" + m.group(1)
    m = re.search(r"/media/(.+)$", url)
    if m:
        return "/media/" + m.group(1)
    return None


def download(remote: str, dest: Path) -> bool:
    if dest.exists() and dest.stat().st_size > 400:
        return True
    dest.parent.mkdir(parents=True, exist_ok=True)
    req = urllib.request.Request(remote, headers={"User-Agent": "Mozilla/5.0"})
    try:
        with urllib.request.urlopen(req, timeout=40) as resp:
            data = resp.read()
        if len(data) < 80:
            return False
        dest.write_bytes(data)
        return True
    except Exception:
        return False


def ensure_image(url: str) -> str | None:
    local = localize(url)
    if not local:
        return None
    dest = ROOT / "public" / local.lstrip("/")
    if dest.exists() and dest.stat().st_size > 400:
        return local
    raw = unescape_url(url)
    if raw.startswith("/media/"):
        remote = BASE + raw
    else:
        remote = raw if raw.startswith("http") else BASE + raw
    original = BASE + local if local.startswith("/media/catalog/product/") and "/cache/" not in local else remote
    if download(original, dest) or download(remote, dest):
        return local
    return None


def fix_html(html: str) -> str:
    for a, b in HTML_FIXES:
        html = html.replace(a, b)
    return html


def main():
    es = json.loads((ROOT / "data/source/es.json").read_text())
    catalog = json.loads((ROOT / "data/catalog.json").read_text())
    by_source = {p["sourceSlug"]: p for p in es["products"]}
    jobs = []
    for p in catalog["products"]:
        src = by_source[p["sourceSlug"]]
        urls = list(src.get("images") or [])
        for v in src.get("variants") or []:
            urls.extend(v.get("images") or [])
        for url in urls:
            local = localize(url)
            if not local:
                continue
            dest = ROOT / "public" / local.lstrip("/")
            if dest.exists() and dest.stat().st_size > 400:
                continue
            raw = unescape_url(url)
            remote = raw if raw.startswith("http") else BASE + raw
            original = BASE + local
            jobs.append((original, remote, dest))
    print("to download", len(jobs))
    ok = 0
    with ThreadPoolExecutor(10) as ex:
        futs = [ex.submit(lambda a, b, d: download(a, d) or download(b, d), a, b, d) for a, b, d in jobs]
        for fut in as_completed(futs):
            ok += int(bool(fut.result()))
    print("downloaded", ok)

    slug_map = {}
    used = set()
    for p in catalog["products"]:
        src = by_source[p["sourceSlug"]]
        name = NAMES.get(p["sourceSlug"], p["name"])
        p["name"] = name
        p["metaTitle"] = name
        images = []
        seen = set()
        for url in src.get("images") or []:
            local = ensure_image(url)
            if local and local not in seen and (ROOT / "public" / local.lstrip("/")).exists():
                seen.add(local)
                images.append({"src": local, "alt": name})
        if not images:
            for v in p.get("variants") or []:
                for src_img in v.get("images") or []:
                    local = src_img if isinstance(src_img, str) and src_img.startswith("/media/") else None
                    if local and local not in seen:
                        seen.add(local)
                        images.append({"src": local, "alt": name})
        p["images"] = images
        for v, sv in zip(p.get("variants") or [], src.get("variants") or []):
            vimgs = []
            for url in sv.get("images") or []:
                local = ensure_image(url)
                if local:
                    vimgs.append(local)
            if vimgs:
                v["images"] = vimgs
        base = slugify(name)
        slug = base
        n = 2
        while slug in used:
            slug = f"{base}-{n}"
            n += 1
        used.add(slug)
        slug_map[p["slug"]] = slug
        p["slug"] = slug

    def swap(value):
        if isinstance(value, str):
            for old, new in slug_map.items():
                if old == new:
                    continue
                value = value.replace(f"/p/{old}", f"/p/{new}")
            return fix_html(value)
        if isinstance(value, list):
            return [swap(v) if not isinstance(v, str) else (slug_map.get(v, v) if v in slug_map else swap(v)) for v in value]
        if isinstance(value, dict):
            return {k: swap(v) for k, v in value.items()}
        return value

    # Don't double-map the slugs we already set: swap() would rewrite product.slug if it matches a key.
    # slug_map values are the new slugs; keys are old. If new slug equals some other old slug, collision.
    # Apply swap only to references, not to the slug field we just wrote.
    # The recursive swap treats any string equal to an old slug as a reference. Product.slug is the NEW slug.
    # If a new slug equals an old slug of another product, it would be remapped. Avoid by not using slug_map.get on strings that are already new.
    # Safer: only replace /p/old in HTML and explicit slug lists.

    catalog = json.loads(json.dumps(catalog))  # already mutated
    # Fix lists of slugs and html links without remapping the product.slug field again.
    old_to_new = {o: n for o, n in slug_map.items() if o != n}

    def rewrite(node, key=None):
        if isinstance(node, dict):
            return {k: rewrite(v, k) for k, v in node.items()}
        if isinstance(node, list):
            return [rewrite(v, key) for v in node]
        if isinstance(node, str):
            if key in ("productSlugs", "relatedSlugs", "homeProductSlugs") or (key == "slug" and node in old_to_new and False):
                return old_to_new.get(node, node)
            if key in ("productSlugs", "relatedSlugs", "homeProductSlugs"):
                return old_to_new.get(node, node)
            out = node
            for old, new in old_to_new.items():
                out = out.replace(f"/p/{old}", f"/p/{new}")
            if key not in ("name", "metaTitle", "nameEs", "sku"):
                out = fix_html(out)
            return out
        return node

    # The condition above is redundant. Lists of slugs are rewritten when key matches.
    catalog = rewrite(catalog)
    # Product slug fields were included and /p/ replacement doesn't touch them. Good.
    # But rewrite on product.slug string with key slug falls through to HTML replace only. Good.

    # Category productSlugs and related were rewritten because key matches. homeProductSlugs too.
    (ROOT / "data/catalog.json").write_text(json.dumps(catalog, ensure_ascii=False, indent=2))

    index = {
        "store": catalog["store"],
        "reviews": catalog["reviews"],
        "categories": [
            {k: c[k] for k in ("slug", "name", "menu", "parent", "banner", "productSlugs", "metaTitle", "metaDescription")}
            for c in catalog["categories"]
        ],
        "products": [
            {
                "slug": p["slug"],
                "sku": p["sku"],
                "name": p["name"],
                "price": p["price"],
                "inStock": p["inStock"],
                "weightKg": p["weightKg"],
                "images": p["images"][:4],
                "categorySlugs": p["categorySlugs"],
                "variants": [
                    {
                        "id": v["id"],
                        "sku": v.get("sku") or "",
                        "attribute": v.get("attribute") or "",
                        "label": v.get("label") or "",
                        "price": v.get("price"),
                        "shipQty1": v.get("shipQty1"),
                        "forcePallet": v.get("forcePallet", True),
                        "image": (v.get("images") or [""])[0] if isinstance((v.get("images") or [""])[0], str) else "",
                    }
                    for v in p["variants"]
                ],
                "tiers": p["tiers"],
                "shipQty1": p["shipQty1"],
                "forcePallet": p["forcePallet"],
                "relatedSlugs": p["relatedSlugs"],
            }
            for p in catalog["products"]
        ],
        "pages": [{"slug": p["slug"], "title": p["title"]} for p in catalog["pages"]],
        "posts": [],
        "homeProductSlugs": catalog["homeProductSlugs"],
    }
    from bs4 import BeautifulSoup
    index["posts"] = [
        {
            "slug": p["slug"],
            "title": p["title"],
            "date": p["date"],
            "image": p["image"],
            "excerpt": BeautifulSoup(p["html"], "lxml").get_text(" ", strip=True)[:220],
        }
        for p in catalog["posts"]
    ]
    (ROOT / "data/index.json").write_text(json.dumps(index, ensure_ascii=False, indent=2))

    csv_path = ROOT / "export/catalogue-fr.csv"
    with csv_path.open(encoding="utf-8") as f:
        rows = list(csv.DictReader(f))
        fields = list(rows[0].keys()) if rows else []
    by_source_new = {p["sourceSlug"]: p for p in catalog["products"]}
    # CSV has slug column that is the OLD slug. Map via source url.
    by_url = {p["sourceUrl"]: p for p in catalog["products"]}
    out_rows = []
    for row in rows:
        prod = by_url.get(row["url_source"])
        if not prod:
            out_rows.append(row)
            continue
        row["slug"] = prod["slug"]
        if row["sku"] == prod["sku"]:
            row["nom"] = prod["name"]
            row["images"] = ";".join(Path(i["src"]).name for i in prod["images"])
        else:
            variant = next((v for v in prod["variants"] if v["sku"] == row["sku"]), None)
            if variant:
                row["nom"] = f"{prod['name']} — {variant['label']}"
                imgs = variant.get("images") or []
                if imgs:
                    row["images"] = ";".join(Path(s).name for s in imgs if isinstance(s, str))
        out_rows.append(row)
    with csv_path.open("w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=fields)
        w.writeheader()
        w.writerows(out_rows)

    missing = 0
    for p in catalog["products"]:
        if not p["images"]:
            missing += 1
            print("NO IMG", p["sourceSlug"])
    print("products", len(catalog["products"]), "without images", missing)


if __name__ == "__main__":
    main()
