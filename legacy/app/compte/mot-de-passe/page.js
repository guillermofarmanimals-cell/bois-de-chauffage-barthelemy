"use client";

import { useState } from "react";
import { staticSite } from "../../../lib/site";
import { demoForgot } from "../../../lib/demo-store";

export default function ForgotPage() {
  const [email, setEmail] = useState("");
  const [message, setMessage] = useState("");
  async function submit(e) {
    e.preventDefault();
    if (staticSite) {
      setMessage(demoForgot().message);
      return;
    }
    const res = await fetch("/api/auth", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "forgot", email }),
    });
    const data = await res.json();
    setMessage(data.message || data.error);
  }
  return (
    <div className="wrap" style={{ maxWidth: 560, padding: "20px 0 48px" }}>
      <h1 className="page-title">Mot de passe oublié</h1>
      <form className="box" onSubmit={submit}>
        <label>E-mail</label>
        <input required type="email" value={email} onChange={(e) => setEmail(e.target.value)} />
        <button className="btn" type="submit">Demander un rappel</button>
        {message && <p className="ok">{message}</p>}
      </form>
    </div>
  );
}
