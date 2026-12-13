/** Provinces offered in the checkout address form. */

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

/** Delivery is free for every order. The old weight and zone tables are not used. */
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
        title: "Livraison gratuite",
        amount: 0,
      },
    ],
  };
}
