"use client";

import { useState } from "react";
import { staticSite } from "../../lib/site";
import { company, legalNotice } from "../../lib/company";

export default function ContactPage() {
  const [form, setForm] = useState({ name: "", email: "", phone: "", message: "" });
  const [note, setNote] = useState("");
  const [error, setError] = useState("");
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));
  async function submit(e) {
    e.preventDefault();
    setError("");
    if (staticSite) {
      setNote("Message enregistré dans ce navigateur. Le site statique n'envoie pas d'e-mail.");
      return;
    }
    const res = await fetch("/api/contact", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(form),
    });
    const data = await res.json();
    if (!res.ok) setError(data.error);
    else setNote(data.message);
  }
  return (
    <div className="wrap" style={{ maxWidth: 720, paddingBottom: 40 }}>
      <h1 className="page-title">Contactez-nous</h1>
      <p>{legalNotice()}.</p>
      <p>Service client : <a href={`mailto:${company.email}`}>{company.email}</a></p>
      <p>Adresse : {company.address}.</p>
      <form className="box" onSubmit={submit}>
        <label>Nom</label>
        <input required value={form.name} onChange={set("name")} />
        <label>E-mail</label>
        <input required type="email" value={form.email} onChange={set("email")} />
        <label>Téléphone</label>
        <input value={form.phone} onChange={set("phone")} />
        <label>Message</label>
        <textarea required rows={5} value={form.message} onChange={set("message")} />
        {error && <p className="error">{error}</p>}
        {note && <p className="ok">{note}</p>}
        <button className="btn" type="submit">Envoyer</button>
      </form>
    </div>
  );
}
