# Tienda Biomasa — boutique Laravel

Copie en français de [tiendabiomasa.com](https://tiendabiomasa.com/) (SAS BOIS DE CHAUFFAGE BARTHELEMY, SIREN 910 265 180, SIRET 910 265 180 00018, N° TVA FR45910265180, EUID FR1203.910265180, 910 265 180 RCS RODEZ, LE BOURG, 12550 SAINT-JUERY), désormais une application **Laravel 13** (PHP 8.3+). Le catalogue, les photos, les prix TTC à 21 % et la livraison reprennent la copie Next.js : 71 produits, 12 catégories, 15 articles, les pages d'information et les pages légales.

Laravel 13 est la version stable actuelle. Elle demande **PHP 8.3 ou plus récent** (8.2 ne suffit pas pour cette version du framework).

Le site statique déjà en ligne ne change pas : la copie Next.js est dans [`legacy/`](legacy/) et le workflow GitHub Pages la publie toujours sur

**https://guillermofarmanimals-cell.github.io/tienda-biomasa-fr/**

## Lancer en local

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Ouvrir http://localhost:8000

SQLite est le choix par défaut (`DB_CONNECTION=sqlite`). Pour MySQL, commenter cette ligne dans `.env` et renseigner `DB_CONNECTION=mysql` avec `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`, puis relancer `php artisan migrate --seed`.

Les feuilles de style sont déjà compilées dans `public/build`. Pour les modifier :

```bash
npm install
npm run dev
```

`npm run build` régénère `public/build` avant un déploiement.

Les tests :

```bash
php artisan test
```

### Comptes et code promo (données de démonstration)

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Administration (`/admin`) | `admin@boutique-biomasse.fr` | `admin1234` |
| Client | `demo@boutique-biomasse.fr` | `demo1234` |

Changez ces mots de passe avant toute mise en production. Le code promo de démonstration est `BIENVENUE10` (−10 % sur les articles, hors livraison).

La commande `10001` est déjà enregistrée pour le client démo : un sac de hêtre de 12 kg livré à Madrid. Le suivi est sur `/commande/suivi`.

## Ce que fait la boutique

- Les mêmes adresses que la copie Next.js : `/c/...`, `/p/...`, `/blog/...`, `/info/...`, `/panier`, `/commande`, `/commande/confirmation`, `/commande/suivi`, `/compte`, `/compte/connexion`, `/compte/inscription`, `/compte/mot-de-passe`, `/favoris`, `/comparer`, `/contact`, `/recherche`.
- Panier en session, commande enregistrée en base, compte client, favoris (session, et base si le client est connecté), comparaison (4 produits), recherche, formulaire de contact.
- Prix en euros, TVA 21 %, format français. Livraison reconstituée comme sur la copie Next.js : retrait à SAINT-JUERY 0 €, un sac dont le port de base est 12,92 € coûte 14,92 € à Madrid, palette offerte en péninsule et 50 € aux Baléares.
- Les photos, polices et le CSS d'origine sont réutilisés (`legacy/public/media`, `legacy/public/fonts`, reliés depuis `public/`).

## Paiement

`PAYMENT_DRIVER=demo` par défaut : la commande est enregistrée et **aucun débit** n'est envoyé. Les clés restent dans `.env`, jamais dans le dépôt.

| Moyen | Réglage | Sans clé, ou avec `PAYMENT_DRIVER=demo` |
| --- | --- | --- |
| Virement | `BANK_IBAN`, `BANK_BIC`, `BANK_ACCOUNT_HOLDER` | Commande en attente. L'IBAN s'affiche s'il est renseigné. |
| Contre-remboursement | — | Toujours disponible. |
| Carte Redsys | `CARD_PROVIDER=redsys`, `REDSYS_MERCHANT_CODE`, `REDSYS_SECRET_KEY`, `REDSYS_TERMINAL` | Démonstration. En mode `live`, formulaire signé vers Redsys (URL de test par défaut). |
| Carte Stripe | `CARD_PROVIDER=stripe`, `STRIPE_SECRET_KEY` | Démonstration, sinon Stripe Checkout. |
| PayPal | `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_ENV` | Démonstration, sinon PayPal (sandbox tant que `PAYPAL_ENV` n'est pas `live`). |
| Bizum | `REDSYS_BIZUM=1` et les clés Redsys | Même redirection Redsys, moyen `z`. |

Passez `PAYMENT_DRIVER=live` seulement quand les clés du moyen choisi sont en place. S'il en manque une, ce moyen retombe en démonstration.

Les pilotes sont `App\Payments\DemoDriver`, `OfflineDriver`, `RedsysDriver`, `StripeDriver` et `PaypalDriver`, choisis par `App\Payments\PaymentManager`.

## Administration

`/admin` (connexion séparée). Le compte client n'y entre pas.

- Produits : nom, prix, stock, SKU, textes.
- Catégories, commandes (changement de statut), articles du blog, messages du formulaire de contact.

Les déclinaisons, paliers palette et photos se gèrent dans les données seedées. L'écran produit ne réécrit pas encore ces listes une par une.

## Déployer sur Hostinger

L'hébergement visé est un site **PHP** (Shared, Cloud ou Agency), pas l'hébergement Node de la copie Next.js. PHP **8.3+**, Composer, et une base MySQL créée dans hPanel.

1. Dans hPanel, créez le site et une base MySQL. Notez l'hôte (souvent `localhost`), le nom, l'utilisateur et le mot de passe.
2. Réglez la version PHP sur 8.3 ou 8.4, et le **répertoire racine du domaine** sur le dossier `public` de l'application (par exemple `public_html/public` si le projet est dans `public_html`). Le fichier servi doit être `public/index.php`, pas la racine du dépôt.
3. Envoyez le code par Git (hPanel → Avancé → Git) ou par archive, **sans** `vendor/`, `node_modules/`, `.env` ni `database/database.sqlite`.
4. En SSH, dans le dossier du projet :

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

5. Dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://votre-domaine`, `DB_CONNECTION=mysql` et les identifiants MySQL. Laissez `PAYMENT_DRIVER=demo` tant que les clés de paiement ne sont pas les vôtres.
6. Puis :

```bash
php artisan migrate --force --seed
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

7. Les photos et les polices sont des liens symboliques `public/media` → `../legacy/public/media` et `public/fonts` → `../legacy/public/fonts`. Si l'hébergeur ne suit pas ces liens, copiez les deux dossiers :

```bash
rm public/media public/fonts
cp -a legacy/public/media public/media
cp -a legacy/public/fonts public/fonts
```

8. `public/build` est versionné : le site a son CSS sans Node sur le serveur. Si vous changez `resources/css` ou `resources/js`, lancez `npm run build` avant l'envoi.
9. Droits d'écriture sur `storage/` et `bootstrap/cache/`.
10. Le site reste en `noindex` tant que `SITE_INDEXABLE` n'est pas `true`. Ne le publiez pas sur un domaine public avant d'avoir choisi l'adresse : c'est un doublon de la boutique en ligne.

Aucun worker de file ni cron n'est nécessaire pour le parcours commande. Les messages de contact sont enregistrés dans la table `contact_messages` (et listés dans l'administration). Branchez `MAIL_MAILER=smtp` pour envoyer les e-mails de réinitialisation de mot de passe.

## GitHub Pages

`.github/workflows/pages.yml` s'exécute dans `legacy/` (`npm ci`, `npm run build:pages`) et publie `legacy/out`. Un push sur `main` met à jour le site statique, pas l'application Laravel. Les deux peuvent coexister : Pages ne sait pas exécuter PHP.

## Ce qui n'est pas repris tel quel

- Comptes, mots de passe et historique de commandes Magento.
- Le barème de port exact de Magento pour chaque poids : les montants sont ceux déjà reconstitués dans la copie Next.js (voir `legacy/README.md`).
- Les avis produit Ajax d'origine. Les cinq témoignages de l'accueil sont en base.
- L'envoi d'e-mail de commande. Le contact est stocké ; le SMTP reste à configurer.
- Chat, analytics et pixels tiers.
