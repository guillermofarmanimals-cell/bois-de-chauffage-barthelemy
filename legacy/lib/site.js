/** Base path for the GitHub Pages build. Empty during `next dev` / `next start`. */
export const basePath = process.env.NEXT_PUBLIC_BASE_PATH || "";

/** True only for `npm run build:pages`. Server routes stay available otherwise. */
export const staticSite = process.env.NEXT_PUBLIC_STATIC_EXPORT === "1";

export function withBase(path) {
  if (path == null || path === "" || typeof path !== "string") return path;
  if (/^(https?:|mailto:|tel:|data:|javascript:|#)/i.test(path)) return path;
  if (basePath && (path === basePath || path.startsWith(`${basePath}/`))) return path;
  if (path.startsWith("/")) return `${basePath}${path}`;
  return path;
}

/** Page URL. Adds the Pages base path and a trailing slash only on the static build. */
export function pagePath(path) {
  if (path == null || path === "") return staticSite ? `${basePath}/` : "/";
  const hashIdx = path.indexOf("#");
  const hash = hashIdx >= 0 ? path.slice(hashIdx) : "";
  const before = hashIdx >= 0 ? path.slice(0, hashIdx) : path;
  const qIdx = before.indexOf("?");
  const pathname = qIdx >= 0 ? before.slice(0, qIdx) : before;
  const search = qIdx >= 0 ? before.slice(qIdx) : "";
  let p = pathname || "/";
  if (!p.startsWith("/")) p = `/${p}`;
  if (staticSite) {
    const last = p.split("/").pop() || "";
    const file = /\.[a-z0-9]{2,5}$/i.test(last);
    if (!file && !p.endsWith("/")) p += "/";
  }
  return withBase(p) + search + hash;
}

/** Prefix root-absolute URLs inside CMS HTML (links and images). */
export function prefixHtml(html) {
  if (!html || !basePath) return html || "";
  return html.replace(/(href|src)=("|')([^"']+)\2/gi, (full, attr, quote, url) => {
    if (!url.startsWith("/")) return full;
    return `${attr}=${quote}${pagePath(url)}${quote}`;
  });
}

const MEDIA = /^\/(?:media|fonts)\//;

/** Prefix /media and /fonts strings stored in the catalogue. */
export function prefixMediaTree(value) {
  if (!basePath) return value;
  if (typeof value === "string") return MEDIA.test(value) ? withBase(value) : value;
  if (Array.isArray(value)) return value.map(prefixMediaTree);
  if (value && typeof value === "object") {
    const out = {};
    for (const [key, child] of Object.entries(value)) out[key] = prefixMediaTree(child);
    return out;
  }
  return value;
}
