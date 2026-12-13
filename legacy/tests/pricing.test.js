import test from "node:test";
import assert from "node:assert/strict";
import { formatEUR, htFromTtc } from "../lib/money.js";
import { homeDeliveryFromBase, quoteShipping, castellonByKg } from "../lib/shipping.js";
import { priceCart, unitPrice } from "../lib/pricing.js";

const beech = {
  slug: "hetre",
  sku: "8427108100388",
  name: "Bois de hêtre en sac de 12 kg",
  price: 10.0672,
  weightKg: 12,
  images: [{ src: "/media/a.jpg" }],
  variants: [],
  tiers: [
    { qty: 21, unitPrice: 10.0672, savingsPercent: 0 },
    { qty: 40, unitPrice: 8.6394, savingsPercent: 14 },
    { qty: 70, unitPrice: 7.5383, savingsPercent: 25 },
  ],
  shipQty1: 12.92,
  forcePallet: false,
};

test("French currency format", () => {
  const formatted = formatEUR(12.5);
  assert.match(formatted, /12,50/);
  assert.match(formatted, /€/);
});

test("VAT included price matches the Spanish store", () => {
  assert.equal(htFromTtc(10.0672), 8.32);
});

test("pallet tiers keep the unit price until the next break", () => {
  assert.equal(unitPrice(beech, 1), 10.0672);
  assert.equal(unitPrice(beech, 21), 10.0672);
  assert.equal(unitPrice(beech, 40), 8.6394);
  assert.equal(unitPrice(beech, 70), 7.5383);
});

test("home delivery zones for one 12 kg sack", () => {
  assert.equal(homeDeliveryFromBase(12.92, "A"), 12.92);
  assert.equal(homeDeliveryFromBase(12.92, "B"), 13.92);
  assert.equal(homeDeliveryFromBase(12.92, "C"), 14.92);
  assert.equal(homeDeliveryFromBase(12.92, "D"), 15.42);
  assert.equal(homeDeliveryFromBase(12.92, "E"), 16.42);
  assert.equal(homeDeliveryFromBase(12.92, "F"), 23.43);
});

test("a palette ships free on the peninsula and costs 50 € on the Balearics", () => {
  const lines = [{ qty: 21, weightKg: 12, shipQty1: 12.92, forcePallet: false, palletMinQty: 21 }];
  const madrid = quoteShipping(lines, "Madrid");
  const islands = quoteShipping(lines, "Baleares");
  assert.equal(madrid.methods.find((m) => m.code === "home").amount, 0);
  assert.equal(islands.methods.find((m) => m.code === "home").amount, 50);
});

test("weight brackets", () => {
  assert.equal(castellonByKg(7), 12.41);
  assert.equal(castellonByKg(12), 12.92);
  assert.equal(castellonByKg(20), 15.92);
});

test("cart total for one sack collected at the warehouse", () => {
  const cart = priceCart([beech], [{ slug: "hetre", qty: 1 }], {
    province: "Castellon",
    shippingCode: "pickup",
    coupon: "",
  });
  assert.equal(cart.itemsHt, 8.32);
  assert.equal(cart.tax, 1.75);
  assert.equal(cart.total, 10.07);
});

test("welcome coupon takes 10 percent off the goods", () => {
  const cart = priceCart([beech], [{ slug: "hetre", qty: 1 }], {
    province: "Castellon",
    shippingCode: "pickup",
    coupon: "BIENVENUE10",
  });
  assert.equal(cart.discountHt, 0.83);
  assert.ok(cart.total < 10.07);
});
