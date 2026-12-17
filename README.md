# 418.cloud

Le service de **418.extension** : le site, l'API de contenu et le catalogue
d'OpenArchi. Symfony 7.4 derrière nginx et php-fpm, dans un conteneur, avec une
base SQLite.

- **le site** (`/`, `/wiki`, `/news/<version>`) : l'accueil, le wiki des
  fonctionnalités et les patch notes ;
- **l'API de contenu** (`/api/wiki`, `/api/news`, `/api/news/<version>`) : le
  même contenu en JSON, avec le HTML déjà rendu ;
- **le catalogue** (`/api.json`) : les fournisseurs et modèles qu'OpenArchi
  sait employer, servi tel quel depuis `data/catalogue.json` ;
- **l'administration** (`/admin`) : le wiki et les patch notes s'éditent ici,
  sans commit.

La conception : [`docs/designs/symfony-contenu-lecteur-pda.md`](docs/designs/symfony-contenu-lecteur-pda.md).

## Ce qu'il y a

```
src/
├── Controller/       Site, Api, Catalogue (/api.json, /sante), Connexion, Admin/
├── Entity/           Page (wiki ou note) et Section (blocs texte/code en JSON)
├── Service/          Rendu (le seul qui produit le HTML), Catalogue, Medias
├── Security/         l'admin unique, la limite TOTP, le filtre des images
├── EventListener/    en-têtes HTTP (ETag, CORS, cache), erreurs JSON de l'API…
└── Form/             sections et blocs de l'admin, filtre HTML à l'enregistrement
templates/            Twig : site, partials des blocs, connexion, surcharges
└── components/       composants réutilisables (voir plus bas)
public/assets/        composants.css · 418.css · admin.css · theme.js · admin.js · vendor/tinymce/
data/                 catalogue.json (généré) · maison.json (tenu à la main)
outils/               generer.py (le catalogue) · routeur.php (php -S)
docker/               nginx, php-fpm, php.ini, demarrer.sh
tests/                routes.php (de bout en bout) · noyau.php (filtre, médias, TOTP)
```

## Les composants

Une seule source pour l'apparence du site **et** de l'admin :

- `public/assets/composants.css` : les jetons (couleurs de 418.extension,
  polices, rayons) et les composants. Noms en français, pour ne pas croiser
  Bootstrap dans l'admin. `.nuit` passe une zone en scène sombre.
- `templates/components/` : leur gabarit Twig, appelé avec `<twig:Nom …>`.

| composant | CSS | rôle |
|---|---|---|
| `<twig:Bouton>` | `.bouton--plein`, `.bouton--verre`, `.bouton--large` | lien si `href`, sinon `<button>` |
| `<twig:Carte>` | `.carte`, `.carte--lien` | surface, cliquable si `href` ; `etiquette`, `titre` |
| `<twig:Pastille>` | `.pastille--ok/attente/erreur` | un état |
| `<twig:Surtitre>` | `.surtitre` | petit titre en capitales |
| `<twig:Champ>` | `.champ`, `.champ-code` | étiquette + champ |
| `<twig:BlocCode>` | `.bloc-code` | code + bouton Copier (theme.js) |
| `<twig:Etapes>` | `.etapes` | étapes d'un parcours |
| `<twig:Hero>` | `.hero`, `.hero--vitrine` | la scène de l'accueil (blocs `boutons`, `pied`) |

`418.css` ne garde que la base et les mises en page (barre, hero, vitrine,
connexion, wiki) ; `admin.css` branche EasyAdmin sur les mêmes jetons.

## Travailler en local

PHP 8.4+ avec `intl`, `pdo_sqlite`, `fileinfo`, `mbstring`, `openssl`.

```bash
composer install
mkdir -p var/donnees
php bin/console doctrine:migrations:migrate -n
php -S localhost:8418 -t public outils/routeur.php   # http://localhost:8418
php tests/routes.php                                 # les routes, de bout en bout
php tests/noyau.php                                  # filtre HTML, médias, limite TOTP
```

Pour se connecter à l'admin en local, mettre `ADMIN_HASH` et `ADMIN_TOTP` dans
`.env.local` (voir plus bas). Sans eux, personne ne peut se connecter.

## Mettre à jour le catalogue

```bash
python outils/generer.py              # écrit data/catalogue.json
git diff data/catalogue.json          # ce qui change : relire AVANT de pousser
```

Ajouter un fournisseur : une entrée dans `SERVIS` (`outils/generer.py`) s'il
est chez models.dev, dans `data/maison.json` sinon. Le catalogue est cuit dans
l'image : le changer, c'est commit puis *Pull and redeploy*.

## Créer l'administrateur

```bash
php bin/console security:hash-password                # → ADMIN_HASH
php -r 'require "vendor/autoload.php"; echo ParagonIE\ConstantTime\Base32::encodeUpperUnpadded(random_bytes(20)), "\n";'   # → ADMIN_TOTP
```

Ajouter le secret dans l'application d'authentification (saisie manuelle, ou un
QR code de `otpauth://totp/418.cloud:admin?secret=<ADMIN_TOTP>&issuer=418.cloud`).

**Le hash contient des `$`.** Dans `.env.pile`, l'écrire entre apostrophes
(`ADMIN_HASH='$2y$13$…'`). Dans Portainer, doubler chaque `$` (`$$2y$$13$$…`).
Après un déploiement, vérifier qu'on se connecte bien.

## Déployer

Derrière **Traefik**, qui termine le TLS et route sur le nom, déployé par
**Portainer** depuis ce dépôt :

1. *Stacks → Add stack → Repository* : l'URL du dépôt, la branche,
   *Compose path* `compose.yaml`.
2. *Environment variables* : voir le tableau.
3. *Deploy*. Puis `curl -s https://<domaine>/sante`.

Mettre à jour = pousser, puis *Pull and redeploy* : l'image est reconstruite,
les migrations tournent au démarrage, la base et les images restent dans le
volume `donnees`.

**Supprimer la stack « avec ses volumes » efface tout le contenu.** Il n'y a
pas encore de sauvegarde hors du serveur : c'est la prochaine étape, à faire
avant que le contenu ait de la valeur.

Sans Portainer : `cp .env.pile.exemple .env.pile`, remplir,
`docker compose --env-file .env.pile up -d --build`. (`.env` appartient à
Symfony, il est commité et ne contient aucun secret.)

| variable | défaut | rôle |
|---|---|---|
| `DOMAINE` | — | le nom routé par Traefik |
| `APP_SECRET` | — | secret Symfony (sessions, CSRF) |
| `ADMIN_NOM` | — | identifiant de l'admin |
| `ADMIN_HASH` | — | hash du mot de passe |
| `ADMIN_TOTP` | — | secret du code à 6 chiffres |
| `TRUSTED_PROXIES` | `private_ranges` | adresses dont on croit les `X-Forwarded-*` |
| `RESEAU` | `proxy` | le réseau que Traefik écoute |
| `CERTRESOLVER` | `letsencrypt` | le résolveur déclaré chez Traefik |
| `ENTREE` | `websecure` | le point d'entrée HTTPS de Traefik |

## Les routes

```
GET /api.json                 catalogue OpenArchi   200 · 304 (ETag) · 503 s'il est illisible
GET /sante                    healthcheck           200 si la base et le catalogue répondent

GET /api/wiki?format=1        le wiki publié        404 s'il n'existe pas
GET /api/news?format=1        {format, versions}    de la plus récente à la plus ancienne
GET /api/news/<v>?format=1    une note publiée      404 sinon ; format absent ou ≠ 1 → 400

GET /                         l'accueil (?version et ?theme acceptés)
GET /wiki                     le wiki, avec ou sans « / »
GET /news                     la dernière note, avec ou sans « / »
GET /news/<v>                 une note ; inconnue → « pas encore de note » en 200

/login, /2fa, /admin          l'administration (mot de passe puis code TOTP)
/assets/…, /bundles/…, /medias/…   fichiers servis par nginx
```

L'API envoie le HTML déjà rendu, avec les images et liens internes en URL
absolue. Dans `format: 1`, on ne fait que des ajouts : une rupture demandera un
nouveau format.

## La sécurité de l'admin, en bref

- Mot de passe (5 essais par 15 min), puis code TOTP (5 codes faux → session
  détruite et IP bloquée 15 min).
- Le HTML des blocs passe dans un filtre en liste blanche **à l'enregistrement** :
  pas de script, pas de style, pas d'attribut `on…`, liens en https/mailto ou
  internes, images seulement depuis `/medias/`.
- Images : PNG, JPEG ou WebP, 5 Mo au plus, type lu dans le fichier, renommées
  par leur empreinte, servies avec `nosniff`. Pas de SVG.
- Connexions journalisées avec l'IP (`docker logs`).
