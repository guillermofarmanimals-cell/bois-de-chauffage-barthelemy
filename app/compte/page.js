"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { formatEUR } from "../../lib/money";
import { pagePath, staticSite } from "../../lib/site";
import { demoCurrentUser, demoLogout, demoOrdersForCurrent } from "../../lib/demo-store";

export default function AccountPage() {
  const [user, setUser] = useState(undefined);
  const [orders, setOrders] = useState([]);
  useEffect(() => {
    if (staticSite) {
      setUser(demoCurrentUser());
      setOrders(demoOrdersForCurrent());
      return;
    }
    fetch("/api/auth").then((r) => r.json()).then((d) => setUser(d.user));
    fetch("/api/orders").then((r) => r.json()).then((d) => setOrders(d.orders || []));
  }, []);
  if (user === undefined) return <div className="wrap"><p>Chargement…</p></div>;
  if (!user) {
    return (
      <div className="wrap" style={{ padding: "24px 0 48px" }}>
        <h1 className="page-title">Compte</h1>
        <p>Connectez-vous pour voir vos commandes.</p>
        <Link className="btn" href="/compte/connexion">Connexion</Link>
      </div>
    );
  }
  return (
    <div className="wrap account-grid">
      <aside>
        <strong>{user.name}</strong>
        <p>{user.email}</p>
        <button className="btn light" type="button" onClick={async () => {
          if (staticSite) demoLogout();
          else await fetch("/api/auth", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ action: "logout" }) });
          location.href = pagePath("/");
        }}>Se déconnecter</button>
      </aside>
      <div>
        <h1 className="page-title">Mes commandes</h1>
        {orders.length === 0 && <p>Aucune commande pour le moment.</p>}
        {orders.map((o) => (
          <div className="box" key={o.id}>
            <strong>Commande {o.id}</strong>
            <div>{new Date(o.createdAt).toLocaleDateString("fr-FR")} — {o.status}</div>
            <div>{formatEUR(o.total)}</div>
            <Link href={`/commande/confirmation?order=${o.id}`}>Détail</Link>
          </div>
        ))}
      </div>
    </div>
  );
}
