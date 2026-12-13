import { readFileSync } from "fs";
import path from "path";
import { prefixMediaTree } from "./site.js";

let full;
let index;

function readJson(name) {
  const file = path.join(process.cwd(), "data", name);
  return JSON.parse(readFileSync(file, "utf8"));
}

export function getCatalog() {
  if (!full) full = prefixMediaTree(readJson("catalog.json"));
  return full;
}

export function getIndex() {
  if (!index) index = prefixMediaTree(readJson("index.json"));
  return index;
}

export function getProduct(slug) {
  return getCatalog().products.find((p) => p.slug === slug) || null;
}

export function getCategory(slug) {
  return getCatalog().categories.find((c) => c.slug === slug) || null;
}

export function getPage(slug) {
  return getCatalog().pages.find((p) => p.slug === slug) || null;
}

export function getPost(slug) {
  return getCatalog().posts.find((p) => p.slug === slug) || null;
}

export function productsBySlugs(slugs) {
  const index = getIndex();
  const map = new Map(index.products.map((p) => [p.slug, p]));
  return slugs.map((s) => map.get(s)).filter(Boolean);
}

export function categoryProducts(category) {
  return productsBySlugs(category.productSlugs || []);
}
