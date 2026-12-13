"use client";

import { Suspense, useMemo } from "react";
import { useSearchParams } from "next/navigation";
import index from "../../lib/client-index";
import ProductCard from "../../components/ProductCard";

function Results() {
  const q = (useSearchParams().get("q") || "").trim().toLowerCase();
  const products = useMemo(() => {
    if (!q) return [];
    return index.products.filter((p) => `${p.name} ${p.sku}`.toLowerCase().includes(q));
  }, [q]);
  return (
    <div className="wrap" style={{ paddingBottom: 40 }}>
      <h1 className="page-title">Recherche {q && `« ${q} »`}</h1>
      <p>{products.length} résultat{products.length > 1 ? "s" : ""}</p>
      <div className="grid">{products.map((p) => <ProductCard key={p.slug} product={p} />)}</div>
    </div>
  );
}

export default function SearchPage() {
  return <Suspense fallback={<div className="wrap"><p>Recherche…</p></div>}><Results /></Suspense>;
}
