/** Delivery is free for every order in France. The old Spanish zone tables are not used. */
export function castellonByKg() {
  return 0;
}

export function homeDeliveryFromBase() {
  return 0;
}

export function quoteShipping() {
  return {
    methods: [
      {
        code: "pickup",
        carrier: "Retrait à l'entrepôt",
        title: "Entrepôt Tienda Biomasa à SAINT-JUERY (France)",
        amount: 0,
      },
      {
        code: "home",
        carrier: "Livraison à domicile",
        title: "Livraison gratuite en France, en 3 à 5 jours ouvrés",
        amount: 0,
      },
    ],
  };
}
