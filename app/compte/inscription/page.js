"use client";

import { useState } from "react";
import { pagePath, staticSite } from "../../../lib/site";
import { demoRegister } from "../../../lib/demo-store";

export default function RegisterPage() {
  const [form, setForm] = useState({ name: "", email: "", password: "" });
  const [error, setError] = useState("");
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));
  async function submit(e) {
    e.preventDefault();
    if (staticSite) {
      const data = demoRegister(form);
      if (data.error) setError(data.error);
      else location.href = pagePath("/compte");
      return;
    }
    const res = await fetch("/api/auth", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "register", ...form }),
    });
    const data = await res.json();
    if (!res.ok) setError(data.error || "Inscription impossible");
    else location.href = pagePath("/compte");
  }
  return (
    <div className="wrap" style={{ maxWidth: 520, padding: "20px 0 48px" }}>
      <h1 className="page-title">Créer un compte</h1>
      <form className="box" onSubmit={submit}>
        <label>Nom</label>
        <input required value={form.name} onChange={set("name")} />
        <label>E-mail</label>
        <input required type="email" value={form.email} onChange={set("email")} />
        <label>Mot de passe</label>
        <input required type="password" minLength={6} value={form.password} onChange={set("password")} />
        {error && <p className="error">{error}</p>}
        <button className="btn" type="submit">Créer mon compte</button>
      </form>
    </div>
  );
}
