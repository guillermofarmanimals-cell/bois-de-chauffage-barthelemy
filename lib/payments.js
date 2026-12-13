import crypto from "crypto";

export function paymentConfig() {
  const card = (process.env.CARD_PROVIDER || "redsys").toLowerCase();
  return {
    card,
    stripe: Boolean(process.env.STRIPE_SECRET_KEY),
    paypal: Boolean(process.env.PAYPAL_CLIENT_ID && process.env.PAYPAL_CLIENT_SECRET),
    redsys: Boolean(process.env.REDSYS_SECRET_KEY && process.env.REDSYS_MERCHANT_CODE),
    bizum: Boolean(process.env.REDSYS_SECRET_KEY && process.env.REDSYS_BIZUM === "1"),
    iban: Boolean(process.env.BANK_IBAN),
  };
}

function paypalBase() {
  return process.env.PAYPAL_ENV === "live"
    ? "https://api-m.paypal.com"
    : "https://api-m.sandbox.paypal.com";
}

export async function createPaypalOrder({ order, origin }) {
  const auth = Buffer.from(`${process.env.PAYPAL_CLIENT_ID}:${process.env.PAYPAL_CLIENT_SECRET}`).toString("base64");
  const tokenRes = await fetch(`${paypalBase()}/v1/oauth2/token`, {
    method: "POST",
    headers: { Authorization: `Basic ${auth}`, "Content-Type": "application/x-www-form-urlencoded" },
    body: "grant_type=client_credentials",
  });
  if (!tokenRes.ok) throw new Error("PayPal a refusé l'authentification");
  const token = await tokenRes.json();
  const res = await fetch(`${paypalBase()}/v2/checkout/orders`, {
    method: "POST",
    headers: {
      Authorization: `Bearer ${token.access_token}`,
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      intent: "CAPTURE",
      purchase_units: [
        {
          reference_id: order.id,
          amount: { currency_code: "EUR", value: order.total.toFixed(2) },
          description: `Commande ${order.id} Tienda Biomasa`,
        },
      ],
      application_context: {
        return_url: `${origin}/api/paypal/return?order=${order.id}`,
        cancel_url: `${origin}/commande?annule=1`,
        brand_name: "Tienda Biomasa",
        user_action: "PAY_NOW",
      },
    }),
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.message || "PayPal n'a pas créé la commande");
  const approve = (data.links || []).find((l) => l.rel === "approve");
  return { id: data.id, url: approve?.href };
}

export async function capturePaypalOrder(paypalOrderId) {
  const auth = Buffer.from(`${process.env.PAYPAL_CLIENT_ID}:${process.env.PAYPAL_CLIENT_SECRET}`).toString("base64");
  const tokenRes = await fetch(`${paypalBase()}/v1/oauth2/token`, {
    method: "POST",
    headers: { Authorization: `Basic ${auth}`, "Content-Type": "application/x-www-form-urlencoded" },
    body: "grant_type=client_credentials",
  });
  const token = await tokenRes.json();
  const res = await fetch(`${paypalBase()}/v2/checkout/orders/${paypalOrderId}/capture`, {
    method: "POST",
    headers: { Authorization: `Bearer ${token.access_token}`, "Content-Type": "application/json" },
  });
  const data = await res.json();
  if (!res.ok) throw new Error("La capture PayPal a échoué");
  return data;
}

export async function createStripeSession({ order, origin }) {
  const body = new URLSearchParams();
  body.set("mode", "payment");
  body.set("success_url", `${origin}/commande/confirmation?order=${order.id}&paid=1`);
  body.set("cancel_url", `${origin}/commande?annule=1`);
  body.set("client_reference_id", order.id);
  body.set("line_items[0][quantity]", "1");
  body.set("line_items[0][price_data][currency]", "eur");
  body.set("line_items[0][price_data][unit_amount]", String(Math.round(order.total * 100)));
  body.set("line_items[0][price_data][product_data][name]", `Commande ${order.id}`);
  const res = await fetch("https://api.stripe.com/v1/checkout/sessions", {
    method: "POST",
    headers: { Authorization: `Bearer ${process.env.STRIPE_SECRET_KEY}` },
    body,
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error?.message || "Stripe a refusé la session");
  return data.url;
}

function redsysOrderKey(orderId, secretKey) {
  const key = Buffer.from(secretKey, "base64");
  const iv = Buffer.alloc(8, 0);
  const cipher = crypto.createCipheriv("des-ede3-cbc", key, iv);
  cipher.setAutoPadding(false);
  const msg = Buffer.from(String(orderId), "utf8");
  const pad = (8 - (msg.length % 8)) % 8;
  const padded = pad ? Buffer.concat([msg, Buffer.alloc(pad, 0)]) : msg;
  return Buffer.concat([cipher.update(padded), cipher.final()]);
}

export function redsysForm({ order, origin, bizum = false }) {
  const orderId = String(order.id).replace(/\D/g, "").padStart(4, "0").slice(0, 12);
  const params = {
    DS_MERCHANT_AMOUNT: String(Math.round(order.total * 100)),
    DS_MERCHANT_ORDER: orderId,
    DS_MERCHANT_MERCHANTCODE: process.env.REDSYS_MERCHANT_CODE,
    DS_MERCHANT_CURRENCY: "978",
    DS_MERCHANT_TRANSACTIONTYPE: "0",
    DS_MERCHANT_TERMINAL: process.env.REDSYS_TERMINAL || "001",
    DS_MERCHANT_MERCHANTURL: `${origin}/api/redsys/notify`,
    DS_MERCHANT_URLOK: `${origin}/commande/confirmation?order=${order.id}&paid=1`,
    DS_MERCHANT_URLKO: `${origin}/commande?annule=1`,
    DS_MERCHANT_PRODUCTDESCRIPTION: `Commande ${order.id}`,
  };
  if (bizum) params.DS_MERCHANT_PAYMETHODS = "z";
  const merchantParameters = Buffer.from(JSON.stringify(params)).toString("base64");
  const signature = crypto
    .createHmac("sha256", redsysOrderKey(orderId, process.env.REDSYS_SECRET_KEY))
    .update(merchantParameters)
    .digest("base64");
  return {
    endpoint: process.env.REDSYS_URL || "https://sis-t.redsys.es:25443/sis/realizarPago",
    fields: {
      Ds_SignatureVersion: "HMAC_SHA256_V1",
      Ds_MerchantParameters: merchantParameters,
      Ds_Signature: signature,
    },
  };
}

export async function startOnlinePayment({ method, order, origin }) {
  const cfg = paymentConfig();
  if (method === "paypal") {
    if (!cfg.paypal) return { mode: "demo" };
    const created = await createPaypalOrder({ order, origin });
    return { mode: "redirect", url: created.url, reference: created.id };
  }
  if (method === "card") {
    if (cfg.card === "stripe") {
      if (!cfg.stripe) return { mode: "demo" };
      const url = await createStripeSession({ order, origin });
      return { mode: "redirect", url };
    }
    if (!cfg.redsys) return { mode: "demo" };
    return { mode: "form", form: redsysForm({ order, origin, bizum: false }) };
  }
  if (method === "bizum") {
    if (!cfg.bizum && !cfg.redsys) return { mode: "demo" };
    if (!cfg.redsys) return { mode: "demo" };
    return { mode: "form", form: redsysForm({ order, origin, bizum: true }) };
  }
  return { mode: "offline" };
}
