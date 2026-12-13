"use client";

import Link from "next/link";
import { formatEUR } from "../lib/money";
import { useCart } from "./Providers";

function bestTier(product) {
  if (!product.tiers?.length) return null;
  return product.tiers.reduce((a, b) => (a.unitPrice < b.unitPrice ? a : b));
}

export default function ProductCard({ product }) {
  const cart = useCart();
  const tier = bestTier(product);
  const img = product.images?.[0]?.src;
  const from = product.variants?.length
    ? Math.min(...product.variants.map((v) => Number(v.price)))
    : null;

  return (
    <article className="card">
      <Link href={`/p/${product.slug}`} className="photo">
        {img && <img src={img} alt={product.images[0].alt || product.name} />}
      </Link>
      <div className="body">
        <h3><Link href={`/p/${product.slug}`}>{product.name}</Link></h3>
        <div className="price">
          {from != null ? <>À partir de {formatEUR(from)}</> : formatEUR(product.price)}
          {tier && <small>À la palette : {formatEUR(tier.unitPrice)}</small>}
        </div>
        {product.variants?.length > 0 ? (
          product.variants.map((v) => (
            <button
              key={v.id}
              className="btn light"
              type="button"
              onClick={() => cart.add({ slug: product.slug, variantId: v.id, qty: 1 })}
            >
              Palette {v.label} · {formatEUR(v.price)}
            </button>
          ))
        ) : (
          <button className="btn" type="button" onClick={() => cart.add({ slug: product.slug, qty: 1 })}>
            Ajouter au panier
          </button>
        )}
        <button className="btn light" type="button" onClick={() => cart.toggleWish(product.slug)}>
          {cart.wish.includes(product.slug) ? "Dans les favoris" : "Ajouter aux favoris"}
        </button>
      </div>
    </article>
  );
}
