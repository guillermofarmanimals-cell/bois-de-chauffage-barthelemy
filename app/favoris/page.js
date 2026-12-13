"use client";

import { useCart } from "../../components/Providers";
import index from "../../lib/client-index";
import ProductCard from "../../components/ProductCard";

export default function WishlistPage() {
  const cart = useCart();
  const products = index.products.filter((p) => cart.wish.includes(p.slug));
  return (
    <div className="wrap" style={{ paddingBottom: 40 }}>
      <h1 className="page-title">Favoris</h1>
      {products.length === 0 && <p>Votre liste de favoris est vide.</p>}
      <div className="grid">{products.map((p) => <ProductCard key={p.slug} product={p} />)}</div>
    </div>
  );
}
