import { notFound } from "next/navigation";
import Link from "next/link";
import { getCatalog, categoryProducts } from "../../../lib/catalog";
import { prefixHtml, withBase } from "../../../lib/site";
import ProductCard from "../../../components/ProductCard";

export const dynamicParams = false;

export function generateStaticParams() {
  return getCatalog().categories.map((c) => ({ slug: c.slug }));
}

export function generateMetadata({ params }) {
  const cat = getCatalog().categories.find((c) => c.slug === params.slug);
  if (!cat) return {};
  return { title: cat.metaTitle || cat.name, description: cat.metaDescription || cat.name };
}

export default function CategoryPage({ params }) {
  const catalog = getCatalog();
  const cat = catalog.categories.find((c) => c.slug === params.slug);
  if (!cat) notFound();
  const products = categoryProducts(cat);
  const children = catalog.categories.filter((c) => c.parent === cat.slug);
  const parent = catalog.categories.find((c) => c.slug === cat.parent);
  return (
    <div className="wrap">
      <div className="crumbs">
        <Link href="/">Accueil</Link> <span>›</span>
        {parent && <><Link href={`/c/${parent.slug}`}>{parent.name}</Link> <span>›</span></>}
        <span>{cat.name}</span>
      </div>
      <h1 className="page-title">{cat.name}</h1>
      <div className="layout">
        <aside className="side">
          <div className="filter">
            <strong>Acheter par catégorie</strong>
            {(children.length ? children : catalog.categories.filter((c) => c.parent === (cat.parent || cat.slug) || c.slug === cat.slug)).map((c) => (
              <Link key={c.slug} href={`/c/${c.slug}`}>{c.name} <span>{c.productSlugs.length}</span></Link>
            ))}
          </div>
          <div className="side-box">
            <img src={withBase("/media/wysiwyg/footerBiomasa.jpg")} alt="" />
            <div className="pad">
              <strong>Service client</strong>
              <div>{catalog.store.phoneDisplay}</div>
              <a href={`mailto:${catalog.store.email}`}>{catalog.store.email}</a>
            </div>
          </div>
          <div className="promo">
            Livraison offerte dans toute l'Espagne à partir d'une palette
            <small>* hors îles</small>
          </div>
        </aside>
        <div>
          {cat.descriptionHtml && <div className="prose" dangerouslySetInnerHTML={{ __html: prefixHtml(cat.descriptionHtml) }} />}
          <div className="toolbar"><span>{products.length} article{products.length > 1 ? "s" : ""}</span></div>
          <div className="grid grid-3">
            {products.map((p) => <ProductCard key={p.slug} product={p} />)}
          </div>
        </div>
      </div>
    </div>
  );
}
