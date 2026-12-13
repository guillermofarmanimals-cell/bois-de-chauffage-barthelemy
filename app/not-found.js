import Link from "next/link";

export default function NotFound() {
  return (
    <div className="wrap empty">
      <h1 className="page-title">Page introuvable</h1>
      <p>Cette adresse n'existe pas dans la boutique.</p>
      <Link className="btn" href="/">Retour à l'accueil</Link>
    </div>
  );
}
