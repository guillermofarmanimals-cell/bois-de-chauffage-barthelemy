import Link from "next/link";
import { notFound } from "next/navigation";
import { getCatalog, getProduct, productsBySlugs } from "../../../lib/catalog";
import { prefixHtml } from "../../../lib/site";
import BuyBox from "../../../components/BuyBox";
import ProductCard from "../../../components/ProductCard";

export const dynamicParams = false;

export function generateStaticParams() {
  return getCatalog().products.map((p) => ({ slug: p.slug }));
}

export function generateMetadata({ params }) {
  const product = getProduct(params.slug);
  if (!product) return {};
  return {
    title: product.metaTitle || product.name,
    description: product.metaDescription || product.name,
  };
}

export default function ProductPage({ params }) {
  const product = getProduct(params.slug);
  if (!product) notFound();
  const catalog = getCatalog();
  const category = catalog.categories.find((c) => product.categorySlugs.includes(c.slug) && c.parent)
    || catalog.categories.find((c) => product.categorySlugs.includes(c.slug));
  const parent = category?.parent ? catalog.categories.find((c) => c.slug === category.parent) : null;
  const related = productsBySlugs(product.relatedSlugs || []).slice(0, 4);
  return (
    <div className="wrap">
      <div className="crumbs">
        <Link href="/">Accueil</Link>
        {parent && <><span>›</span><Link href={`/c/${parent.slug}`}>{parent.name}</Link></>}
        {category && <><span>›</span><Link href={`/c/${category.slug}`}>{category.name}</Link></>}
        <span>›</span><span>{product.name}</span>
      </div>
      <BuyBox product={product} />
      <div className="prose" dangerouslySetInnerHTML={{ __html: prefixHtml(product.descriptionHtml) }} />
      {product.attributes?.length > 0 && (
        <table className="cart-table">
          <tbody>
            {product.attributes.map((a) => (
              <tr key={a.label}><th>{a.label}</th><td>{a.value}</td></tr>
            ))}
          </tbody>
        </table>
      )}
      {related.length > 0 && (
        <section className="section">
          <h2>Produits associés</h2>
          <div className="grid">{related.map((p) => <ProductCard key={p.slug} product={p} />)}</div>
        </section>
      )}
    </div>
  );
}
