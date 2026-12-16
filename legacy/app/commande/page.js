"use client";

import { useMemo, useState } from "react";
import { useSearchParams } from "next/navigation";
import { Suspense } from "react";
import { useCart } from "../../components/Providers";
import { formatEUR } from "../../lib/money";
import { priceCart } from "../../lib/pricing";
import index from "../../lib/client-index";
import { pagePath, staticSite } from "../../lib/site";
import { company, legalNotice } from "../../lib/company";
import { demoNextOrderId, demoRegister, demoSaveOrder } from "../../lib/demo-store";
import Link from "next/link";

const empty = {
  email: "",
  createAccount: false,
  password: "",
  firstname: "",
  lastname: "",
  company: "",
  street: "",
  street2: "",
  city: "",
  postcode: "",
  province: "",
  phone: "",
  nif: "",
  shipping: "pickup",
  payment: "banktransfer",
  comment: "",
  newsletter: false,
  terms: false,
  privacy: false,
  coupon: "",
};

function CheckoutForm() {
  const cart = useCart();
  const params = useSearchParams();
  const [form, setForm] = useState({ ...empty, coupon: params.get("coupon") || "" });
  const [error, setError] = useState(params.get("annule") ? "Le paiement a été annulé. Vous pouvez réessayer." : "");
  const [pending, setPending] = useState(false);
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === "checkbox" ? e.target.checked : e.target.value }));

  const couponCode = form.coupon.trim().toUpperCase();
  const couponOk = couponCode === "" || couponCode === "BIENVENUE10";
  const priced = useMemo(() => {
    try {
      return {
        ok: couponOk,
        message: couponOk ? "" : "Code promo inconnu",
        cart: priceCart(index.products, cart.lines, {
          province: form.province,
          shippingCode: form.shipping,
          coupon: couponOk ? couponCode : "",
        }),
      };
    } catch (e) {
      return { ok: false, message: e.message, cart: null };
    }
  }, [cart.lines, form.province, form.shipping, couponCode, couponOk]);

  async function submit(e) {
    e.preventDefault();
    setError("");
    if (!priced.ok) {
      setError(priced.message);
      return;
    }
    if (!/^\d{5}$/.test(form.postcode.trim())) {
      setError("Le code postal français doit comporter 5 chiffres.");
      return;
    }
    if (!form.terms) {
      setError("Veuillez accepter les conditions générales.");
      return;
    }
    setPending(true);
    try {
      if (staticSite) {
        if (form.createAccount) {
          const reg = demoRegister({
            name: `${form.firstname} ${form.lastname}`.trim(),
            email: form.email,
            password: form.password,
          });
          if (reg.error && reg.error !== "Un compte existe déjà avec cet e-mail.") throw new Error(reg.error);
        }
        const id = demoNextOrderId();
        const summary = priced.cart;
        const offline = form.payment === "banktransfer" || form.payment === "cashondelivery";
        demoSaveOrder({
          id,
          createdAt: new Date().toISOString(),
          email: form.email.toLowerCase(),
          lines: summary.lines.map((l) => ({
            slug: l.slug,
            sku: l.sku,
            name: l.name,
            qty: l.qty,
            unitPrice: l.unitPrice,
            lineTtc: l.lineTtc,
          })),
          coupon: summary.coupon,
          shipping: summary.shipping,
          tax: summary.tax,
          total: summary.total,
          payment: form.payment,
          bank: form.payment === "banktransfer" ? { holder: company.legalName, iban: "", bic: "" } : null,
          status: offline ? "en attente de paiement" : "payée (démonstration)",
          mode: offline ? "offline" : "demo",
        });
        sessionStorage.setItem("tb-email", form.email);
        cart.clear();
        window.location.href = pagePath(`/commande/confirmation?order=${id}`);
        return;
      }
      const res = await fetch("/api/checkout", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ lines: cart.lines, ...form }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || "La commande n'a pas pu être enregistrée");
      if (data.mode === "redirect" && data.url) {
        window.location.href = data.url;
        return;
      }
      if (data.mode === "form" && data.form) {
        const f = document.createElement("form");
        f.method = "POST";
        f.action = data.form.endpoint;
        for (const [k, v] of Object.entries(data.form.fields)) {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = k;
          input.value = v;
          f.appendChild(input);
        }
        document.body.appendChild(f);
        f.submit();
        return;
      }
      sessionStorage.setItem("tb-email", form.email);
      cart.clear();
      window.location.href = pagePath(`/commande/confirmation?order=${data.order.id}`);
    } catch (err) {
      setError(err.message);
      setPending(false);
    }
  }

  if (!cart.lines.length) {
    return (
      <div className="wrap empty">
        <h1 className="page-title">Passer commande</h1>
        <p>Votre panier est vide.</p>
      </div>
    );
  }

  const summary = priced.cart;
  return (
    <div className="wrap">
      <h1 className="page-title">Passer commande</h1>
      <p className="demo">
        {staticSite
          ? "Site statique : la commande est enregistrée dans ce navigateur et aucun débit n'est effectué."
          : "Mode démonstration : sans clés de paiement dans l'environnement, la commande est enregistrée localement et aucun débit n'est effectué. Carte, PayPal et Bizum se branchent via les variables d'environnement."}
      </p>
      <form className="checkout" onSubmit={submit}>
        <div>
          <div className="box">
            <h2>Adresse de livraison</h2>
            <label htmlFor="email">Adresse e-mail</label>
            <input id="email" required type="email" value={form.email} onChange={set("email")} autoComplete="email" />
            <label className="check"><input type="checkbox" checked={form.createAccount} onChange={set("createAccount")} /> Créer un compte après le paiement</label>
            {form.createAccount && (
              <>
                <label>Mot de passe</label>
                <input required type="password" minLength={6} value={form.password} onChange={set("password")} />
              </>
            )}
            <div className="row2">
              <div><label htmlFor="firstname">Prénom</label><input id="firstname" required value={form.firstname} onChange={set("firstname")} autoComplete="given-name" /></div>
              <div><label htmlFor="lastname">Nom</label><input id="lastname" required value={form.lastname} onChange={set("lastname")} autoComplete="family-name" /></div>
            </div>
            <label>Société</label>
            <input value={form.company} onChange={set("company")} autoComplete="organization" />
            <label htmlFor="street">Adresse</label>
            <input id="street" required value={form.street} onChange={set("street")} autoComplete="address-line1" />
            <label>Adresse, ligne 2</label>
            <input value={form.street2} onChange={set("street2")} autoComplete="address-line2" />
            <label>Pays</label>
            <input value="France" readOnly />
            <div className="row2">
              <div><label htmlFor="postcode">Code postal</label><input id="postcode" required inputMode="numeric" pattern="[0-9]{5}" maxLength={5} value={form.postcode} onChange={set("postcode")} autoComplete="postal-code" /></div>
              <div><label htmlFor="city">Ville</label><input id="city" required value={form.city} onChange={set("city")} autoComplete="address-level2" /></div>
            </div>
            <div className="row2">
              <div><label htmlFor="phone">Téléphone (facultatif)</label><input id="phone" type="tel" value={form.phone} onChange={set("phone")} autoComplete="tel" /></div>
              <div><label>SIRET / N° TVA (facultatif)</label><input value={form.nif} onChange={set("nif")} /></div>
            </div>
            <p className="sku">Livraison gratuite en France, en 3 à 5 jours ouvrés.</p>
          </div>
          <div className="box">
            <h2>Modes de livraison</h2>
            {(summary?.methods || []).map((m) => (
              <label className="choice" key={m.code}>
                <input type="radio" name="shipping" checked={form.shipping === m.code} onChange={() => setForm((f) => ({ ...f, shipping: m.code }))} />
                <span><b>{formatEUR(m.amount)}</b> — {m.title}<br /><small>{m.carrier}</small></span>
              </label>
            ))}
            {summary?.shippingNote && <p className="sku">{summary.shippingNote}</p>}
          </div>
          <div className="box">
            <h2>Mode de paiement</h2>
            <p className="sku">Mon adresse de facturation est la même que l'adresse de livraison.</p>
            {[
              ["banktransfer", "Virement bancaire"],
              ["cashondelivery", "Paiement à la livraison (contre-remboursement)"],
              ["paypal", "PayPal"],
              ["card", "Carte bancaire"],
              ["bizum", "Bizum"],
            ].map(([code, label]) => (
              <label className="choice" key={code}>
                <input type="radio" name="payment" checked={form.payment === code} onChange={() => setForm((f) => ({ ...f, payment: code }))} />
                <span>{label}</span>
              </label>
            ))}
          </div>
          <div className="box">
            <label>Commentaire</label>
            <textarea rows={3} value={form.comment} onChange={set("comment")} />
            <label className="check"><input type="checkbox" checked={form.newsletter} onChange={set("newsletter")} /> M'inscrire à la lettre d'information</label>
            <label className="check">
              <input type="checkbox" checked={form.terms} onChange={set("terms")} />
              <span>En envoyant mes données, je confirme avoir lu et accepté les <Link href="/info/conditions-generales">conditions générales</Link>.</span>
            </label>
            <label className="check">
              <input type="checkbox" checked={form.privacy} onChange={set("privacy")} />
              <span>J'accepte que mes données soient utilisées pour exécuter la commande, comme décrit dans la <Link href="/info/confidentialite">politique de confidentialité</Link>.</span>
            </label>
          </div>
        </div>
        <aside>
          <div className="box">
            <h2>Récapitulatif</h2>
            {summary?.lines.map((l) => (
              <div className="summary-line" key={l.slug + l.variantId}><span>{l.name} × {l.qty}</span><span>{formatEUR(l.lineTtc)}</span></div>
            ))}
            <label>Code promo</label>
            <input value={form.coupon} onChange={set("coupon")} placeholder="BIENVENUE10" />
            {!priced.ok && <p className="error">{priced.message}</p>}
            {summary && (
              <div className="totals">
                <div><span>Sous-total HT</span><span>{formatEUR(summary.itemsHt)}</span></div>
                {summary.discountHt > 0 && <div><span>Remise</span><span>-{formatEUR(summary.discountHt)}</span></div>}
                <div><span>Livraison</span><span>{formatEUR(summary.shipping.amount)}</span></div>
                <div><span>TVA 21 %</span><span>{formatEUR(summary.tax)}</span></div>
                <div className="grand"><span>Total</span><span>{formatEUR(summary.total)}</span></div>
              </div>
            )}
            {error && <p className="error">{error}</p>}
            <button className="btn block" disabled={pending || !priced.ok} type="submit">
              {pending ? "Envoi…" : "Valider et payer"}
            </button>
            <p className="sku">
              Responsable : {legalNotice()}.
              Les données servent à exécuter la commande et, si vous l'avez accepté, à vous envoyer des informations.
            </p>
          </div>
        </aside>
      </form>
    </div>
  );
}

export default function CheckoutPage() {
  return (
    <Suspense fallback={<div className="wrap"><p>Chargement de la commande…</p></div>}>
      <CheckoutForm />
    </Suspense>
  );
}
