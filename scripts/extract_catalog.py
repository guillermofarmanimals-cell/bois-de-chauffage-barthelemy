#!/usr/bin/env python3
"""Extract the public Tienda Biomasa catalog from saved HTML (or live pages).

Reads /tmp/biomasa-crawl/html/*.html when present, otherwise this script is
meant to be re-run after a crawl. Writes data/source/es.json and downloads
images into public/media.
"""
from __future__ import annotations

import hashlib
import json
import re
import ssl
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from html import unescape
from pathlib import Path

from bs4 import BeautifulSoup

ROOT = Path(__file__).resolve().parents[1]
HTML_DIR = Path("/tmp/biomasa-crawl/html")
OUT = ROOT / "data" / "source" / "es.json"
MEDIA = ROOT / "public" / "media"
BASE = "https://tiendabiomasa.com"

SKIP_PAGE_SLUGS = {
    "no-route",
    "test",
    "home",
    "porto_home_20",
    "about-porto",
    "about-porto-20",
    "privacy-policy-cookie-restriction-mode",  # Magento default stub; real policy is /lopd and /cookies
}


def soup_of(html: str) -> BeautifulSoup:
    return BeautifulSoup(html, "lxml")


def clean_text(s: str) -> str:
    return re.sub(r"\s+", " ", unescape(s or "")).strip()


def slug_from_url(url: str) -> str:
    path = url.split("?")[0].rstrip("/")
    path = re.sub(r"^https?://[^/]+", "", path)
    path = path.strip("/")
    if path.endswith(".html"):
        path = path[: -len(".html")]
    return path or "home"


def meta(soup: BeautifulSoup, name: str) -> str:
    tag = soup.find("meta", attrs={"name": name})
    if tag and tag.get("content"):
        return clean_text(tag["content"])
    return ""


def abs_url(src: str) -> str:
    if not src:
        return ""
    src = unescape(src).strip().strip("'\"")
    if src.startswith("//"):
        return "https:" + src
    if src.startswith("/"):
        return BASE + src
    return src


def original_product_image(url: str) -> str:
    """Prefer the uncached catalog file over Magento's cache rendition."""
    m = re.search(r"/media/catalog/product/cache/[a-f0-9]+/(.+)$", url, re.I)
    if m:
        return f"{BASE}/media/catalog/product/{m.group(1).split('?')[0]}"
    return url.split("?")[0]


def local_media_path(url: str) -> str | None:
    """Map a tiendabiomasa media URL to /media/... inside the project."""
    url = url.split("?")[0]
    m = re.search(r"/media/(.+)$", url)
    if not m:
        return None
    rel = m.group(1)
    rel = re.sub(r"\.renditions/", "", rel)
    return "/media/" + rel


def html_fragment(node) -> str:
    if node is None:
        return ""
    # Drop scripts and Magento init widgets.
    for bad in node.select("script, style, noscript"):
        bad.decompose()
    raw = node.decode_contents()
    raw = re.sub(r"\sdata-mage-init=\"[^\"]*\"", "", raw)
    raw = re.sub(r"\sdata-appearance=\"[^\"]*\"", "", raw)
    return raw.strip()


def load_pages():
    pages = []
    if not HTML_DIR.exists():
        raise SystemExit(f"Missing crawl directory {HTML_DIR}")
    for urlf in HTML_DIR.glob("*.url"):
        lines = urlf.read_text(errors="replace").splitlines()
        url = lines[0].strip()
        html_path = HTML_DIR / urlf.name.replace(".url", "")
        if not html_path.exists():
            continue
        html = html_path.read_text(errors="replace")
        pages.append((url, html))
    return pages


def parse_product(url: str, html: str) -> dict | None:
    if "product-info-main" not in html or "product-info-price" not in html:
        return None
    soup = soup_of(html)
    h1 = soup.select_one("h1.page-title span") or soup.select_one("h1")
    if not h1:
        return None
    name = clean_text(h1.get_text(" ", strip=True))
    sku_el = soup.select_one("[itemprop=sku]")
    sku = clean_text(sku_el.get_text()) if sku_el else ""
    price_el = soup.select_one(".product-info-price [data-price-type=finalPrice]") or soup.select_one(
        "[data-price-type=finalPrice]"
    )
    price = float(price_el["data-price-amount"]) if price_el and price_el.get("data-price-amount") else None
    stock_el = soup.select_one(".stock")
    in_stock = True
    stock_label = "Disponible"
    if stock_el:
        stock_label = clean_text(stock_el.get_text(" ", strip=True))
        in_stock = "unavailable" not in " ".join(stock_el.get("class") or []) and "agot" not in stock_label.lower()
    weight = None
    attributes = []
    for tr in soup.select("#product-attribute-specs-table tr"):
        th, td = tr.select_one("th"), tr.select_one("td")
        if not th or not td:
            continue
        label, value = clean_text(th.get_text()), clean_text(td.get_text())
        attributes.append({"label": label, "value": value})
        if re.search(r"peso", label, re.I):
            m = re.search(r"(\d+(?:[.,]\d+)?)", value)
            if m:
                weight = float(m.group(1).replace(",", "."))
    crumbs = []
    for a in soup.select(".breadcrumbs a"):
        crumbs.append({"name": clean_text(a.get_text()), "url": a.get("href") or ""})
    short = soup.select_one(".product.attribute.overview .value") or soup.select_one(".product-info-main .overview")
    desc = soup.select_one("#description .value") or soup.select_one("#description")
    images = []
    seen = set()
    for m in re.findall(r'"full"\s*:\s*"(https?:\\/\\/[^"]+)"', html):
        full = original_product_image(m.encode().decode("unicode_escape"))
        if full not in seen:
            seen.add(full)
            images.append(full)
    if not images:
        for img in soup.select(".gallery-placeholder img, .product.media img, .fotorama__img"):
            src = img.get("src") or ""
            if "/catalog/product/" in src:
                full = original_product_image(abs_url(src))
                if full not in seen:
                    seen.add(full)
                    images.append(full)
    tiers = []
    m = re.search(r'"tierPrices"\s*:\s*(\[.*?\])\s*\}', html)
    if m:
        try:
            for t in json.loads(m.group(1)):
                tiers.append(
                    {
                        "qty": int(t["qty"]),
                        "unitPrice": float(t["price"]),
                        "unitPriceHt": float(t.get("basePrice") or 0),
                    }
                )
        except json.JSONDecodeError:
            pass
    # Savings percentages printed next to pallet rows.
    savings = [int(x) for x in re.findall(r'class="percentage">\s*(\d+)\s*%', html)]
    for i, t in enumerate(tiers):
        t["savingsPercent"] = savings[i] if i < len(savings) else 0
        t["freeShippingPeninsula"] = True
    variants = []
    cfg = re.search(r'"spConfig"\s*:\s*(\{.*?\})\s*,\s*"gallerySwitchStrategy"', html, re.S)
    if cfg:
        try:
            data = json.loads(cfg.group(1))
        except json.JSONDecodeError:
            data = None
        if data:
            attrs = data.get("attributes") or {}
            option_prices = data.get("optionPrices") or {}
            skus = data.get("sku") or {}
            images_by = data.get("images") or {}
            index = data.get("index") or {}
            # One attribute in this catalog (tipo de palet / tamaño).
            for attr in attrs.values():
                for opt in attr.get("options") or []:
                    pids = opt.get("products") or []
                    if not pids:
                        continue
                    pid = str(pids[0])
                    op = option_prices.get(pid) or {}
                    final = (op.get("finalPrice") or {}).get("amount")
                    imgs = []
                    for im in images_by.get(pid) or []:
                        if im.get("full"):
                            imgs.append(original_product_image(im["full"]))
                        elif im.get("img"):
                            imgs.append(original_product_image(im["img"]))
                    variants.append(
                        {
                            "id": pid,
                            "sku": skus.get(pid) or "",
                            "attribute": attr.get("label") or "",
                            "attributeCode": attr.get("code") or "",
                            "label": opt.get("label") or "",
                            "price": final,
                            "images": imgs,
                        }
                    )
    related = []
    for a in soup.select(".block.related a.product-item-link, .block.upsell a.product-item-link"):
        href = a.get("href") or ""
        if href:
            related.append(slug_from_url(href))
    return {
        "sourceUrl": url.split("?")[0],
        "sourceSlug": slug_from_url(url),
        "name": name,
        "sku": sku,
        "price": price,
        "inStock": in_stock,
        "stockLabel": stock_label,
        "weightKg": weight,
        "attributes": attributes,
        "breadcrumbs": crumbs,
        "shortHtml": html_fragment(short),
        "descriptionHtml": html_fragment(desc),
        "images": images,
        "tiers": tiers,
        "variants": variants,
        "related": related,
        "metaTitle": clean_text(soup.title.get_text()) if soup.title else name,
        "metaDescription": meta(soup, "description"),
    }


def parse_category(url: str, html: str) -> dict | None:
    if "catalogsearch" in url:
        return None
    soup = soup_of(html)
    if not soup.select_one(".category-view, .page-products, #layer-product-list"):
        return None
    if soup.select_one(".product-info-main"):
        return None
    h1 = soup.select_one("h1")
    name = clean_text(h1.get_text()) if h1 else slug_from_url(url)
    desc = soup.select_one(".category-description")
    products = []
    for a in soup.select("a.product-item-link"):
        href = a.get("href") or ""
        if not href or "javascript" in href:
            continue
        products.append({"slug": slug_from_url(href), "name": clean_text(a.get_text())})
    # unique preserve order
    seen = set()
    ordered = []
    for p in products:
        if p["slug"] in seen:
            continue
        seen.add(p["slug"])
        ordered.append(p)
    image = ""
    img = soup.select_one(".category-image img, .category-view img")
    if img and img.get("src"):
        image = abs_url(img["src"])
    return {
        "sourceUrl": url.split("?")[0],
        "sourceSlug": slug_from_url(url),
        "name": name,
        "descriptionHtml": html_fragment(desc),
        "image": image,
        "products": ordered,
        "metaTitle": clean_text(soup.title.get_text()) if soup.title else name,
        "metaDescription": meta(soup, "description"),
    }


def parse_post(url: str, html: str) -> dict | None:
    if "/noticias/post/" not in url:
        return None
    soup = soup_of(html)
    h1 = soup.select_one("h1")
    title = clean_text(h1.get_text()) if h1 else ""
    if not title:
        return None
    body = soup.select_one(".post-description") or soup.select_one(".post-content") or soup.select_one("article")
    date_el = soup.select_one(".post-date, time, .post-posed-date")
    date = ""
    if date_el:
        date = date_el.get("datetime") or clean_text(date_el.get_text())
    img = soup.select_one(".post-featured-image img, .post-image img, article img")
    image = abs_url(img.get("src")) if img and img.get("src") else ""
    tags = [clean_text(a.get_text()) for a in soup.select(".post-tags a, .tags a")]
    return {
        "sourceUrl": url.split("?")[0],
        "sourceSlug": slug_from_url(url).split("noticias/post/")[-1],
        "title": title,
        "date": date,
        "image": image,
        "tags": tags,
        "html": html_fragment(body),
        "metaTitle": clean_text(soup.title.get_text()) if soup.title else title,
        "metaDescription": meta(soup, "description"),
    }


def parse_cms(url: str, html: str) -> dict | None:
    path = slug_from_url(url)
    if path in SKIP_PAGE_SLUGS:
        return None
    if any(x in url for x in ["/customer/", "/checkout", "/catalogsearch", "/wishlist", "/noticias"]):
        return None
    soup = soup_of(html)
    if soup.select_one(".product-info-main") or soup.select_one(".category-view"):
        return None
    main = soup.select_one(".column.main") or soup.select_one(".page-main")
    if not main:
        return None
    h1 = main.select_one("h1") or soup.select_one("h1")
    title = clean_text(h1.get_text()) if h1 else (clean_text(soup.title.get_text()) if soup.title else path)
    text_len = len(clean_text(main.get_text(" ", strip=True)))
    if text_len < 40:
        return None
    return {
        "sourceUrl": url.split("?")[0],
        "sourceSlug": path,
        "title": title,
        "html": html_fragment(main),
        "metaTitle": clean_text(soup.title.get_text()) if soup.title else title,
        "metaDescription": meta(soup, "description"),
    }


def parse_home(html: str) -> dict:
    soup = soup_of(html)
    reviews = []
    seen = set()
    for t in soup.select(".testimonial"):
        text = clean_text(t.get_text(" ", strip=True))
        if not text or text in seen:
            continue
        seen.add(text)
        author = ""
        strong = t.select_one("strong, .author, .name")
        if strong:
            author = clean_text(strong.get_text())
        reviews.append({"text": text, "author": author})
    news = []
    for a in soup.select("a.product-item-link"):
        href = a.get("href") or ""
        if href:
            news.append(slug_from_url(href))
    # preserve order unique — first block is "novedades"
    ordered = []
    s = set()
    for n in news:
        if n in s:
            continue
        s.add(n)
        ordered.append(n)
    return {"reviewTexts": reviews, "homeProductSlugs": ordered[:12]}


def collect_media(products, categories, posts, pages, home_html: str) -> set[str]:
    urls = set()
    extras = [
        f"{BASE}/media/logo/default/logo_biomasa.png",
        f"{BASE}/media/favicon/default/favicon.ico",
        f"{BASE}/media/wysiwyg/icono_whatsapp.png",
        f"{BASE}/media/wysiwyg/iconParticulares.png",
        f"{BASE}/media/wysiwyg/iconEmpresas.png",
        f"{BASE}/media/wysiwyg/confianzaOnlineTiendaBiomasa.png",
        f"{BASE}/media/wysiwyg/envioGratuito.png",
        f"{BASE}/media/wysiwyg/sinPedidoMinimo.png",
        f"{BASE}/media/wysiwyg/AsesoriamientoGratuito.png",
        f"{BASE}/media/wysiwyg/envioEspana.png",
        f"{BASE}/media/wysiwyg/pagoOnline.png",
        f"{BASE}/media/wysiwyg/img_headerTiendaBiomasa.jpg",
        f"{BASE}/media/wysiwyg/bannerBiomasa.jpg",
        f"{BASE}/media/wysiwyg/lenaTiendaBiomasa.jpg",
        f"{BASE}/media/wysiwyg/carbonTiendaBiomasa.jpg",
        f"{BASE}/media/wysiwyg/pelletTiendaBiomasa.jpg",
        f"{BASE}/media/wysiwyg/briquetasTiendaBiomasa.jpg",
        f"{BASE}/media/wysiwyg/EnviosTiendaBiomasa.jpg",
        f"{BASE}/media/wysiwyg/footerBiomasa.jpg",
        f"{BASE}/media/catalog/category/BannerLena_2.jpg",
        f"{BASE}/media/catalog/category/BannerBriquetes_2.jpg",
        f"{BASE}/media/catalog/category/BannerPellets.jpg",
        f"{BASE}/media/catalog/category/BannerCarbon_1.jpg",
    ]
    urls.update(extras)
    for p in products:
        urls.update(p["images"])
        for v in p["variants"]:
            urls.update(v["images"])
    for c in categories:
        if c.get("image"):
            urls.add(c["image"])
    for post in posts:
        if post.get("image"):
            urls.add(abs_url(post["image"]))
    blob = home_html
    for src in re.findall(r'(?:src|data-src)="([^"]+\.(?:png|jpe?g|webp|gif|svg|ico))"', blob, re.I):
        if "/media/" in src:
            urls.add(abs_url(src))
    # images inside descriptions
    for obj in products + pages + posts:
        raw = obj.get("descriptionHtml") or obj.get("html") or obj.get("shortHtml") or ""
        for src in re.findall(r'(?:src|data-src)="([^"]+)"', raw, re.I):
            if "/media/" in src or "tiendabiomasa.com" in src:
                urls.add(abs_url(src))
    return {u for u in urls if u.startswith("http")}


def download_one(url: str) -> tuple[str, str]:
    candidates = [url]
    orig = original_product_image(url)
    if orig != url:
        candidates = [orig, url]
    last_err = ""
    for cand in candidates:
        rel = local_media_path(cand) or local_media_path(url)
        if not rel:
            return url, "skip-nonlocal"
        dest = ROOT / "public" / rel.lstrip("/")
        if dest.exists() and dest.stat().st_size > 400:
            return rel, "exists"
        dest.parent.mkdir(parents=True, exist_ok=True)
        req = urllib.request.Request(cand, headers={"User-Agent": "Mozilla/5.0"})
        try:
            with urllib.request.urlopen(req, timeout=40) as resp:
                data = resp.read()
            if len(data) < 80:
                last_err = "tiny"
                continue
            dest.write_bytes(data)
            return rel, "ok"
        except Exception as e:
            last_err = str(e)[:80]
    return url, "err " + last_err


def rewrite_html_images(html: str) -> str:
    def repl(m):
        src = m.group(1)
        full = abs_url(src)
        orig = original_product_image(full)
        local = local_media_path(orig) or local_media_path(full)
        if not local:
            return m.group(0)
        return m.group(0).replace(src, local)

    return re.sub(r'(src|data-src)="([^"]+)"', lambda m: f'{m.group(1)}="{_localise(m.group(2))}"', html)


def _localise(src: str) -> str:
    full = abs_url(src)
    orig = original_product_image(full)
    return local_media_path(orig) or local_media_path(full) or src


def main():
    pages_raw = load_pages()
    products = []
    categories = []
    posts = []
    cms = []
    home_html = ""
    seen_p, seen_c, seen_post, seen_cms = set(), set(), set(), set()
    for url, html in pages_raw:
        if url.rstrip("/").endswith("tiendabiomasa.com") or url.rstrip("/") == BASE:
            home_html = html
        prod = parse_product(url, html)
        if prod and prod["sourceSlug"] not in seen_p:
            seen_p.add(prod["sourceSlug"])
            products.append(prod)
            continue
        cat = parse_category(url, html)
        if cat and cat["sourceSlug"] not in seen_c:
            seen_c.add(cat["sourceSlug"])
            categories.append(cat)
            continue
        post = parse_post(url, html)
        if post and post["sourceSlug"] not in seen_post:
            seen_post.add(post["sourceSlug"])
            posts.append(post)
            continue
        page = parse_cms(url, html)
        if page and page["sourceSlug"] not in seen_cms and page["sourceSlug"] not in seen_p:
            seen_cms.add(page["sourceSlug"])
            cms.append(page)
    home = parse_home(home_html) if home_html else {"reviewTexts": [], "homeProductSlugs": []}
    media = collect_media(products, categories, posts, cms, home_html)
    print(f"products={len(products)} categories={len(categories)} posts={len(posts)} cms={len(cms)} media={len(media)}")
    ok = err = 0
    with ThreadPoolExecutor(12) as ex:
        futs = [ex.submit(download_one, u) for u in sorted(media)]
        for fut in as_completed(futs):
            rel, status = fut.result()
            if status.startswith("err"):
                err += 1
                print("IMG", status, rel[:120])
            else:
                ok += 1
    print("images ok", ok, "err", err)

    def walk(obj):
        if isinstance(obj, dict):
            return {k: walk(v) for k, v in obj.items()}
        if isinstance(obj, list):
            return [walk(v) for v in obj]
        if isinstance(obj, str) and ("<" in obj and "src=" in obj):
            return rewrite_html_images(obj)
        return obj

    # Rewrite product image URLs to local paths (keep remote as fallback key).
    for p in products:
        p["images"] = [local_media_path(original_product_image(u)) or u for u in p["images"]]
        for v in p["variants"]:
            v["images"] = [local_media_path(original_product_image(u)) or u for u in v["images"]]
    for c in categories:
        if c.get("image"):
            c["image"] = local_media_path(c["image"]) or c["image"]
    for post in posts:
        if post.get("image"):
            post["image"] = local_media_path(abs_url(post["image"])) or post["image"]

    data = {
        "products": walk(products),
        "categories": walk(categories),
        "posts": walk(posts),
        "pages": walk(cms),
        "home": home,
    }
    OUT.parent.mkdir(parents=True, exist_ok=True)
    OUT.write_text(json.dumps(data, ensure_ascii=False, indent=2))
    print("wrote", OUT, "bytes", OUT.stat().st_size)


if __name__ == "__main__":
    main()
