import Link from "next/link";
import { notFound } from "next/navigation";
import { getCatalog, getPost } from "../../../lib/catalog";
import { prefixHtml } from "../../../lib/site";

export const dynamicParams = false;

export function generateStaticParams() {
  return getCatalog().posts.map((p) => ({ slug: p.slug }));
}

export function generateMetadata({ params }) {
  const post = getPost(params.slug);
  if (!post) return {};
  return { title: post.metaTitle || post.title, description: post.metaDescription || post.title };
}

export default function PostPage({ params }) {
  const post = getPost(params.slug);
  if (!post) notFound();
  return (
    <article className="wrap prose" style={{ paddingBottom: 48 }}>
      <div className="crumbs"><Link href="/blog">Actualités</Link> <span>›</span> <span>{post.title}</span></div>
      <h1 className="page-title">{post.title}</h1>
      {post.date && <p className="sku">{post.date}</p>}
      {post.image && <img src={post.image} alt="" style={{ borderRadius: 12, maxHeight: 420, objectFit: "cover", width: "100%" }} />}
      <div dangerouslySetInnerHTML={{ __html: prefixHtml(post.html) }} />
    </article>
  );
}
