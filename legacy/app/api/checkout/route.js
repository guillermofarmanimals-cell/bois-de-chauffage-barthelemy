import { NextResponse } from "next/server";
import { getIndex } from "../../../lib/catalog";
import { priceCart } from "../../../lib/pricing";
import { createSession, getUsers, hashPassword, nextOrderId, saveOrder, saveUser, updateOrder } from "../../../lib/store";
import { paymentConfig, startOnlinePayment } from "../../../lib/payments";
import { company } from "../../../lib/company";

export async function POST(request) {
  try {
    const body = await request.json();
    const lines = Array.isArray(body.lines) ? body.lines : [];
    if (!lines.length) return NextResponse.json({ error: "Le panier est vide." }, { status: 400 });
    const required = ["email", "firstname", "lastname", "street", "city", "postcode"];
    for (const key of required) {
      if (!String(body[key] || "").trim()) {
        return NextResponse.json({ error: "Merci de remplir tous les champs obligatoires." }, { status: 400 });
      }
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(body.email)) {
      return NextResponse.json({ error: "L'adresse e-mail n'est pas valide." }, { status: 400 });
    }
    if (!/^\d{5}$/.test(String(body.postcode || "").trim())) {
      return NextResponse.json({ error: "Le code postal français doit comporter 5 chiffres." }, { status: 400 });
    }
    if (!body.terms) {
      return NextResponse.json({ error: "Vous devez accepter les conditions générales." }, { status: 400 });
    }
    const index = getIndex();
    let priced;
    try {
      priced = priceCart(index.products, lines, {
        province: body.province,
        shippingCode: body.shipping || "pickup",
        coupon: body.coupon || "",
      });
    } catch (e) {
      return NextResponse.json({ error: e.message }, { status: 400 });
    }
    if (body.createAccount) {
      if (!body.password || String(body.password).length < 6) {
        return NextResponse.json({ error: "Le mot de passe doit contenir au moins 6 caractères." }, { status: 400 });
      }
      const existing = getUsers().find((u) => u.email === body.email.toLowerCase());
      if (!existing) {
        saveUser({
          email: body.email.toLowerCase(),
          name: `${body.firstname} ${body.lastname}`.trim(),
          password: hashPassword(body.password),
          createdAt: new Date().toISOString(),
        });
      }
    }
    const id = nextOrderId();
    const cfg = paymentConfig();
    const offline = body.payment === "banktransfer" || body.payment === "cashondelivery";
    const order = {
      id,
      createdAt: new Date().toISOString(),
      email: body.email.toLowerCase(),
      customer: {
        firstname: body.firstname,
        lastname: body.lastname,
        company: body.company || "",
        street: body.street,
        street2: body.street2 || "",
        city: body.city,
        postcode: body.postcode,
        province: body.province,
        country: "ES",
        phone: body.phone,
        nif: body.nif || "",
      },
      lines: priced.lines.map((l) => ({
        slug: l.slug,
        sku: l.sku,
        name: l.name,
        qty: l.qty,
        unitPrice: l.unitPrice,
        lineTtc: l.lineTtc,
      })),
      coupon: priced.coupon,
      itemsHt: priced.itemsHt,
      discountHt: priced.discountHt,
      shipping: priced.shipping,
      tax: priced.tax,
      total: priced.total,
      payment: body.payment,
      bank: body.payment === "banktransfer"
        ? {
            holder: process.env.BANK_ACCOUNT_HOLDER || company.legalName,
            iban: process.env.BANK_IBAN || "",
            bic: process.env.BANK_BIC || "",
          }
        : null,
      comment: body.comment || "",
      newsletter: Boolean(body.newsletter),
      status: offline ? "en attente de paiement" : "en cours",
      mode: offline ? "offline" : "demo",
    };
    saveOrder(order);
    const origin = request.nextUrl.origin;
    let payment = { mode: offline ? "offline" : "demo" };
    if (!offline) {
      payment = await startOnlinePayment({ method: body.payment, order, origin });
      order.mode = payment.mode;
      order.status = payment.mode === "demo" ? "payée (démonstration)" : "en attente du prestataire";
      if (payment.reference) order.paymentReference = payment.reference;
      updateOrder(id, { mode: order.mode, status: order.status, paymentReference: order.paymentReference });
    }
    const res = NextResponse.json({
      order: { ...order, bank: body.payment === "banktransfer" ? { holder: process.env.BANK_ACCOUNT_HOLDER || company.legalName, iban: process.env.BANK_IBAN || "", bic: process.env.BANK_BIC || "" } : null },
      mode: payment.mode,
      url: payment.url || null,
      form: payment.form || null,
      demo: payment.mode === "demo" || payment.mode === "offline",
      providers: cfg,
    });
    if (body.createAccount) {
      const token = createSession(body.email.toLowerCase());
      res.cookies.set("tb_session", token, { httpOnly: true, sameSite: "lax", path: "/" });
    }
    return res;
  } catch (e) {
    return NextResponse.json({ error: e.message || "Erreur de commande" }, { status: 500 });
  }
}
