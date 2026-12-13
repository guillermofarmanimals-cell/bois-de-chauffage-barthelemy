import Link from "next/link";
import { notFound } from "next/navigation";
import { getCatalog, getPage } from "../../../lib/catalog";
import { prefixHtml } from "../../../lib/site";

export const dynamicParams = false;

export function generateStaticParams() {
  return getCatalog().pages.map((p) => ({ slug: p.slug }));
}

export function generateMetadata({ params }) {
  const page = getPage(params.slug);
  if (!page) return {};
  return { title: page.metaTitle || page.title, description: page.metaDescription || page.title };
}

export default function InfoPage({ params }) {
  const page = getPage(params.slug);
  if (!page) notFound();
  return (
    <div className="wrap prose" style={{ paddingBottom: 40 }}>
      <div className="crumbs"><Link href="/">Accueil</Link> <span>›</span> <span>{page.title}</span></div>
      <h1 className="page-title">{page.title}</h1>
      <div dangerouslySetInnerHTML={{ __html: prefixHtml(page.html) }} />
      {page.slug === "formulaire-retractation" && (
        <p>Pour exercer votre rétractation, écrivez-nous via la page <Link href="/contact">Contact</Link> en indiquant le numéro de commande.</p>
      )}
      {page.slug === "suivi-commande" && (
        <p>Retrouvez une commande avec son numéro et l'e-mail utilisé sur la page <Link href="/commande/suivi">suivi de commande</Link>.</p>
      )}
    </div>
  );
}
