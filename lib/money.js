export const VAT_RATE = 0.21;

export function round2(n) {
  return Math.round((Number(n) + Number.EPSILON) * 100) / 100;
}

export function formatEUR(value) {
  const n = Number(value) || 0;
  return new Intl.NumberFormat("fr-FR", {
    style: "currency",
    currency: "EUR",
  }).format(n);
}

export function htFromTtc(ttc) {
  return round2(Number(ttc) / (1 + VAT_RATE));
}

export function ttcFromHt(ht) {
  return round2(Number(ht) * (1 + VAT_RATE));
}
