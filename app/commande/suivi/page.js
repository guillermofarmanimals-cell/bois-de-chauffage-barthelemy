"use client";

import { useState } from "react";
import { formatEUR } from "../../../lib/money";
import { staticSite } from "../../../lib/site";
import { demoGetOrder } from "../../../lib/demo-store";

export default function TrackPage() {
  const [id, setId] = useState("");
  const [email, setEmail] = useState("");
  const [order, setOrder] = useState(null);
  const [error, setError] = useState("");
  async function submit(e) {
    e.preventDefault();
    if (staticSite) {
      const data = demoGetOrder(id, email);
      if (!data.order) {
        setOrder(null);
        setError(data.error || "Commande introuvable");
      } else {
        setError("");
        setOrder(data.order);
      }
      return;
    }
    const res = await fetch(`/api/orders?id=${encodeURIComponent(id)}&email=${encodeURIComponent(email)}`);
    const data = await res.json();
    if (!res.ok) {
      setOrder(null);
      setError(data.error || "Commande introuvable");
    } else {
      setError("");
      setOrder(data.order);
    }
  }
  return (
    <div className="wrap" style={{ maxWidth: 720, paddingBottom: 40 }}>
      <h1 className="page-title">Suivi de commande</h1>
      <form className="box" onSubmit={submit}>
        <label>Numéro de commande</label>
        <input required value={id} onChange={(e) => setId(e.target.value)} />
        <label>E-mail</label>
        <input required type="email" value={email} onChange={(e) => setEmail(e.target.value)} />
        <button className="btn" type="submit">Rechercher</button>
        {error && <p className="error">{error}</p>}
      </form>
      {order && (
        <div className="box">
          <p>Commande {order.id} — {order.status}</p>
          <p>Total {formatEUR(order.total)}</p>
          <ul>{order.lines.map((l) => <li key={l.sku}>{l.name} × {l.qty}</li>)}</ul>
        </div>
      )}
    </div>
  );
}
