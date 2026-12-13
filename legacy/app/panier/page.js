"use client";

import Link from "next/link";
import { useMemo, useState } from "react";
import { useCart } from "../../components/Providers";
import { formatEUR } from "../../lib/money";
import { priceCart } from "../../lib/pricing";
import index from "../../lib/client-index";

export default function CartPage() {
  const cart = useCart();
  const [coupon, setCoupon] = useState("");
  const priced = useMemo(() => {
    try {
      return { cart: priceCart(index.products, cart.lines, { province: "Castellon", shippingCode: "pickup", coupon }), error: "" };
    } catch (e) {
      return {
        error: e.message,
        cart: priceCart(index.products, cart.lines, { province: "Castellon", shippingCode: "pickup", coupon: "" }),
      };
    }
  }, [cart.lines, coupon]);

  return (
    <div className="wrap" style={{ paddingBottom: 40 }}>
      <h1 className="page-title">Panier</h1>
      {priced.cart.lines.length === 0 ? (
        <div className="empty">
          <p>Votre panier est vide.</p>
          <Link className="btn" href="/">Continuer mes achats</Link>
        </div>
      ) : (
        <div className="checkout">
          <table className="cart-table">
            <thead>
              <tr><th>Article</th><th>Prix</th><th>Qté</th><th>Sous-total</th><th></th></tr>
            </thead>
            <tbody>
              {priced.cart.lines.map((l) => (
                <tr key={l.slug + (l.variantId || "")}>
                  <td>
                    <Link href={`/p/${l.slug}`} style={{ display: "flex", gap: 10, alignItems: "center" }}>
                      {l.image && <img src={l.image} alt="" />}
                      <span>{l.name}</span>
                    </Link>
                  </td>
                  <td>{formatEUR(l.unitPrice)}</td>
                  <td>
                    <input
                      aria-label={`Quantité ${l.name}`}
                      type="number"
                      min="1"
                      value={l.qty}
                      style={{ width: 72 }}
                      onChange={(e) => cart.setQty(l.slug, l.variantId, Number(e.target.value))}
                    />
                  </td>
                  <td>{formatEUR(l.lineTtc)}</td>
                  <td><button className="btn light" type="button" onClick={() => cart.remove(l.slug, l.variantId)}>Retirer</button></td>
                </tr>
              ))}
            </tbody>
          </table>
          <aside>
            <div className="box">
              <h2>Code promo</h2>
              <input value={coupon} onChange={(e) => setCoupon(e.target.value)} placeholder="Code promo" aria-label="Code promo" />
              {priced.error && <p className="error">{priced.error}</p>}
              <div className="totals">
                <div><span>Sous-total HT</span><span>{formatEUR(priced.cart.itemsHt)}</span></div>
                {priced.cart.discountHt > 0 && <div><span>Remise</span><span>-{formatEUR(priced.cart.discountHt)}</span></div>}
                <div><span>TVA 21 %</span><span>{formatEUR(priced.cart.tax)}</span></div>
                <div className="grand"><span>Total</span><span>{formatEUR(priced.cart.total)}</span></div>
              </div>
              <p className="sku">La livraison est calculée à l'étape suivante, selon la province.</p>
              <Link className="btn block" href={`/commande?coupon=${encodeURIComponent(coupon)}`}>Valider la commande</Link>
            </div>
          </aside>
        </div>
      )}
    </div>
  );
}
