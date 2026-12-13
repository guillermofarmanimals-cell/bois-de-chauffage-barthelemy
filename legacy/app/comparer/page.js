"use client";

import Link from "next/link";
import { useCart } from "../../components/Providers";
import index from "../../lib/client-index";
import { formatEUR } from "../../lib/money";

export default function ComparePage() {
  const cart = useCart();
  const products = index.products.filter((p) => cart.compare.includes(p.slug));
  return (
    <div className="wrap" style={{ paddingBottom: 40 }}>
      <h1 className="page-title">Comparer</h1>
      {products.length === 0 && <p>Aucun produit à comparer. Ajoutez-en depuis une fiche produit (4 maximum).</p>}
      <div className="grid">
        {products.map((p) => (
          <article key={p.slug} className="card">
            <Link href={`/p/${p.slug}`} className="photo">{p.images?.[0] && <img src={p.images[0].src} alt={p.name} />}</Link>
            <div className="body">
              <h3><Link href={`/p/${p.slug}`}>{p.name}</Link></h3>
              <div className="price">{formatEUR(p.price)}</div>
              <p>Poids : {p.weightKg ? `${p.weightKg} kg` : "—"}</p>
              <button className="btn light" type="button" onClick={() => cart.toggleCompare(p.slug)}>Retirer</button>
            </div>
          </article>
        ))}
      </div>
    </div>
  );
}
