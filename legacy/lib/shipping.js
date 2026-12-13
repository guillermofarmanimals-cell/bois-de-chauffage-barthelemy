import { round2 } from "./money.js";

/** Provinces the live Magento checkout offers, with the delivery zone sampled on 13 Dec 2026. */
export const PROVINCES = [
  ["A Coruña", "E"],
  ["Alava", "D"],
  ["Albacete", "B"],
  ["Alicante", "B"],
  ["Almeria", "D"],
  ["Asturias", "D"],
  ["Avila", "C"],
  ["Badajoz", "E"],
  ["Baleares", "F"],
  ["Barcelona", "B"],
  ["Burgos", "D"],
  ["Caceres", "E"],
  ["Cadiz", "E"],
  ["Cantabria", "D"],
  ["Castellon", "A"],
  ["Ciudad Real", "C"],
  ["Cordoba", "C"],
  ["Cuenca", "C"],
  ["Girona", "C"],
  ["Granada", "D"],
  ["Guadalajara", "C"],
  ["Guipuzcoa", "D"],
  ["Huelva", "E"],
  ["Huesca", "C"],
  ["Jaen", "C"],
  ["La Rioja", "C"],
  ["Leon", "D"],
  ["Lleida", "C"],
  ["Lugo", "E"],
  ["Madrid", "C"],
  ["Malaga", "D"],
  ["Murcia", "B"],
  ["Navarra", "C"],
  ["Ourense", "E"],
  ["Palencia", "D"],
  ["Pontevedra", "E"],
  ["Salamanca", "D"],
  ["Segovia", "C"],
  ["Sevilla", "D"],
  ["Soria", "C"],
  ["Tarragona", "B"],
  ["Teruel", "C"],
  ["Toledo", "C"],
  ["Valencia", "A"],
  ["Valladolid", "D"],
  ["Vizcaya", "D"],
  ["Zamora", "D"],
  ["Zaragoza", "B"],
].map(([name, group]) => ({ name, group }));

const MADRID_EXTRA = [
  [12.41, 2],
  [12.92, 2],
  [15.92, 2],
  [18.42, 4],
  [18.92, 5],
  [22.42, 7.5],
  [23, 9],
  [25.49, 10.01],
  [30.5, 14],
  [37.99, 20.51],
];

const BALEARES_EXTRA = [
  [12.41, 10.2],
  [12.92, 10.51],
  [15.92, 8.5],
  [18.42, 14],
  [18.92, 16.5],
  [22.42, 24],
  [23, 29.01],
  [25.49, 35.51],
  [30.5, 43.08],
  [37.99, 60.01],
];

/** Group C (Madrid) surcharge relative to Castellón, scaled for the other peninsula zones. */
const SCALE = { A: 0, B: 0.5, C: 1, D: 1.25, E: 1.75 };

function lookup(table, base) {
  if (base <= table[0][0]) return table[0][1];
  for (let i = 1; i < table.length; i++) {
    const [x0, y0] = table[i - 1];
    const [x1, y1] = table[i];
    if (base <= x1) {
      const t = (base - x0) / (x1 - x0 || 1);
      return y0 + (y1 - y0) * t;
    }
  }
  return table[table.length - 1][1];
}

/** Castellón home-delivery TTC reconstructed from live weight samples. */
export function castellonByKg(kg) {
  const w = Number(kg) || 0;
  if (w <= 0) return 0;
  if (w <= 9) return 12.41;
  if (w <= 14) return 12.92;
  if (w <= 24) return 15.92;
  if (w <= 36) return 18.42;
  if (w <= 50) return 18.92;
  if (w <= 75) return 22.42;
  if (w <= 100) return 23;
  if (w <= 125) return 25.49;
  if (w <= 155) return 30.5;
  return 37.99;
}

export function homeDeliveryFromBase(baseCastellon, group) {
  const base = Number(baseCastellon) || 0;
  if (base <= 0) return group === "F" ? 50 : 0;
  if (group === "F") return round2(base + lookup(BALEARES_EXTRA, base));
  const extra = lookup(MADRID_EXTRA, base) * (SCALE[group] ?? 1);
  return round2(base + extra);
}

export function provinceGroup(name) {
  return PROVINCES.find((p) => p.name === name)?.group || null;
}

function lineIsPallet(line) {
  if (line.forcePallet) return true;
  if (line.palletMinQty && Number(line.qty) >= Number(line.palletMinQty)) return true;
  return false;
}

/**
 * @param {Array<{qty:number, weightKg?:number, shipQty1?:number|null, forcePallet?:boolean, palletMinQty?:number|null}>} lines
 * @param {string} province
 */
export function quoteShipping(lines, province) {
  const pickup = {
    code: "pickup",
    carrier: "Retrait à l'entrepôt",
    title: "Entrepôt Tienda Biomasa à Vilafamés (Castellón)",
    amount: 0,
  };
  const group = provinceGroup(province);
  if (!group) {
    return { methods: [pickup], note: "La livraison à domicile n'est pas disponible pour cette destination." };
  }
  const paid = lines.filter((l) => !lineIsPallet(l));
  let base = 0;
  if (paid.length === 0) {
    base = 0;
  } else if (paid.length === 1 && Number(paid[0].qty) === 1 && paid[0].shipQty1 != null && paid[0].shipQty1 !== "") {
    base = Number(paid[0].shipQty1) || 0;
  } else {
    const kg = paid.reduce((sum, l) => sum + (Number(l.weightKg) || 10) * Number(l.qty || 1), 0);
    base = castellonByKg(kg);
  }
  const amount = homeDeliveryFromBase(base, group);
  return {
    methods: [
      pickup,
      {
        code: "home",
        carrier: "Livraison à domicile",
        title: "Livraison",
        amount,
      },
    ],
  };
}
