/** In-browser stand-in for the API routes, used by the GitHub Pages build. */

const USERS = "tb-users";
const SESSION = "tb-session-email";
const ORDERS = "tb-orders";
const DEMO = {
  email: "demo@boutique-biomasse.fr",
  name: "Client démo",
  password: "demo1234",
};

function read(key, fallback) {
  if (typeof window === "undefined") return fallback;
  try {
    const raw = localStorage.getItem(key);
    return raw ? JSON.parse(raw) : fallback;
  } catch {
    return fallback;
  }
}

function write(key, value) {
  localStorage.setItem(key, JSON.stringify(value));
}

function users() {
  const list = read(USERS, []);
  if (!list.some((user) => user.email === DEMO.email)) {
    list.push({ ...DEMO });
    write(USERS, list);
  }
  return list;
}

export function demoCurrentUser() {
  const email = read(SESSION, null);
  if (!email) return null;
  const user = users().find((row) => row.email === email);
  return user ? { email: user.email, name: user.name } : null;
}

export function demoLogin(email, password) {
  const user = users().find((row) => row.email === String(email || "").toLowerCase().trim());
  if (!user || user.password !== password) return { error: "E-mail ou mot de passe incorrect." };
  write(SESSION, user.email);
  return { user: { email: user.email, name: user.name } };
}

export function demoRegister({ name, email, password }) {
  const normalized = String(email || "").toLowerCase().trim();
  if (!normalized || !password || String(password).length < 6 || !name) {
    return { error: "Indiquez un nom, un e-mail et un mot de passe d'au moins 6 caractères." };
  }
  if (users().some((row) => row.email === normalized)) {
    return { error: "Un compte existe déjà avec cet e-mail." };
  }
  const list = users();
  list.push({ email: normalized, name, password: String(password) });
  write(USERS, list);
  write(SESSION, normalized);
  return { user: { email: normalized, name } };
}

export function demoForgot() {
  return {
    message:
      "En mode démonstration (site statique), aucun e-mail n'est envoyé. Le compte de démonstration est demo@boutique-biomasse.fr / demo1234.",
  };
}

export function demoLogout() {
  localStorage.removeItem(SESSION);
}

export function demoNextOrderId() {
  return String(10000 + read(ORDERS, []).length + 1);
}

export function demoSaveOrder(order) {
  const orders = read(ORDERS, []);
  orders.unshift(order);
  write(ORDERS, orders);
  return order;
}

export function demoGetOrder(id, email) {
  const order = read(ORDERS, []).find((row) => row.id === String(id));
  if (!order) return { error: "Commande introuvable" };
  if (!email || order.email !== String(email).toLowerCase()) {
    return { error: "Indiquez l'e-mail de la commande." };
  }
  return { order };
}

export function demoOrdersForCurrent() {
  const user = demoCurrentUser();
  if (!user) return [];
  return read(ORDERS, [])
    .filter((order) => order.email === user.email)
    .map((order) => ({
      id: order.id,
      createdAt: order.createdAt,
      total: order.total,
      status: order.status,
      payment: order.payment,
    }));
}
