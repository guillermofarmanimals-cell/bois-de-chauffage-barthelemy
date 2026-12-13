"use client";

import { useState } from "react";
import Link from "next/link";
import { pagePath, staticSite } from "../../../lib/site";
import { demoLogin } from "../../../lib/demo-store";

export default function LoginPage() {
  const [email, setEmail] = useState("demo@boutique-biomasse.fr");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  async function submit(e) {
    e.preventDefault();
    if (staticSite) {
      const data = demoLogin(email, password);
      if (data.error) setError(data.error);
      else location.href = pagePath("/compte");
      return;
    }
    const res = await fetch("/api/auth", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password }),
    });
    const data = await res.json();
    if (!res.ok) setError(data.error || "Connexion impossible");
    else location.href = pagePath("/compte");
  }
  return (
    <div className="wrap" style={{ maxWidth: 480, padding: "20px 0 48px" }}>
      <h1 className="page-title">Connexion</h1>
      <p className="demo">Compte de démonstration : demo@boutique-biomasse.fr / demo1234</p>
      <form className="box" onSubmit={submit}>
        <label>E-mail</label>
        <input type="email" required value={email} onChange={(e) => setEmail(e.target.value)} />
        <label>Mot de passe</label>
        <input type="password" required value={password} onChange={(e) => setPassword(e.target.value)} />
        {error && <p className="error">{error}</p>}
        <button className="btn" type="submit">Se connecter</button>
        <p><Link href="/compte/inscription">Créer un compte</Link></p>
        <p><Link href="/compte/mot-de-passe">Mot de passe oublié</Link></p>
      </form>
    </div>
  );
}
