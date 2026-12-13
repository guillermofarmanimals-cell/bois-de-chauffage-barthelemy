import Link from "next/link";
import { withBase } from "../lib/site";

export default function Footer({ store, pages }) {
  const find = (slug) => pages.find((p) => p.slug === slug);
  const col = (slugs) => slugs.map((s) => find(s)).filter(Boolean);
  return (
    <footer className="footer">
      <div className="wrap footer-grid">
        <div className="wood" style={{ backgroundImage: `url("${withBase("/media/wysiwyg/footerBiomasa.jpg")}")` }}>
          <h3>Service client</h3>
          <a href={`tel:${store.phoneTel}`}>{store.phoneDisplay}</a>
          <a href={`mailto:${store.email}`}>{store.email}</a>
        </div>
        <div>
          {col(["qui-sommes-nous", "livraison-gratuite", "contact"]).map((p) => (
            <Link key={p.slug} href={p.slug === "contact" ? "/contact" : `/info/${p.slug}`}>{p.title}</Link>
          ))}
          <Link href="/blog">Actualités</Link>
          <Link href="/favoris">Favoris</Link>
          <Link href="/comparer">Comparer</Link>
          <Link href="/commande/suivi">Suivi de commande</Link>
        </div>
        <div>
          {col(["que-sont-les-briquettes", "types-de-charbon", "meilleur-bois-de-chauffage", "charbon-mineral-forge"]).map((p) => (
            <Link key={p.slug} href={`/info/${p.slug}`}>{p.title}</Link>
          ))}
        </div>
        <div>
          {col(["biomasse", "types-de-biomasse", "mesurer-le-bois", "que-sont-les-granules"]).map((p) => (
            <Link key={p.slug} href={`/info/${p.slug}`}>{p.title}</Link>
          ))}
        </div>
        <div>
          <Link href="/info/conditions-generales">Conditions générales</Link>
          <Link href="/info/conditions-generales#empresa">Mentions légales</Link>
          <Link href="/info/cookies">Politique de cookies</Link>
          <Link href="/info/confidentialite">Protection des données</Link>
          <Link href="/info/formulaire-retractation">Rétractation</Link>
          <img src={withBase("/media/wysiwyg/confianzaOnlineTiendaBiomasa.png")} alt="Confianza Online" style={{ marginTop: 12, width: 88 }} />
        </div>
      </div>
      <div className="wrap legal">
        {store.legalName} — {store.legalForm} — SIREN {store.siren} — SIRET {store.siret} — N° TVA {store.vatNumber} — {store.rcs} — EUID {store.euid} — {store.address}. Boutique en français, entrepôt à {store.warehouse}.
      </div>
    </footer>
  );
}
