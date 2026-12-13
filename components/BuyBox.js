"use client";

import { useMemo, useState } from "react";
import { formatEUR } from "../lib/money";
import { prefixHtml } from "../lib/site";
import { useCart } from "./Providers";

export default function BuyBox({ product }) {
  const cart = useCart();
  const [image, setImage] = useState(0);
  const [qty, setQty] = useState(1);
  const [variantId, setVariantId] = useState(product.variants?.[0]?.id || "");
  const [note, setNote] = useState("");
  const variant = product.variants?.find((v) => v.id === variantId);
  const images = (variant?.images?.length ? variant.images : product.images.map((i) => i.src)).filter(Boolean);
  const unit = useMemo(() => {
    if (variant) return Number(variant.price);
    let price = Number(product.price);
    for (const tier of [...(product.tiers || [])].sort((a, b) => a.qty - b.qty)) {
      if (qty >= tier.qty) price = tier.unitPrice;
    }
    return price;
  }, [product, qty, variant]);

  function add(nextQty, nextVariant) {
    cart.add({ slug: product.slug, qty: nextQty, variantId: nextVariant || null });
    setNote("Ajouté au panier.");
  }

  return (
    <div className="product">
      <div className="gallery">
        <div className="main">
          {images[image] && <img src={images[image]} alt={product.name} />}
        </div>
        {images.length > 1 && (
          <div className="thumbs">
            {images.map((src, i) => (
              <button key={src + i} type="button" onClick={() => setImage(i)} aria-label={`Photo ${i + 1}`}>
                <img src={src} alt="" />
              </button>
            ))}
          </div>
        )}
      </div>
      <div>
        <h1>{product.name}</h1>
        <p className="price">{formatEUR(unit)}</p>
        <div className="prose" dangerouslySetInnerHTML={{ __html: prefixHtml(product.shortHtml || "") }} />
        <p className="stock">DISPONIBILITÉ : <b>{product.inStock ? "DISPONIBLE" : "RUPTURE"}</b></p>
        <p className="sku">CODE-BARRES : {variant?.sku || product.sku}</p>
        {product.tiers?.length > 0 && (
          <>
            <p className="notice">Achetez par palette, c'est moins cher et <span>la livraison est offerte</span></p>
            <p>Acheter par palettes :</p>
            {product.tiers.map((t) => (
              <button key={t.qty} className="tier" type="button" onClick={() => add(t.qty)}>
                <span>
                  <b>PALETTE {t.qty} UNITÉS</b>
                  <small style={{ display: "block" }}>Livraison offerte en péninsule</small>
                </span>
                <span className="right">
                  {formatEUR(t.unitPrice)}
                  <small>Prix à l'unité{Math.round((1 - t.unitPrice / product.price) * 100) > 0 ? ` · vous économisez ${Math.round((1 - t.unitPrice / product.price) * 100)} %` : ""}</small>
                </span>
              </button>
            ))}
          </>
        )}
        {product.variants?.length > 0 && (
          <label>
            {product.variants[0].attribute || "Option"}
            <select value={variantId} onChange={(e) => { setVariantId(e.target.value); setImage(0); }}>
              {product.variants.map((v) => (
                <option key={v.id} value={v.id}>{v.label} — {formatEUR(v.price)}</option>
              ))}
            </select>
          </label>
        )}
        <p>Acheter à l'unité :</p>
        <div className="qty-row">
          <input type="number" min="1" max="999" value={qty} onChange={(e) => setQty(Number(e.target.value))} aria-label="Quantité" />
          <button className="btn" type="button" disabled={!product.inStock} onClick={() => add(qty, variantId)}>
            Ajouter au panier
          </button>
        </div>
        <div className="qty-row">
          <button className="btn light" type="button" onClick={() => cart.toggleWish(product.slug)}>Favoris</button>
          <button className="btn light" type="button" onClick={() => cart.toggleCompare(product.slug)}>Comparer</button>
        </div>
        {note && <p className="ok">{note}</p>}
      </div>
    </div>
  );
}
