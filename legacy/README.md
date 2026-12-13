# Tienda Biomasa — boutique Next.js (archive GitHub Pages)

Ce dossier est la copie Next.js d'origine. Le site Laravel vit à la racine du dépôt. GitHub Pages continue de publier **cette** copie (`npm run build:pages` dans `legacy/`) pour que https://guillermofarmanimals-cell.github.io/tienda-biomasa-fr/ ne change pas.

# Tienda Biomasa — boutique en français

Le site statique est en ligne sur GitHub Pages :

**https://guillermofarmanimals-cell.github.io/tienda-biomasa-fr/**

Sur cette adresse, le catalogue, les photos, le panier et le tunnel de commande fonctionnent dans le navigateur. Les comptes, le suivi de commande et le formulaire de contact restent en démonstration (données dans le navigateur, aucun débit, aucun e-mail). Le dépôt `main` contient aussi le mode serveur Node, avec les routes API, pour un hébergement plus tard.

Copie en français (France) de la boutique [tiendabiomasa.com](https://tiendabiomasa.com/), pour Leñas Oliver SL. Le site d'origine est **Magento 2** avec le thème **Smartwave Porto** (`porto_child`, locale `es_ES`). Cette copie est une application **Next.js** autonome : elle reprend le catalogue, les visuels, le panier et le tunnel de commande, et se lance sans installer Magento.

Magento + Porto n'est pas livré comme thème importable : Porto est un thème commercial, et une installation Magento n'est pas un moyen simple de faire tourner la boutique en local. Le catalogue français est aussi exporté en CSV (`export/catalogue-fr.csv`) si vous voulez le réimporter plus tard dans Magento ou un autre outil.

## Lancer en local

```bash
npm install
npm run dev
```

Ouvrir http://localhost:3000

Compte de démonstration : `demo@boutique-biomasse.fr` / `demo1234`

Code promo de démonstration : `BIENVENUE10` (−10 % sur les articles).

Les tests de prix, TVA et livraison :

```bash
npm test
```

Production locale :

```bash
npm run build
npm start
```

## Paiement

Sans clé, la commande est **enregistrée** et **aucun débit** n'est envoyé. Le récapitulatif l'indique. Copier `.env.example` vers `.env.local`.

| Moyen | Variable | Comportement sans clé |
| --- | --- | --- |
| Virement | `BANK_IBAN`, `BANK_BIC`, `BANK_ACCOUNT_HOLDER` | Commande en attente. L'IBAN s'affiche s'il est renseigné. |
| Contre-remboursement | — | Toujours disponible, comme sur la boutique d'origine. |
| Carte (Redsys, défaut) | `REDSYS_MERCHANT_CODE`, `REDSYS_SECRET_KEY`, `REDSYS_TERMINAL` | Mode démonstration. Avec les clés, redirection vers Redsys (URL de test par défaut). |
| Carte (Stripe) | `CARD_PROVIDER=stripe` et `STRIPE_SECRET_KEY` | Redirection Stripe Checkout. |
| PayPal | `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_ENV` | Mode démonstration, sinon PayPal (sandbox tant que `PAYPAL_ENV` n'est pas `live`). |
| Bizum | `REDSYS_BIZUM=1` et les clés Redsys | Même redirection Redsys, moyen de paiement `z`. |

Aucune clé réelle n'est dans le dépôt.

Le tunnel reprend les étapes de la page Magento « Realizar compra » : e-mail, adresse (prénom, nom, société, deux lignes, Espagne, province, ville, code postal, téléphone, NIF/CIF), retrait à l'entrepôt de Vilafamés ou livraison à domicile, virement, contre-remboursement, PayPal, carte, Bizum, code promo, commentaire, case des conditions générales.

## Livraison

Reconstituée à partir d'estimations réelles du checkout Magento (décembre 2026), pas exportée depuis la table d'administration :

- Retrait à l'entrepôt de Vilafamés (Castellón) : 0 €.
- Livraison à domicile : Espagne péninsulaire et Baléares seulement. Les Canaries, Ceuta, Melilla et l'étranger n'ont pas de livraison à domicile sur le site d'origine.
- Cinq zones péninsulaires plus les Baléares. Pour un sac de 12 kg, Castellón / Valence 12,92 € TTC, Madrid 14,92 €, Baléares 23,43 €.
- Une palette (ou une quantité égale au premier palier palette) : livraison offerte en péninsule, 50 € TTC aux Baléares.
- Les quantités intermédiaires utilisent des tranches de poids calées sur ces mesures. Le montant peut donc différer de quelques euros du barème Magento exact, qui n'est pas public.

Les prix affichés restent ceux du site espagnol, TTC, TVA 21 %, au format français (`12,50 €`).

## Déployer

### GitHub Pages

Chaque push sur `main` lance `.github/workflows/pages.yml` : `npm run build:pages` produit un export statique (`output: 'export'`, `basePath` et `assetPrefix` `/tienda-biomasa-fr`, images non optimisées, slash final) et le workflow le publie.

Dans le dépôt : **Settings → Pages → Build and deployment → Source : GitHub Actions**.

Les routes `app/api` sont retirées le temps de cet export (elles ne sont pas compatibles avec un site statique) puis remises en place. `npm run dev` et `npm run build && npm start` continuent de les servir.

```bash
npm run build:pages
```

Le résultat est le dossier `out/`.

### Hébergement Node

N'importe quel hébergement Node 18+ :

```bash
npm install
npm run build
npm start
```

Renseigner les variables d'environnement sur l'hôte. Les commandes, comptes et messages de contact sont des fichiers JSON dans `data/` (non versionnés). Pour plusieurs instances, il faudra une base à la place de ces fichiers.

Le site est en `noindex` tant que `SITE_INDEXABLE` n'est pas `true`. Ne le publiez pas sur un domaine public avant d'avoir choisi l'adresse : c'est un doublon de la boutique en ligne.

## Ce qui a été copié

- 71 fiches produit publiques, 12 catégories, 15 articles du blog Magefan, les pages d'information et les pages légales (conditions, cookies, confidentialité, rétractation, livraison).
- Photos, logo, favicon, bannières et icônes dans `public/media`.
- Polices Poppins et Oswald (latin) dans `public/fonts`.

## Ce qui n'est pas reproductible tel quel

- Les comptes clients, mots de passe et historique de commandes Magento (réservés à l'admin).
- Les règles de codes promo Magento. Seul `BIENVENUE10` est fourni pour la démo.
- Le barème de port exact pour chaque poids et chaque quantité (voir plus haut).
- Les avis produit chargés en Ajax : l'URL publique renvoyait une 404. Les cinq témoignages de la page d'accueil sont repris et traduits.
- Le chat Zendesk, Google Analytics, Clarity et les pixels PayPal : ce sont des services tiers, pas le contenu de la boutique. Le bouton Aide ouvre la page Contact.
- Deux images de démonstration du thème Porto, hébergées sur portotheme.com, qui répondaient 403.
- Trois URL du sitemap qui répondent 404 (`saco-pellets-enplusa1-lo.html`, `saco-de-carbon-de-alcornoque-15-kg.html`, un article « pizza negra »).
- 24 fiches sont en ligne mais absentes des grilles de catégories actuelles. Elles sont rangées dans la catégorie française qui correspond à leur nom.
- La page « privacy policy » par défaut de Magento a été ignorée : les textes utilisés sont `/lopd` et `/cookies`.
