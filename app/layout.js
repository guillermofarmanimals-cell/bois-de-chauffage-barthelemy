import "./globals.css";
import Header from "../components/Header";
import Footer from "../components/Footer";
import { Providers } from "../components/Providers";
import CookieBanner from "../components/CookieBanner";
import { getCatalog, getIndex } from "../lib/catalog";
import { withBase } from "../lib/site";
import { company } from "../lib/company";
import Link from "next/link";

export function generateMetadata() {
  const { store } = getCatalog();
  return {
    title: { default: store.metaTitle, template: "%s | Tienda Biomasa" },
    description: store.metaDescription,
    icons: {
      icon: [
        { url: withBase(store.favicon) },
        { url: withBase("/media/favicon/default/favicon.png"), type: "image/png", sizes: "32x32" },
      ],
      apple: [{ url: withBase("/media/favicon/default/apple-touch-icon.png"), sizes: "180x180" }],
    },
    robots: process.env.SITE_INDEXABLE === "true" ? { index: true, follow: true } : { index: false, follow: false },
  };
}

export default function RootLayout({ children }) {
  const catalog = getCatalog();
  const index = getIndex();
  return (
    <html lang="fr">
      <head>
        <link rel="stylesheet" href={withBase("/fonts/fonts.css")} />
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{
            __html: JSON.stringify({
              "@context": "https://schema.org",
              "@type": "Organization",
              name: catalog.store.legalName || company.legalName,
              legalName: catalog.store.legalName || company.legalName,
              alternateName: [catalog.store.name, catalog.store.tradeName || company.tradeName],
              vatID: catalog.store.vatNumber || company.vatNumber,
              taxID: catalog.store.siren || company.siren,
              identifier: [
                { "@type": "PropertyValue", name: "SIREN", value: catalog.store.siren || company.siren },
                { "@type": "PropertyValue", name: "SIRET", value: catalog.store.siret || company.siret },
                { "@type": "PropertyValue", name: "EUID", value: catalog.store.euid || company.euid },
                { "@type": "PropertyValue", name: "RCS", value: catalog.store.rcs || company.rcs },
                { "@type": "PropertyValue", name: "legalForm", value: catalog.store.legalForm || company.legalForm },
              ],
              address: {
                "@type": "PostalAddress",
                streetAddress: "LE BOURG",
                postalCode: "12550",
                addressLocality: "SAINT-JUERY",
                addressCountry: "FR",
              },
              email: catalog.store.email || company.email,
            }),
          }}
        />
      </head>
      <body>
        <Providers>
          <Header store={catalog.store} categories={index.categories} products={index.products} />
          <main>{children}</main>
          <Footer store={catalog.store} pages={index.pages} />
          <CookieBanner />
          <Link className="help" href="/contact">Aide</Link>
        </Providers>
      </body>
    </html>
  );
}
