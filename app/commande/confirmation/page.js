"use client";

import { Suspense, useEffect, useState } from "react";
import { useSearchParams } from "next/navigation";
import Link from "next/link";
import { formatEUR } from "../../../lib/money";
import { staticSite } from "../../../lib/site";
import { demoGetOrder } from "../../../lib/demo-store";
import { company } from "../../../lib/company";

function Confirmation() {
  const params = useSearchParams();
  const id = params.get("order");
  const [order, setOrder] = useState(null);
  const [error, setError] = useState("");
  const [email, setEmail] = useState("");

  useEffect(() => {
    const saved = sessionStorage.getItem("tb-email") || "";
    if (saved) setEmail(saved);
    if (saved && id) {
      if (staticSite) {
        const data = demoGetOrder(id, saved);
        if (data.order) setOrder(data.order);
        else setError(data.error || "Commande introuvable");
        return;
      }
      fetch(`/api/orders?id=${encodeURIComponent(id)}&email=${encodeURIComponent(saved)}`)
        .then((r) => r.json().then((data) => ({ ok: r.ok, data })))
        .then(({ ok, data }) => {
          if (ok) setOrder(data.order);
          else setError(data.error || "Commande introuvable");
        });
    }
  }, [id]);

  async function load(e) {
    e?.preventDefault();
    if (!id) return;
    if (staticSite) {
      const data = demoGetOrder(id, email);
      if (!data.order) setError(data.error || "Commande introuvable");
      else {
        setOrder(data.order);
        setError("");
        sessionStorage.setItem("tb-email", email);
      }
      return;
    }
    const res = await fetch(`/api/orders?id=${encodeURIComponent(id)}&email=${encodeURIComponent(email)}`);
    const data = await res.json();
    if (!res.ok) setError(data.error || "Commande introuvable");
    else {
      setOrder(data.order);
      setError("");
      sessionStorage.setItem("tb-email", email);
    }
  }

  return (
    <div className="wrap" style={{ paddingBottom: 40, maxWidth: 820 }}>
      <h1 className="page-title">Commande {id || ""}</h1>
      {!order && (
        <form className="box" onSubmit={load}>
          <p>Indiquez l'e-mail utilisé pour la commande afin d'afficher le récapitulatif.</p>
          <label>E-mail</label>
          <input type="email" required value={email} onChange={(e) => setEmail(e.target.value)} />
          {error && <p className="error">{error}</p>}
          <button className="btn" type="submit">Voir la commande</button>
        </form>
      )}
      {order && (
        <div className="box">
          <p className="ok">Commande {order.id} — {order.status}.</p>
          {order.mode === "demo" && <p className="demo">Paiement simulé : aucun montant n'a été débité.</p>}
          {order.payment === "banktransfer" && (
            <p>
              Virement bancaire à l'ordre de {process.env.NEXT_PUBLIC_BANK_HOLDER || company.legalName}.
              {order.bank?.iban ? <> IBAN {order.bank.iban} {order.bank.bic && <>· BIC {order.bank.bic}</>}.</> : " Les coordonnées bancaires ne sont pas encore renseignées (BANK_IBAN)."}
              {" "}Indiquez la référence {order.id}.
            </p>
          )}
          {order.payment === "cashondelivery" && <p>Vous réglerez {formatEUR(order.total)} à la livraison (contre-remboursement).</p>}
          <div className="totals">
            {order.lines.map((l) => (
              <div key={l.sku + l.name}><span>{l.name} × {l.qty}</span><span>{formatEUR(l.lineTtc)}</span></div>
            ))}
            <div><span>Livraison</span><span>{order.shipping?.title} · {formatEUR(order.shipping?.amount || 0)}</span></div>
            <div><span>TVA</span><span>{formatEUR(order.tax)}</span></div>
            <div className="grand"><span>Total</span><span>{formatEUR(order.total)}</span></div>
          </div>
          <p>{staticSite ? "Un exemplaire est enregistré dans ce navigateur." : "Un exemplaire est enregistré sur le serveur de démonstration."} <Link href="/">Retour à la boutique</Link></p>
        </div>
      )}
    </div>
  );
}

export default function Page() {
  return <Suspense fallback={<div className="wrap"><p>Chargement…</p></div>}><Confirmation /></Suspense>;
}
