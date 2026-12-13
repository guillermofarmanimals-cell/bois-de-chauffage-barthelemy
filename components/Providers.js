"use client";

import { createContext, useContext, useEffect, useMemo, useState } from "react";

const CartContext = createContext(null);
const KEYS = { cart: "tb-cart", wish: "tb-wish", compare: "tb-compare" };

function useStored(key) {
  const [items, setItems] = useState([]);
  const [ready, setReady] = useState(false);
  useEffect(() => {
    try {
      setItems(JSON.parse(localStorage.getItem(key) || "[]"));
    } catch {
      setItems([]);
    }
    setReady(true);
  }, [key]);
  useEffect(() => {
    if (ready) localStorage.setItem(key, JSON.stringify(items));
  }, [items, ready, key]);
  return [items, setItems];
}

export function Providers({ children }) {
  const [lines, setLines] = useStored(KEYS.cart);
  const [wish, setWish] = useStored(KEYS.wish);
  const [compare, setCompare] = useStored(KEYS.compare);

  const api = useMemo(
    () => ({
      lines,
      wish,
      compare,
      count: lines.reduce((s, l) => s + Number(l.qty || 0), 0),
      add(line) {
        setLines((prev) => {
          const idx = prev.findIndex((p) => p.slug === line.slug && (p.variantId || "") === (line.variantId || ""));
          if (idx >= 0) {
            const next = [...prev];
            next[idx] = { ...next[idx], qty: Math.min(999, Number(next[idx].qty) + Number(line.qty || 1)) };
            return next;
          }
          return [...prev, { slug: line.slug, variantId: line.variantId || null, qty: line.qty || 1 }];
        });
      },
      setQty(slug, variantId, qty) {
        setLines((prev) =>
          prev
            .map((l) => (l.slug === slug && (l.variantId || "") === (variantId || "") ? { ...l, qty: Number(qty) } : l))
            .filter((l) => l.qty > 0)
        );
      },
      remove(slug, variantId) {
        setLines((prev) => prev.filter((l) => !(l.slug === slug && (l.variantId || "") === (variantId || ""))));
      },
      clear() {
        setLines([]);
      },
      toggleWish(slug) {
        setWish((prev) => (prev.includes(slug) ? prev.filter((s) => s !== slug) : [...prev, slug]));
      },
      toggleCompare(slug) {
        setCompare((prev) => {
          if (prev.includes(slug)) return prev.filter((s) => s !== slug);
          return [...prev, slug].slice(0, 4);
        });
      },
    }),
    [lines, wish, compare, setLines, setWish, setCompare]
  );

  return <CartContext.Provider value={api}>{children}</CartContext.Provider>;
}

export function useCart() {
  return useContext(CartContext);
}
