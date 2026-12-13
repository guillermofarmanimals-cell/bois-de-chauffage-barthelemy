import Link from "next/link";
import { getCatalog } from "../../lib/catalog";

export const metadata = { title: "Actualités", description: "Conseils bois de chauffage, charbon de bois, granulés et barbecue." };

export default function BlogPage() {
  const { posts } = getCatalog();
  return (
    <div className="wrap" style={{ paddingBottom: 40 }}>
      <h1 className="page-title">Actualités</h1>
      <div className="posts">
        {posts.map((p) => (
          <article key={p.slug}>
            {p.image && <img src={p.image} alt="" />}
            <h2><Link href={`/blog/${p.slug}`}>{p.title}</Link></h2>
            {p.date && <p className="sku">{p.date}</p>}
          </article>
        ))}
      </div>
    </div>
  );
}
