import { VAT_RATE, htFromTtc, round2 } from "./money.js";
import { quoteShipping } from "./shipping.js";

export function palletMinQty(product) {
  const tiers = product.tiers || [];
  if (!tiers.length) return null;
  return Math.min(...tiers.map((t) => t.qty));
}

export function unitPrice(product, qty, variantId) {
  if (variantId) {
    const variant = (product.variants || []).find((v) => String(v.id) === String(variantId));
    if (!variant) throw new Error("Variante inconnue");
    return Number(variant.price);
  }
  let price = Number(product.price);
  const tiers = [...(product.tiers || [])].sort((a, b) => a.qty - b.qty);
  for (const tier of tiers) {
    if (Number(qty) >= tier.qty) price = Number(tier.unitPrice);
  }
  return price;
}

export function resolveLine(product, { qty, variantId }) {
  const q = Math.max(1, Math.min(999, Math.round(Number(qty) || 1)));
  const variant = variantId
    ? (product.variants || []).find((v) => String(v.id) === String(variantId))
    : null;
  if (variantId && !variant) throw new Error("Choisissez une variante");
  if ((product.variants || []).length && !variant) throw new Error("Choisissez une option");
  const unit = unitPrice(product, q, variant?.id);
  const forcePallet = Boolean(variant?.forcePallet || product.forcePallet);
  const shipQty1 = variant?.shipQty1 ?? product.shipQty1;
  return {
    slug: product.slug,
    sku: variant?.sku || product.sku,
    name: variant ? `${product.name} — ${variant.label}` : product.name,
    image: (variant?.image || product.images?.[0]?.src || product.images?.[0] || ""),
    qty: q,
    unitPrice: unit,
    lineTtc: round2(unit * q),
    weightKg: product.weightKg,
    shipQty1: shipQty1 == null ? null : Number(shipQty1),
    forcePallet,
    palletMinQty: forcePallet ? 1 : palletMinQty(product),
    variantId: variant?.id || null,
    variantLabel: variant?.label || null,
  };
}

export function priceCart(catalogProducts, lines, { province, shippingCode, coupon }) {
  const resolved = [];
  for (const line of lines) {
    const product = catalogProducts.find((p) => p.slug === line.slug);
    if (!product) throw new Error(`Produit introuvable : ${line.slug}`);
    resolved.push(resolveLine(product, line));
  }
  const itemsTtc = round2(resolved.reduce((s, l) => s + l.lineTtc, 0));
  const itemsHt = htFromTtc(itemsTtc);
  const code = String(coupon || "").trim().toUpperCase();
  let discountHt = 0;
  let couponApplied = null;
  if (code) {
    if (code === "BIENVENUE10") {
      discountHt = round2(itemsHt * 0.1);
      couponApplied = code;
    } else {
      throw new Error("Code promo inconnu");
    }
  }
  const netHt = round2(itemsHt - discountHt);
  const quote = quoteShipping(resolved, province || "Castellon");
  const method = quote.methods.find((m) => m.code === shippingCode) || quote.methods[0];
  const shipTtc = method.amount;
  const shipHt = htFromTtc(shipTtc);
  const tax = round2((netHt + shipHt) * VAT_RATE);
  const total = round2(netHt + shipHt + tax);
  return {
    lines: resolved,
    itemsTtc,
    itemsHt,
    discountHt,
    coupon: couponApplied,
    netHt,
    shipping: method,
    methods: quote.methods,
    shippingNote: quote.note || "",
    shipHt,
    tax,
    total,
  };
}
