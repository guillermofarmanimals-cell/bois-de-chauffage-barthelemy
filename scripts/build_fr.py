#!/usr/bin/env python3
"""Build the French catalog, slim storefront index and CSV from data/source/es.json.

Translations go through Google (es→fr) with a disk cache. Brand names, e-mails
and URLs are protected. Shipping at quantity 1 is sampled from the live store
for Castellón so the common case matches, then adjusted by province in the app.
"""
from __future__ import annotations

import csv
import json
import re
import time
import unicodedata
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

from bs4 import BeautifulSoup, NavigableString

ROOT = Path(__file__).resolve().parents[1]
SRC = ROOT / "data" / "source" / "es.json"
CACHE_PATH = ROOT / "data" / "source" / "translation-cache.json"
SHIP_PATH = ROOT / "data" / "source" / "shipping-samples.json"
CATALOG_PATH = ROOT / "data" / "catalog.json"
INDEX_PATH = ROOT / "data" / "index.json"
CSV_PATH = ROOT / "export" / "catalogue-fr.csv"

LEGAL_NAME = "SAS BOIS DE CHAUFFAGE BARTHELEMY"
TRADE_NAME = "BOIS DE CHAUFFAGE BARTHELEMY"
LEGAL_ADDRESS = "LE BOURG, 12550 SAINT-JUERY (France)"


def apply_identity(value):
    """Swap the previous company's name, tax id and registered address after translation."""
    if isinstance(value, str):
        return replace_identity_text(value)
    if isinstance(value, list):
        return [apply_identity(item) for item in value]
    if isinstance(value, dict):
        return {key: apply_identity(item) for key, item in value.items()}
    return value


def replace_identity_text(text: str) -> str:
    for old, new in (
        ("LEÑAS OLIVER S.L.", LEGAL_NAME),
        ("LEÑAS OLIVER SL", LEGAL_NAME),
        ("Leñas Oliver S.L.", LEGAL_NAME),
        ("Leñas Oliver SL", LEGAL_NAME),
        ("Leñas Oliver", TRADE_NAME),
        ("LEÑAS OLIVER", TRADE_NAME),
        ("C/ Pintor Cantalapiedra nº 1, 12192 Vilafamés (Castellón)", LEGAL_ADDRESS),
        ("C/ Pintor Cantalapiedra nº 1 12192 Vilafamés (Castellón)", LEGAL_ADDRESS),
        ("C/ Pintor Cantalapiedra 1, 12192 Vilafamés (Castellón)", LEGAL_ADDRESS),
        ("C/ Pintor Cantalapiedra nº 1", "LE BOURG"),
        ("C/ Pintor Cantalapiedra 1", "LE BOURG"),
        ("Rue Pintor Cantalapiedra nº 1", "LE BOURG"),
        ("NIF : B12757431", "SIREN : 910 265 180"),
        ("NIF: B12757431", "SIREN: 910 265 180"),
        ("CIF : B-12757431", "SIREN : 910 265 180"),
        ("CIF: B-12757431", "SIREN: 910 265 180"),
        ("CIF B-12757431", "SIREN 910 265 180"),
        ("B-12757431", "910 265 180"),
        ("B12757431", "910 265 180"),
        (
            "Inscrite au registre du commerce de Castellón, Volume 1419, Livre 981, Folio 08, Feuille cs-28318, Inscription 1ª.",
            "910 265 180 RCS RODEZ. EUID : FR1203.910265180.",
        ),
        (
            "Inscrita en el registro de mercantil de Castellón , Tomo 1419, Libro 981, Folio 08, Hoja cs-28318, Inscripción 1ª.",
            "910 265 180 RCS RODEZ. EUID : FR1203.910265180.",
        ),
        ("12192 Vilafamés (Castellón)", "12550 SAINT-JUERY (France)"),
        ("atencionalcliente@tiendabiomasa.com", "info@boisdechauffagebarthelemy.fr"),
        ("atencioncliente@tiendabiomasa.com", "info@boisdechauffagebarthelemy.fr"),
        ("info@lenasoliver.com", "info@boisdechauffagebarthelemy.fr"),
        ("info@tiendabiomasa.com", "info@boisdechauffagebarthelemy.fr"),
        ("atencion.cliente@descansoexpress.com", "info@boisdechauffagebarthelemy.fr"),
        ("964 329 086", ""),
        ("964 329086", ""),
        ("964329086", ""),
        ("+34964329086", ""),
        ("964 329219", ""),
    ):
        text = text.replace(old, new)

    def brand(match: re.Match) -> str:
        before = match.string[max(0, match.start() - 20) : match.start()]
        if re.search(r"Vicente(?:\s+J\.)?\s*$", before):
            return match.group(0)
        return TRADE_NAME

    return re.sub(r"(?<!\w)Oliver(?!\w)", brand, text)

CATS = {
    "lena": {
        "slug": "bois-de-chauffage",
        "name": "Bois de chauffage",
        "menu": "Bois",
        "parent": None,
        "banner": "/media/catalog/category/BannerLena_2.jpg",
    },
    "lena/lenaempaquetada": {
        "slug": "bois-en-sacs",
        "name": "Bois en sacs",
        "menu": "Bois en sacs",
        "parent": "bois-de-chauffage",
        "banner": "/media/catalog/category/BannerLena_2.jpg",
    },
    "lena/lenagranel": {
        "slug": "bois-en-palettes",
        "name": "Bois en palettes",
        "menu": "Bois en palettes",
        "parent": "bois-de-chauffage",
        "banner": "/media/catalog/category/BannerLena_2.jpg",
    },
    "carbon": {
        "slug": "charbon",
        "name": "Charbon",
        "menu": "Charbon",
        "parent": None,
        "banner": "/media/catalog/category/BannerCarbon_1.jpg",
    },
    "carbon/carbon-para-hosteleria": {
        "slug": "charbon-restauration",
        "name": "Charbon pour la restauration",
        "menu": "Restauration",
        "parent": "charbon",
        "banner": "/media/catalog/category/BannerCarbon_1.jpg",
    },
    "carbon/carbon-vegetal": {
        "slug": "charbon-de-bois",
        "name": "Charbon de bois",
        "menu": "Charbon de bois",
        "parent": "charbon",
        "banner": "/media/catalog/category/BannerCarbon_1.jpg",
    },
    "carbon/carbon-mineral": {
        "slug": "charbon-mineral",
        "name": "Charbon minéral",
        "menu": "Charbon minéral",
        "parent": "charbon",
        "banner": "/media/catalog/category/BannerCarbon_1.jpg",
    },
    "carbon/parabarbacoa": {
        "slug": "charbon-barbecue",
        "name": "Charbon pour barbecue",
        "menu": "Barbecue",
        "parent": "charbon",
        "banner": "/media/catalog/category/BannerCarbon_1.jpg",
    },
    "briquetas": {
        "slug": "briquettes",
        "name": "Briquettes",
        "menu": "Briquettes",
        "parent": None,
        "banner": "/media/catalog/category/BannerBriquetes_2.jpg",
    },
    "pellets": {
        "slug": "granules",
        "name": "Granulés",
        "menu": "Granulés",
        "parent": None,
        "banner": "/media/catalog/category/BannerPellets.jpg",
    },
    "paraencender": {
        "slug": "allume-feu",
        "name": "Allume-feu",
        "menu": "Allume-feu",
        "parent": None,
        "banner": "/media/wysiwyg/briquetasTiendaBiomasa.jpg",
    },
    "varios": {
        "slug": "divers",
        "name": "Divers",
        "menu": "Divers",
        "parent": None,
        "banner": "/media/wysiwyg/bannerBiomasa.jpg",
    },
}

PAGES = {
    "quienes-somos": ("qui-sommes-nous", "Qui sommes-nous"),
    "condiciones-generales": ("conditions-generales", "Conditions générales"),
    "portes-gratis": ("livraison-gratuite", "Livraison gratuite"),
    "cookies": ("cookies", "Politique de cookies"),
    "lopd": ("confidentialite", "Politique de confidentialité"),
    "formulario-desistimiento": ("formulaire-retractation", "Formulaire de rétractation"),
    "contact": ("contact", "Contact"),
    "biomasa": ("biomasse", "Qu'est-ce que la biomasse ?"),
    "pellet": ("que-sont-les-granules", "Que sont les granulés ?"),
    "briqueta": ("que-sont-les-briquettes", "Que sont les briquettes ?"),
    "mejor-lena": ("meilleur-bois-de-chauffage", "Quel est le meilleur bois de chauffage ?"),
    "medir-lena": ("mesurer-le-bois", "Comment mesurer le bois de chauffage ?"),
    "tipo-carbon": ("types-de-charbon", "Types de charbon"),
    "tipo-biomasa": ("types-de-biomasse", "Types de biomasse"),
    "carbon-mineral-para-fragua": ("charbon-mineral-forge", "Charbon minéral pour la forge"),
    "almacen": ("entrepot", "Entrepôt Tienda Biomasa"),
    "empresa-beneficiaria-ticcamaras-2023": ("entreprise-beneficiaire-ticcamaras-2023", "Entreprise bénéficiaire TicCámaras 2023"),
    "envio-gratuito": ("livraison-offerte-palette", "Livraison offerte à partir d'une palette"),
    "sin-pedido-minimo": ("sans-minimum-de-commande", "Sans minimum de commande"),
    "envio-a-toda-la-peninsula": ("livraison-peninsule-baleares", "Livraison dans toute la péninsule et aux Baléares"),
    "elige-forma-pago": ("moyens-de-paiement", "Choisissez votre moyen de paiement"),
    "expertos-en-biomasa": ("experts-biomasse", "Experts en biomasse, conseil gratuit"),
    "ventajas-de-comprar-en-tienda-biomasa": ("avantages", "Pourquoi acheter chez Tienda Biomasa"),
    "sales/guest/form": ("suivi-commande", "Commandes et retours"),
}

REVIEWS = [
    {
        "author": "Luis",
        "text": "C'est un bon produit, bien emballé et livré dans les temps. Tout est parfait. L'accueil de Laura : 10.",
    },
    {
        "author": "Charly",
        "text": "Charbon de quebracho blanc d'origine paraguayenne, d'une qualité remarquable. Parfum superbe et feu très durable. Je recommande vivement.",
    },
    {
        "author": "Andrés",
        "text": "Ils sont très accessibles. Grâce à la patience de Laura, tout s'est arrangé.",
    },
    {
        "author": "Matías",
        "text": "Bon produit.",
    },
    {
        "author": "Lothar",
        "text": "Pour un feu qui dure longtemps. Très économique. Le mieux : aucun arbre n'est abattu uniquement pour être brûlé.",
    },
]

PROTECT = [
    "Tienda Biomasa",
    "Leñas Oliver",
    "Leñas Oliver SL",
    "Vilafamés",
    "Castellón",
    "EN PLUS A1",
    "ENPLUS A1",
    "EN PLUS",
    "DIN PLUS",
    "Ebepellet",
    "Enerpellet",
    "Freeflow",
    "Ardemás",
    "Alcogas",
    "Crack Fuego",
    "Fire disc",
    "Fire Disc",
    "TicCámaras",
    "PayPal",
    "Bizum",
    "Redsys",
    "WhatsApp",
    "Oliver",
    "RUF",
    "Pura Cepa",
    "Don Sarmiento",
    "D'Sarmiento",
]


def slugify(s: str) -> str:
    s = unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode()
    s = re.sub(r"[^a-zA-Z0-9]+", "-", s).strip("-").lower()
    return (s or "page")[:90]


def load_cache() -> dict:
    if CACHE_PATH.exists():
        return json.loads(CACHE_PATH.read_text())
    return {}


def save_cache(cache: dict) -> None:
    CACHE_PATH.parent.mkdir(parents=True, exist_ok=True)
    CACHE_PATH.write_text(json.dumps(cache, ensure_ascii=False))


_cache = load_cache()
_dirty = 0


def protect(text: str) -> tuple[str, list[str]]:
    slots: list[str] = []

    def put(value: str) -> str:
        slots.append(value)
        return f"⟦{len(slots)-1}⟧"

    text = re.sub(r"https?://[^\s<>\"']+", lambda m: put(m.group(0)), text)
    text = re.sub(r"[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}", lambda m: put(m.group(0)), text)
    text = re.sub(r"\b\d{9,14}\b", lambda m: put(m.group(0)), text)
    for brand in PROTECT:
        if brand in text:
            text = text.replace(brand, put(brand))
    return text, slots


def restore(text: str, slots: list[str]) -> str:
    def repl(m):
        i = int(m.group(1))
        return slots[i] if i < len(slots) else m.group(0)

    return re.sub(r"⟦\s*(\d+)\s*⟧", repl, text)


def polish(text: str) -> str:
    reps = [
        (r"(?i)\bcharbons? végétaux?\b", "charbon de bois"),
        (r"(?i)\bcharbon végétal\b", "charbon de bois"),
        (r"(?i)\bsur palettes\b", "par palette"),
        (r"(?i)\ben palettes\b", "par palette"),
        (r"(?i)\bpar palettes\b", "par palette"),
        (r"(?i)\bpellets\b", "granulés"),
        (r"(?i)\bpellet\b", "granulé"),
        (r"\bIVA\b", "TVA"),
        (r"(?i)\bbois de chauffage de hêtre\b", "bois de hêtre"),
        (r"(?i)\bjambes? de (?:haricots|fèves)\b", "bois de hêtre"),
        (r"(?i)\bhêtre\b", "hêtre"),
    ]
    # Keep certification wording that polish would damage: restore EN PLUS after pellet rewrite.
    out = text
    for pat, rep in reps:
        out = re.sub(pat, rep, out)
    # "granulés" lowercased inside EN PLUS phrases is wrong if we replaced Pellets in a brand.
    out = out.replace("EN PLUS A1", "EN PLUS A1")
    out = re.sub(r"\s+", " ", out).strip() if "\n" not in text else out
    # Don't collapse whitespace of HTML-ish multiline translations; only collapse if original was single line.
    if "\n" not in text:
        out = re.sub(r"\s+", " ", out).strip()
    return out


def google(text: str) -> str:
    import translators as ts

    last = None
    for engine in ("google", "alibaba"):
        for attempt in range(4):
            try:
                out = ts.translate_text(text, translator=engine, from_language="es", to_language="fr")
                if out and out.strip():
                    return out
            except Exception as e:
                last = e
                time.sleep(1.5 * (attempt + 1))
        time.sleep(1)
    raise RuntimeError(f"translation failed: {last}")


def translate_plain(text: str) -> str:
    global _dirty
    key = text.strip()
    if not key:
        return text
    if not re.search(r"[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]", key):
        return text
    if key in _cache:
        return _cache[key]
    protected, slots = protect(key)
    # Chunk long strings on paragraph boundaries.
    if len(protected) > 1800:
        parts = re.split(r"(\n\s*\n)", protected)
        buf = ""
        out_parts = []
        for part in parts:
            if len(buf) + len(part) > 1600 and buf:
                out_parts.append(google(buf))
                time.sleep(0.25)
                buf = part
            else:
                buf += part
        if buf:
            out_parts.append(google(buf))
            time.sleep(0.25)
        raw = "".join(out_parts)
    else:
        raw = google(protected)
        time.sleep(0.15)
    result = polish(restore(raw, slots))
    _cache[key] = result
    _dirty += 1
    if _dirty % 25 == 0:
        save_cache(_cache)
        print(f"  cache {_dirty} new / {len(_cache)} total", flush=True)
    return result


def translate_html(html: str) -> str:
    if not html or not html.strip():
        return ""
    soup = BeautifulSoup(f"<div id='root'>{html}</div>", "lxml")
    root = soup.select_one("#root")
    if root is None:
        return html
    nodes = []
    for node in root.descendants:
        if isinstance(node, NavigableString):
            parent = node.parent.name if node.parent else ""
            if parent in ("script", "style"):
                continue
            raw = str(node)
            if raw.strip() and re.search(r"[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]", raw):
                nodes.append(node)
    # Translate unique strings.
    unique = []
    seen = set()
    for n in nodes:
        t = str(n)
        if t not in seen:
            seen.add(t)
            unique.append(t)
    mapping = {}
    # Batch short unique strings.
    batch: list[str] = []
    batch_len = 0

    def flush():
        nonlocal batch, batch_len
        if not batch:
            return
        pending = [b for b in batch if b.strip() not in _cache]
        if pending:
            protected_slots = [protect(b.strip()) for b in pending]
            joined = "\n[[[SEG]]]\n".join(p[0] for p in protected_slots)
            try:
                raw = google(joined)
                parts = re.split(r"\s*\[\[\[SEG\]\]\]\s*", raw)
                if len(parts) != len(pending):
                    raise ValueError(f"split {len(parts)} != {len(pending)}")
                for src, part, slots in zip(pending, parts, (s for _, s in protected_slots)):
                    _cache[src.strip()] = polish(restore(part.strip(), slots))
                global _dirty
                _dirty += len(pending)
                if _dirty % 25 < len(pending):
                    save_cache(_cache)
            except Exception as e:
                print("  batch fallback", e, flush=True)
                for src in pending:
                    translate_plain(src)
            time.sleep(0.2)
        for b in batch:
            mapping[b] = _cache.get(b.strip(), b)
        batch = []
        batch_len = 0

    for t in unique:
        if t.strip() in _cache:
            mapping[t] = _cache[t.strip()]
            continue
        if len(t) > 900:
            mapping[t] = translate_plain(t)
            continue
        if batch_len + len(t) > 1400 or len(batch) >= 12:
            flush()
        batch.append(t)
        batch_len += len(t)
    flush()
    for n in nodes:
        src = str(n)
        if src in mapping:
            n.replace_with(mapping[src])
    # Drop forms: the French site has its own checkout, contact and account forms.
    for form in root.select("form"):
        form.decompose()
    return root.decode_contents()


def infer_categories(product: dict, listed: dict[str, set[str]]) -> list[str]:
    slug = product["sourceSlug"]
    found = [CATS[s]["slug"] for s, slugs in ((k, listed[k]) for k in CATS) if slug in slugs]
    # Keep parent+child as listed.
    if found:
        return found
    name = product["name"].lower()
    crumbs = " ".join(b["name"].lower() for b in product.get("breadcrumbs") or [])
    blob = name + " " + crumbs

    def add(source_key: str, acc: list[str]):
        sl = CATS[source_key]["slug"]
        if sl not in acc:
            acc.append(sl)

    acc: list[str] = []
    if "briqueta" in blob:
        add("briquetas", acc)
    elif "pellet" in blob:
        add("pellets", acc)
    elif "carbón" in blob or "carbon" in blob:
        add("carbon", acc)
        if "mineral" in blob or "fragua" in blob:
            add("carbon/carbon-mineral", acc)
        elif "hosteler" in blob:
            add("carbon/carbon-para-hosteleria", acc)
        elif "barbacoa" in blob or "autoencend" in blob:
            add("carbon/parabarbacoa", acc)
        else:
            add("carbon/carbon-vegetal", acc)
    elif "leña" in blob or "lena" in blob or "palet de leña" in blob:
        add("lena", acc)
        if "saco" in blob or "paquete" in blob:
            add("lena/lenaempaquetada", acc)
        elif "palet" in blob or "granel" in blob or "m3" in blob:
            add("lena/lenagranel", acc)
    elif any(k in blob for k in ["gel", "cerilla", "astilla", "piña", "pina", "enciende", "pastilla", "sarmiento", "serrín", "serrin"]):
        add("paraencender", acc)
    else:
        add("varios", acc)
    return acc


def sample_shipping(skus: list[str]) -> dict:
    samples = {}
    if SHIP_PATH.exists():
        samples = json.loads(SHIP_PATH.read_text())
    todo = [s for s in skus if s and s not in samples]
    if not todo:
        return samples

    def one(sku: str):
        def req(url, data=None):
            raw = None if data is None else data.encode()
            r = urllib.request.Request(
                url,
                data=raw,
                headers={"User-Agent": "Mozilla/5.0", "Content-Type": "application/json"},
            )
            with urllib.request.urlopen(r, timeout=40) as resp:
                return json.loads(resp.read().decode())

        try:
            cart = req("https://tiendabiomasa.com/rest/V1/guest-carts", "")
            req(
                f"https://tiendabiomasa.com/rest/V1/guest-carts/{cart}/items",
                json.dumps({"cartItem": {"sku": sku, "qty": 1, "quote_id": cart}}),
            )
            body = json.dumps(
                {
                    "address": {
                        "country_id": "ES",
                        "postcode": "12001",
                        "region": "Castellon",
                        "region_id": 144,
                        "city": "Castellon",
                    }
                }
            )
            methods = req(
                f"https://tiendabiomasa.com/rest/V1/guest-carts/{cart}/estimate-shipping-methods",
                body,
            )
            home = [m for m in methods if m.get("carrier_code") != "freeshipping"]
            price = home[0]["price_incl_tax"] if home else None
            return sku, price
        except Exception as e:
            return sku, f"err:{type(e).__name__}"

    print(f"sampling shipping for {len(todo)} skus", flush=True)
    with ThreadPoolExecutor(4) as ex:
        futs = [ex.submit(one, s) for s in todo]
        done = 0
        for fut in as_completed(futs):
            sku, price = fut.result()
            samples[sku] = price
            done += 1
            if done % 10 == 0:
                print(f"  shipping {done}/{len(todo)}", flush=True)
                SHIP_PATH.write_text(json.dumps(samples, ensure_ascii=False, indent=2))
    SHIP_PATH.write_text(json.dumps(samples, ensure_ascii=False, indent=2))
    return samples


def main():
    data = json.loads(SRC.read_text())
    listed = {k: {p["slug"] for p in []} for k in CATS}
    # rebuild from categories
    by_source = {c["sourceSlug"]: c for c in data["categories"]}
    for key in CATS:
        cat = by_source.get(key)
        listed[key] = {p["slug"] for p in (cat["products"] if cat else [])}

    skus = []
    for p in data["products"]:
        if p.get("sku"):
            skus.append(p["sku"])
        for v in p.get("variants") or []:
            if v.get("sku"):
                skus.append(v["sku"])
    shipping = sample_shipping(skus)

    products_out = []
    used_slugs = set()
    source_to_slug = {}

    print("translating products", flush=True)
    for p in data["products"]:
        name = translate_plain(p["name"])
        base = slugify(name)
        slug = base
        n = 2
        while slug in used_slugs:
            slug = f"{base}-{n}"
            n += 1
        used_slugs.add(slug)
        source_to_slug[p["sourceSlug"]] = slug
        variants = []
        for v in p.get("variants") or []:
            label = translate_plain(v["label"])
            sample = shipping.get(v.get("sku"))
            ship = sample if isinstance(sample, (int, float)) else None
            variants.append(
                {
                    "id": v["id"],
                    "sku": v.get("sku") or "",
                    "attribute": "Type de palette" if "palet" in (v.get("attribute") or "").lower() or "tipo" in (v.get("attributeCode") or "") else translate_plain(v.get("attribute") or "Option"),
                    "label": label,
                    "price": v.get("price"),
                    "images": v.get("images") or [],
                    "shipQty1": ship,
                    "forcePallet": True,
                }
            )
        tiers = []
        for t in p.get("tiers") or []:
            tiers.append(
                {
                    "qty": t["qty"],
                    "unitPrice": t["unitPrice"],
                    "savingsPercent": t.get("savingsPercent") or 0,
                }
            )
        sample = shipping.get(p.get("sku"))
        ship = sample if isinstance(sample, (int, float)) else None
        force = bool(variants) or (ship == 0 and not tiers) or (p.get("weightKg") or 0) >= 500
        images = [{"src": src, "alt": name} for src in p.get("images") or [] if src and src.startswith("/media/")]
        if not images and variants:
            for v in variants:
                for src in v["images"]:
                    if src and src.startswith("/media/"):
                        images.append({"src": src, "alt": name})
                        break
        products_out.append(
            {
                "slug": slug,
                "sourceSlug": p["sourceSlug"],
                "sourceUrl": p["sourceUrl"],
                "sku": p.get("sku") or "",
                "name": name,
                "nameEs": p["name"],
                "price": p.get("price"),
                "inStock": p.get("inStock", True),
                "weightKg": p.get("weightKg"),
                "shortHtml": translate_html(p.get("shortHtml") or ""),
                "descriptionHtml": translate_html(p.get("descriptionHtml") or ""),
                "images": images,
                "categorySlugs": infer_categories(p, listed),
                "variants": variants,
                "tiers": tiers,
                "attributes": [
                    {"label": translate_plain(a["label"]), "value": translate_plain(a["value"])}
                    for a in p.get("attributes") or []
                ],
                "metaTitle": translate_plain(re.sub(r"\s*\|\s*Tienda Biomasa\s*$", "", p.get("metaTitle") or p["name"])),
                "metaDescription": translate_plain(p.get("metaDescription") or ""),
                "relatedSource": p.get("related") or [],
                "shipQty1": ship,
                "forcePallet": force,
            }
        )
        print(" ·", name, flush=True)

    for p in products_out:
        p["relatedSlugs"] = [source_to_slug[s] for s in p["relatedSource"] if s in source_to_slug]
        del p["relatedSource"]

    print("translating categories and pages", flush=True)
    categories_out = []
    for key, meta in CATS.items():
        src = by_source.get(key)
        desc = translate_html(src["descriptionHtml"]) if src else ""
        meta_title = translate_plain(re.sub(r"\s*\|\s*Tienda Biomasa\s*$", "", src["metaTitle"])) if src else meta["name"]
        meta_desc = translate_plain(src["metaDescription"]) if src and src.get("metaDescription") else ""
        slugs = []
        if src:
            for item in src["products"]:
                if item["slug"] in source_to_slug:
                    slugs.append(source_to_slug[item["slug"]])
        # Orphans assigned by infer_categories, appended if this is their category and not already listed.
        for prod in products_out:
            if meta["slug"] in prod["categorySlugs"] and prod["slug"] not in slugs:
                slugs.append(prod["slug"])
        categories_out.append(
            {
                "slug": meta["slug"],
                "sourceSlug": key,
                "name": meta["name"],
                "menu": meta["menu"],
                "parent": meta["parent"],
                "banner": meta["banner"],
                "descriptionHtml": desc,
                "productSlugs": slugs,
                "metaTitle": meta_title,
                "metaDescription": meta_desc,
            }
        )

    pages_out = []
    for page in data["pages"]:
        mapped = PAGES.get(page["sourceSlug"])
        if mapped:
            slug, title = mapped
        else:
            title = translate_plain(page["title"])
            slug = slugify(title)
        html = translate_html(page.get("html") or "")
        pages_out.append(
            {
                "slug": slug,
                "sourceSlug": page["sourceSlug"],
                "title": title,
                "html": html,
                "metaTitle": translate_plain(re.sub(r"\s*\|\s*Tienda Biomasa\s*$", "", page.get("metaTitle") or title)),
                "metaDescription": translate_plain(page.get("metaDescription") or ""),
            }
        )

    print("translating blog", flush=True)
    posts_out = []
    used_post = set()
    for post in data["posts"]:
        title = translate_plain(post["title"])
        base = slugify(title)
        slug = base
        n = 2
        while slug in used_post:
            slug = f"{base}-{n}"
            n += 1
        used_post.add(slug)
        posts_out.append(
            {
                "slug": slug,
                "sourceSlug": post["sourceSlug"],
                "title": title,
                "date": post.get("date") or "",
                "image": post.get("image") if (post.get("image") or "").startswith("/media/") else "",
                "tags": [translate_plain(t) for t in post.get("tags") or [] if t],
                "html": translate_html(post.get("html") or ""),
                "metaTitle": translate_plain(re.sub(r"\s*\|\s*Tienda Biomasa\s*$", "", post.get("metaTitle") or title)),
                "metaDescription": translate_plain(post.get("metaDescription") or ""),
            }
        )

    # Rewrite internal links now that slugs exist.
    link_map = {}
    for p in products_out:
        link_map[p["sourceSlug"]] = f"/p/{p['slug']}"
    for c in categories_out:
        link_map[c["sourceSlug"]] = f"/c/{c['slug']}"
        link_map[c["sourceSlug"] + ".html"] = f"/c/{c['slug']}"
    for page in pages_out:
        link_map[page["sourceSlug"]] = f"/info/{page['slug']}"
    for post in posts_out:
        link_map["noticias/post/" + post["sourceSlug"]] = f"/blog/{post['slug']}"

    def rewrite_links(html: str) -> str:
        if not html:
            return html

        def repl(m):
            href = m.group(1)
            path = re.sub(r"^https?://tiendabiomasa\.com", "", href).split("?")[0].strip("/")
            if path.endswith(".html"):
                path_html = path
                path = path[: -len(".html")]
            else:
                path_html = path
            for key in (path, path_html, href):
                if key in link_map:
                    return f'href="{link_map[key]}"'
            if path in ("noticias",):
                return 'href="/blog"'
            if path in ("contact", "contact/"):
                return 'href="/contact"'
            if path in ("",):
                return 'href="/"'
            return m.group(0)

        return re.sub(r'href="([^"]+)"', repl, html)

    for bucket in (products_out, pages_out, posts_out):
        for item in bucket:
            if "descriptionHtml" in item:
                item["descriptionHtml"] = rewrite_links(item["descriptionHtml"])
                item["shortHtml"] = rewrite_links(item.get("shortHtml") or "")
            if "html" in item:
                item["html"] = rewrite_links(item["html"])
    for c in categories_out:
        c["descriptionHtml"] = rewrite_links(c["descriptionHtml"])

    home_slugs = [source_to_slug[s] for s in data["home"]["homeProductSlugs"] if s in source_to_slug]

    catalog = {
        "store": {
            "name": "Tienda Biomasa",
            "legalName": LEGAL_NAME,
            "tradeName": TRADE_NAME,
            "legalForm": "SAS",
            "siren": "910 265 180",
            "siret": "910 265 180 00018",
            "vatNumber": "FR45910265180",
            "euid": "FR1203.910265180",
            "rcs": "910 265 180 RCS RODEZ",
            "address": LEGAL_ADDRESS,
            "email": "info@boisdechauffagebarthelemy.fr",
            "emailAlt": "info@boisdechauffagebarthelemy.fr",
            "warehouse": "SAINT-JUERY (France)",
            "logo": "/media/logo/default/logo_biomasa.png",
            "favicon": "/media/favicon/default/favicon.ico",
            "hero": "/media/wysiwyg/img_headerTiendaBiomasa.jpg",
            "metaTitle": "Boutique de bois de chauffage et de charbon. Spécialistes de la biomasse | Tienda Biomasa",
            "metaDescription": "Boutique de biomasse en ligne : charbon de bois, granulés, bois de chauffage et briquettes. Spécialistes du chauffage et du barbecue. Livraison gratuite.",
        },
        "reviews": REVIEWS,
        "categories": categories_out,
        "products": products_out,
        "pages": pages_out,
        "posts": posts_out,
        "homeProductSlugs": home_slugs[:8],
    }
    for key in ("categories", "products", "pages", "posts"):
        catalog[key] = apply_identity(catalog[key])
    CATALOG_PATH.write_text(json.dumps(catalog, ensure_ascii=False, indent=2))

    index = {
        "store": catalog["store"],
        "reviews": REVIEWS,
        "categories": [
            {k: c[k] for k in ("slug", "name", "menu", "parent", "banner", "productSlugs", "metaTitle", "metaDescription")}
            for c in categories_out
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
                    {k: v[k] for k in ("id", "sku", "attribute", "label", "price", "shipQty1", "forcePallet") if k in v}
                    | {"image": (v["images"][0] if v["images"] else "")}
                    for v in p["variants"]
                ],
                "tiers": p["tiers"],
                "shipQty1": p["shipQty1"],
                "forcePallet": p["forcePallet"],
                "relatedSlugs": p["relatedSlugs"],
            }
            for p in products_out
        ],
        "pages": [{"slug": p["slug"], "title": p["title"]} for p in pages_out],
        "posts": [
            {"slug": p["slug"], "title": p["title"], "date": p["date"], "image": p["image"], "excerpt": BeautifulSoup(p["html"], "lxml").get_text(" ", strip=True)[:220]}
            for p in posts_out
        ],
        "homeProductSlugs": home_slugs[:8],
    }
    INDEX_PATH.write_text(json.dumps(index, ensure_ascii=False, indent=2))

    CSV_PATH.parent.mkdir(parents=True, exist_ok=True)
    with CSV_PATH.open("w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(
            [
                "sku",
                "nom",
                "nom_es",
                "prix_ttc_eur",
                "prix_ht_eur",
                "categories",
                "poids_kg",
                "stock",
                "images",
                "variantes",
                "paliers_palette_qty",
                "url_source",
                "slug",
            ]
        )
        for p in products_out:
            ht = round(p["price"] / 1.21, 2) if p["price"] else ""
            imgs = ";".join(Path(i["src"]).name for i in p["images"])
            variants = " | ".join(f"{v['label']} ({v['sku']}) {v['price']}" for v in p["variants"])
            tiers = ";".join(str(t["qty"]) for t in p["tiers"])
            cats = " > ".join(p["categorySlugs"])
            w.writerow(
                [
                    p["sku"],
                    p["name"],
                    p["nameEs"],
                    f"{p['price']:.4f}" if p["price"] else "",
                    f"{ht:.2f}" if ht != "" else "",
                    cats,
                    p["weightKg"] if p["weightKg"] is not None else "",
                    "en stock" if p["inStock"] else "rupture",
                    imgs,
                    variants,
                    tiers,
                    p["sourceUrl"],
                    p["slug"],
                ]
            )
            for v in p["variants"]:
                vht = round(v["price"] / 1.21, 2) if v["price"] else ""
                vimgs = ";".join(Path(src).name for src in v["images"] if src)
                w.writerow(
                    [
                        v["sku"],
                        f"{p['name']} — {v['label']}",
                        f"{p['nameEs']} — {v['label']}",
                        f"{v['price']:.4f}" if v["price"] else "",
                        f"{vht:.2f}" if vht != "" else "",
                        cats,
                        p["weightKg"] if p["weightKg"] is not None else "",
                        "en stock" if p["inStock"] else "rupture",
                        vimgs or imgs,
                        v["label"],
                        "",
                        p["sourceUrl"],
                        p["slug"],
                    ]
                )
    save_cache(_cache)
    print("products", len(products_out), "pages", len(pages_out), "posts", len(posts_out))
    print("wrote", CATALOG_PATH, INDEX_PATH, CSV_PATH)


if __name__ == "__main__":
    main()
