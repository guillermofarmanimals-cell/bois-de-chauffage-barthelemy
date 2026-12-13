import { getCatalog } from "../lib/catalog";

export default function sitemap() {
  const data = getCatalog();
  const base = process.env.SITE_URL || "http://localhost:3000";
  const urls = [
    "",
    "/panier",
    "/commande",
    "/contact",
    "/blog",
    "/compte/connexion",
    ...data.categories.map((c) => `/c/${c.slug}`),
    ...data.products.map((p) => `/p/${p.slug}`),
    ...data.pages.map((p) => `/info/${p.slug}`),
    ...data.posts.map((p) => `/blog/${p.slug}`),
  ];
  return urls.map((path) => ({ url: base + path }));
}
