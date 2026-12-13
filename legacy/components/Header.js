"use client";

import Link from "next/link";
import { useState } from "react";
import { useCart } from "./Providers";
import { formatEUR } from "../lib/money";
import { pagePath } from "../lib/site";

export default function Header({ store, categories, products }) {
  const cart = useCart();
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState(false);
  const [q, setQ] = useState("");
  const roots = categories.filter((c) => !c.parent);
  const preview = (cart?.lines || [])
    .map((l) => {
      const p = products.find((x) => x.slug === l.slug);
      return p ? { ...l, name: p.name, image: p.images?.[0]?.src, price: p.price } : null;
    })
    .filter(Boolean);

  return (
    <>
      <div className="topbar">
        <div className="wrap">
          <a href={store.whatsapp} target="_blank" rel="noreferrer">WhatsApp</a>
          <a href={`tel:${store.phoneTel}`}>{store.phoneDisplay}</a>
          <Link href="/contact">Contact</Link>
        </div>
      </div>
      <header className="header">
        <div className="wrap header-row">
          <button className="icon-btn burger" aria-label="Menu" onClick={() => setOpen((v) => !v)}>
            <svg width="22" height="16" viewBox="0 0 22 16" fill="none"><path d="M0 1h22M0 8h22M0 15h22" stroke="white" strokeWidth="2"/></svg>
          </button>
          <Link href="/" className="logo" aria-label="Tienda Biomasa accueil">
            <img src={store.logo} alt="Tienda Biomasa" />
          </Link>
          <ul className={open ? "nav open" : "nav"}>
            <li><Link href="/">Accueil</Link></li>
            {roots.map((c) => {
              const children = categories.filter((x) => x.parent === c.slug);
              return (
                <li key={c.slug}>
                  <Link href={`/c/${c.slug}`}>{c.menu}</Link>
                  {children.length > 0 && (
                    <div className="submenu">
                      {children.map((ch) => (
                        <Link key={ch.slug} href={`/c/${ch.slug}`}>{ch.name}</Link>
                      ))}
                    </div>
                  )}
                </li>
              );
            })}
            <li><Link href="/info/qui-sommes-nous">Qui sommes-nous</Link></li>
          </ul>
          <div className="tools">
            <button className="icon-btn" aria-label="Rechercher" onClick={() => setSearch((v) => !v)}>
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="white" strokeWidth="2"/><path d="M16 16l5 5" stroke="white" strokeWidth="2"/></svg>
            </button>
            <Link href="/compte" className="icon-btn" aria-label="Compte">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.2" stroke="white" strokeWidth="2"/><path d="M5 19c1.5-3 4-4.5 7-4.5S17.5 16 19 19" stroke="white" strokeWidth="2" strokeLinecap="round"/></svg>
            </Link>
            <div className="tool-wrap">
              <Link href="/panier" className="icon-btn" aria-label="Panier">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M6 7h15l-2 9H8L6 7z" stroke="white" strokeWidth="2"/><path d="M6 7L5 4H2" stroke="white" strokeWidth="2"/><circle cx="9" cy="20" r="1.4" fill="white"/><circle cx="17" cy="20" r="1.4" fill="white"/></svg>
                <span className="badge">{cart?.count || 0}</span>
              </Link>
              <div className="minicart">
                {preview.length === 0 && <p>Votre panier est vide.</p>}
                {preview.map((l) => (
                  <Link className="row" key={l.slug + (l.variantId || "")} href="/panier">
                    {l.image && <img src={l.image} alt="" />}
                    <span>{l.name}<br /><b>{formatEUR(l.price)}</b> × {l.qty}</span>
                  </Link>
                ))}
                <Link className="btn block" href="/panier">Voir le panier</Link>
              </div>
            </div>
          </div>
        </div>
        <div className={search ? "search-panel open" : "search-panel"}>
          <form className="wrap" action={pagePath("/recherche")} method="get">
            <input name="q" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Rechercher du bois, du charbon, des granulés…" aria-label="Recherche" />
            <button className="btn" type="submit">Rechercher</button>
          </form>
        </div>
      </header>
    </>
  );
}
