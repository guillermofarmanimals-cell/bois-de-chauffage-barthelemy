import "./globals.css";
import Header from "../components/Header";
import Footer from "../components/Footer";
import { Providers } from "../components/Providers";
import CookieBanner from "../components/CookieBanner";
import { getCatalog, getIndex } from "../lib/catalog";
import { withBase } from "../lib/site";
import Link from "next/link";

export function generateMetadata() {
  const { store } = getCatalog();
  return {
    title: { default: store.metaTitle, template: "%s | Tienda Biomasa" },
    description: store.metaDescription,
    icons: { icon: withBase(store.favicon) },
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
