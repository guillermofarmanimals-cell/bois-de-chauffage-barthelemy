import { randomBytes, scryptSync, timingSafeEqual } from "crypto";
import { mkdirSync, readFileSync, writeFileSync, existsSync } from "fs";
import path from "path";

const dir = path.join(process.cwd(), "data");

function file(name) {
  return path.join(dir, name);
}

function read(name, fallback) {
  const p = file(name);
  if (!existsSync(p)) return fallback;
  try {
    return JSON.parse(readFileSync(p, "utf8"));
  } catch {
    return fallback;
  }
}

function write(name, data) {
  mkdirSync(dir, { recursive: true });
  writeFileSync(file(name), JSON.stringify(data, null, 2));
}

export function hashPassword(password) {
  const salt = randomBytes(16).toString("hex");
  const hash = scryptSync(password, salt, 32).toString("hex");
  return `${salt}:${hash}`;
}

export function verifyPassword(password, stored) {
  const [salt, hash] = String(stored || "").split(":");
  if (!salt || !hash) return false;
  const next = scryptSync(password, salt, 32);
  const prev = Buffer.from(hash, "hex");
  if (next.length !== prev.length) return false;
  return timingSafeEqual(next, prev);
}

function seedUsers(users) {
  if (!users.some((u) => u.email === "demo@boutique-biomasse.fr")) {
    users.push({
      email: "demo@boutique-biomasse.fr",
      name: "Client démo",
      password: hashPassword("demo1234"),
      createdAt: new Date().toISOString(),
    });
  }
  return users;
}

export function getUsers() {
  const users = seedUsers(read("users.json", []));
  write("users.json", users);
  return users;
}

export function saveUser(user) {
  const users = getUsers().filter((u) => u.email !== user.email);
  users.push(user);
  write("users.json", users);
}

export function createSession(email) {
  const sessions = read("sessions.json", {});
  const token = randomBytes(24).toString("hex");
  sessions[token] = { email, createdAt: Date.now() };
  write("sessions.json", sessions);
  return token;
}

export function sessionUser(token) {
  if (!token) return null;
  const sessions = read("sessions.json", {});
  const row = sessions[token];
  if (!row) return null;
  return getUsers().find((u) => u.email === row.email) || null;
}

export function destroySession(token) {
  const sessions = read("sessions.json", {});
  delete sessions[token];
  write("sessions.json", sessions);
}

export function nextOrderId() {
  const orders = read("orders.json", []);
  const n = 10000 + orders.length + 1;
  return String(n);
}

export function saveOrder(order) {
  const orders = read("orders.json", []);
  orders.unshift(order);
  write("orders.json", orders);
  return order;
}

export function getOrder(id) {
  return read("orders.json", []).find((o) => o.id === id) || null;
}

export function ordersFor(email) {
  return read("orders.json", []).filter((o) => o.email.toLowerCase() === String(email).toLowerCase());
}

export function updateOrder(id, patch) {
  const orders = read("orders.json", []);
  const i = orders.findIndex((o) => o.id === id);
  if (i < 0) return null;
  orders[i] = { ...orders[i], ...patch };
  write("orders.json", orders);
  return orders[i];
}

export function saveMessage(message) {
  const rows = read("messages.json", []);
  rows.unshift(message);
  write("messages.json", rows);
}
