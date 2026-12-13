export default function robots() {
  if (process.env.SITE_INDEXABLE === "true") {
    return { rules: { userAgent: "*", allow: "/" } };
  }
  return { rules: { userAgent: "*", disallow: "/" } };
}
