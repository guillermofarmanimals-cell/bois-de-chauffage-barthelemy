import Link from "next/link";
import { getCatalog, getIndex, productsBySlugs } from "../lib/catalog";
import { withBase } from "../lib/site";
import ProductCard from "../components/ProductCard";

export default function HomePage() {
  const { store, reviews, categories, posts } = getCatalog();
  const featured = productsBySlugs(getIndex().homeProductSlugs);
  const roots = categories.filter((c) => !c.parent);
  const latest = [...posts].slice(0, 3);
  return (
    <>
      <section className="hero" style={{ backgroundImage: `url(${store.hero})` }}>
        <div className="wrap">
          <h1>Tienda Biomasa : bois, charbon, briquettes et granulés</h1>
          <p>pour les particuliers et les entreprises</p>
          <div className="audience">
            <div><img src={withBase("/media/wysiwyg/iconParticulares.png")} alt="" /> Particuliers</div>
            <div><img src={withBase("/media/wysiwyg/iconEmpresas.png")} alt="" /> Entreprises</div>
          </div>
        </div>
      </section>
      <section className="section">
        <div className="wrap">
          <h2>Professionnels de la biomasse</h2>
          <p className="lead">Nos produits sont le choix idéal pour qui cherche l'efficacité, la confiance et la responsabilité écologique.</p>
          <div className="benefits">
            <div className="benefit"><img src={withBase("/media/wysiwyg/envioGratuito.png")} alt="" /><strong>Livraison gratuite en France, en 3 à 5 jours ouvrés</strong></div>
            <div className="benefit"><img src={withBase("/media/wysiwyg/sinPedidoMinimo.png")} alt="" /><strong>Sans minimum de commande</strong></div>
            <div className="benefit"><img src={withBase("/media/wysiwyg/AsesoriamientoGratuito.png")} alt="" /><strong>Conseil gratuit</strong></div>
            <div className="benefit"><img src={withBase("/media/wysiwyg/envioEspana.png")} alt="" /><strong>Livraison gratuite</strong></div>
          </div>
        </div>
      </section>
      <section className="section" style={{ background: "var(--sand)" }}>
        <div className="wrap">
          <h2>Nouveautés</h2>
          <div className="grid">
            {featured.map((p) => <ProductCard key={p.slug} product={p} />)}
          </div>
        </div>
      </section>
      <section className="section">
        <div className="wrap">
          <h2>Nos clients nous recommandent</h2>
          <div className="reviews">
            {reviews.map((r) => (
              <blockquote className="review" key={r.author}>
                <p>« {r.text} »</p>
                <strong>{r.author}</strong>
              </blockquote>
            ))}
          </div>
        </div>
      </section>
      <section className="section" style={{ paddingTop: 0 }}>
        <div className="wrap">
          <h2>La boutique</h2>
          <div className="cats">
            {roots.map((c) => (
              <Link key={c.slug} href={`/c/${c.slug}`}>
                <img src={c.banner} alt="" />
                <span>{c.name}</span>
              </Link>
            ))}
          </div>
        </div>
      </section>
      <section className="section" style={{ background: "#fff" }}>
        <div className="wrap">
          <h2>Dernières actualités</h2>
          <div className="posts">
            {latest.map((p) => (
              <article key={p.slug}>
                {p.image && <img src={p.image} alt="" />}
                <h3><Link href={`/blog/${p.slug}`}>{p.title}</Link></h3>
              </article>
            ))}
          </div>
          <p style={{ textAlign: "center" }}><Link className="btn" href="/blog">Toutes les actualités</Link></p>
        </div>
      </section>
    </>
  );
}
