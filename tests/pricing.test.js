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

test("home delivery is free for every former zone", () => {
  for (const group of ["A", "B", "C", "D", "E", "F"]) {
    assert.equal(homeDeliveryFromBase(12.92, group), 0);
  }
});

test("delivery is free for a single sack and for a pallet", () => {
  const sack = [{ qty: 1, weightKg: 12, shipQty1: 12.92, forcePallet: false }];
  const pallet = [{ qty: 21, weightKg: 12, shipQty1: 12.92, forcePallet: false, palletMinQty: 21 }];
  for (const lines of [sack, pallet]) {
    for (const province of ["Madrid", "Baleares", "Castellon", "Autre"]) {
      const quote = quoteShipping(lines, province);
      assert.equal(quote.methods.find((m) => m.code === "home").amount, 0);
      assert.equal(quote.methods.find((m) => m.code === "pickup").amount, 0);
      assert.equal(quote.methods.find((m) => m.code === "home").title, "Livraison gratuite en France, en 3 à 5 jours ouvrés");
    }
  }
});

test("weight no longer changes the delivery price", () => {
  assert.equal(castellonByKg(7), 0);
  assert.equal(castellonByKg(12), 0);
  assert.equal(castellonByKg(20), 0);
});

test("cart total for one sack is the same for pickup and home delivery", () => {
  const pickup = priceCart([beech], [{ slug: "hetre", qty: 1 }], {
    province: "Castellon",
    shippingCode: "pickup",
    coupon: "",
  });
  const home = priceCart([beech], [{ slug: "hetre", qty: 1 }], {
    province: "Madrid",
    shippingCode: "home",
    coupon: "",
  });
  assert.equal(pickup.itemsHt, 8.32);
  assert.equal(pickup.tax, 1.75);
  assert.equal(pickup.total, 10.07);
  assert.equal(home.shipping.amount, 0);
  assert.equal(home.total, pickup.total);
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
