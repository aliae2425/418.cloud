# 418.cloud en Symfony : contenu éditable en base, API d'abord

*   **Author:** aliae2425
*   **Status:** Proposed
*   **Date:** 2026-12-16 (révisé après la relecture EGM)

--------------------------------------------------------------------------------

## Overview

418.cloud est le site et l'API de 418.extension : accueil, wiki des
fonctionnalités, patch notes par version, et `/api.json`, le catalogue des
modèles LLM lu par OpenArchi. Il tient aujourd'hui en environ 600 lignes de PHP
sans dépendance, dans un conteneur nginx + php-fpm, derrière Traefik sur un VPS,
déployé par Portainer depuis git.

Ce document décrit **la réécriture de 418.cloud en Symfony**, repartie de zéro :

1.  **Un projet neuf.** Sur une branche dédiée, un commit de nettoyage supprime
    l'ancien code. On ne garde que les fichiers statiques de `public/assets/`
    (`418.css`, `theme.js`, `fond.jpg`) et la chaîne du catalogue OpenArchi
    (`data/catalogue.json`, `data/maison.json`, `outils/generer.py`).
2.  **L'API d'abord.** Le wiki et les patch notes vivent dans une base SQLite,
    sous forme de sections et de blocs. L'API JSON (`/api/wiki`, `/api/news`)
    est construite en premier : c'est elle qui fixe le format du contenu. Les
    pages HTML et l'administration viennent ensuite, sur cette base.
3.  **Une administration** (EasyAdmin) protégée par mot de passe et double
    authentification (2FA, code TOTP), pour éditer le contenu sans toucher au
    code.

Rien n'est en production aujourd'hui : on n'a ni contenu à reprendre ni
compatibilité à garantir, sauf la sortie de `/api.json` dont OpenArchi a besoin.
La base démarre vide et sera remplie depuis l'admin.

**Plus tard, dans des documents à part :** la sauvegarde (export git, Plakar),
le lecteur PDA dans PDA.Extension et les corrections de 418.extension (garde de
navigation, annonce des notes). Ils s'appuieront sur l'API décrite ici.

Qui est concerné :

*   l'administrateur (aliae2425), seul rédacteur pour l'instant, qui se connecte
    depuis n'importe où ;
*   OpenArchi, qui lit `/api.json` ;
*   les visiteurs du site et les fenêtres WebView2 de 418.extension ;
*   plus tard, le lecteur PDA, qui lira l'API.

## The Problem

**Modifier le contenu demande de modifier le code.** Le wiki est un tableau PHP
de 12 sections écrit dans `gabarits/wiki.php`. Une patch note est un fichier HTML
à copier depuis `contenu/news/modele.html`. Chaque correction demande un commit,
un push puis un *Pull and redeploy* dans Portainer. Aucune patch note n'a jamais
été publiée : `contenu/news/` ne contient que la page type.

**Le contenu existe en deux copies qui divergent.** pda.cloud est une copie
manuelle de 418.cloud. Elle a déjà un commit de retard, sert des routes que 418
n'a plus et ne porte toujours pas la marque PDA. Son `compose.yaml` réutilise les
mêmes noms de routeur Traefik que 418.cloud : une pile oubliée entrerait en
collision avec la vraie.

**Il n'existe aucune source de contenu qu'un autre client puisse lire.** Le
contenu n'est disponible qu'en HTML assemblé par du PHP. Un lecteur aux
couleurs de PDA, ou tout autre client, devrait le recopier.

## Goals

*   **pda.cloud est retiré :** pile Portainer, DNS, dépôt archivé.
*   **Un projet Symfony neuf** remplace tout l'ancien code, sur une branche avec
    un commit de nettoyage. On garde `public/assets/` et la chaîne du catalogue.
*   **OpenArchi continue de fonctionner :** `GET /api.json` renvoie le même JSON
    qu'aujourd'hui (`version: 2`, même structure), avec un ETag calculé sur le
    contenu, le 304 sur `If-None-Match` (forme `W/` acceptée), CORS `*` avec
    `Access-Control-Expose-Headers: ETag`, et un 503 si le catalogue est
    illisible. La source peut être un fichier ou la base : seule la sortie
    compte.
*   **L'API de contenu existe avant le site** : `/api/wiki`, `/api/news` et
    `/api/news/{version}`, en `format: 1`, avec le HTML déjà rendu par le
    serveur. Elle fonctionne sur une base vide.
*   **Le contenu est fait de sections qui contiennent des blocs**, d'une liste
    fermée de types :
    *   **texte** : HTML édité dans TinyMCE (paragraphes, sous-titres, listes,
        tableaux, liens, images), filtré par une liste blanche à
        l'enregistrement ;
    *   **code** : un bloc de code avec le bouton « Copier ».

    Une section a un titre, une ancre fixée à sa création, et peut être marquée
    `webSeulement` (visible sur le site, absente de l'API). Le serveur n'a aucune
    notion de marque.
*   **Le site HTML** (`/`, `/wiki`, `/news`, `/news/{version}`) rend le même
    contenu avec `418.css`.
*   **Le wiki et les patch notes s'éditent dans l'admin** et sont visibles dès la
    requête suivante (ETag + `no-cache`). Un contenu non publié n'apparaît nulle
    part.
*   **Images envoyées depuis l'admin** (PNG, JPEG, WebP ; pas de SVG), stockées
    sur le volume Docker et servies par nginx sous `/medias/`.
*   **L'admin est protégée :** mot de passe, 2FA (code TOTP), limite de
    tentatives sur le mot de passe **et** sur le code, jamais de CORS ni de cache
    public.
*   **Le contenu survit aux redéploiements :** la base et les images sont sur un
    volume Docker nommé. (La sauvegarde hors du serveur vient plus tard.)

## Non-Goals

*   **Reprendre le contenu actuel.** La base démarre vide ; le wiki sera ressaisi
    dans l'admin.
*   **Garder les URL déjà livrées.** Les versions installées de 418.extension
    ouvrent `/news/v{version}` et `/?version=…&theme=…`. On garde ces chemins
    quand c'est naturel, sans le garantir : une erreur côté extension est
    acceptée et sera corrigée plus tard.
*   **La sauvegarde hors du serveur** (export JSON vers git, Plakar, instantanés
    par page, restauration d'une page). Seconde phase.
*   **Le lecteur PDA et toute modification de PDA.Extension.** Seconde phase.
*   **Les corrections de 418.extension** (garde de navigation, annonce des notes
    après vérification de l'API). Seconde phase.
*   **OpenArchi.** Seule la sortie de `/api.json` est garantie.
*   **Une médiathèque.** Les images envoyées ne sont ni listées ni supprimées
    depuis l'admin.
*   **Plusieurs utilisateurs.** Pas d'entité User ni de rôles tant qu'il n'y a
    qu'un administrateur.
*   **Une négociation de format.** L'API n'accepte que `format=1`. Un format 2
    sera conçu le jour où il faudra rompre le contrat.
*   **Une préproduction.** Rien n'est en production : on déploie directement.

## Open Questions

Aucune.

## Critical User Journeys (CUJs)

### CUJ 1 : OpenArchi lit le catalogue

*   **Given** : le nouveau 418.cloud est déployé.
*   **When** : OpenArchi appelle `GET /api.json` avec l'ETag de son dernier
    appel.
*   **Then** : il reçoit un 304 si le catalogue n'a pas changé, sinon le même JSON
    qu'avant la réécriture.

### CUJ 2 : un client lit l'API sur une base vide

*   **Given** : la base vient d'être créée, sans aucune page.
*   **When** : un client appelle `GET /api/wiki?format=1` puis
    `GET /api/news?format=1`.
*   **Then** : `/api/wiki` répond 404 `{"erreur": "…"}` et `/api/news` répond 200
    `{"format": 1, "versions": []}`.

### CUJ 3 : publier une patch note

*   **Given** : l'administrateur est connecté à `/admin` (mot de passe + code
    TOTP).
*   **When** : il crée la note « v2.16.0 » avec une section contenant un bloc
    texte (sous-titre, paragraphe, liste, image envoyée) et un bloc code, puis la
    marque « publiée ».
*   **Then** : `/news/v2.16.0` l'affiche dans un navigateur ;
    `/api/news/v2.16.0?format=1` la renvoie en JSON avec l'image en URL absolue ;
    `/api/news` la liste en premier.

### CUJ 4 : un redéploiement ne perd rien

*   **Given** : le wiki et deux notes sont publiés, avec des images.
*   **When** : l'auteur pousse un commit et fait *Pull and redeploy*.
*   **Then** : le conteneur est reconstruit ; la base et `medias/`, sur le volume,
    sont intacts ; le nouveau code tourne (aucun ancien cache).

### CUJ 5 : une tentative de connexion forcée

*   **Given** : quelqu'un connaît le mot de passe admin, pas le secret TOTP.
*   **When** : il essaie des codes TOTP.
*   **Then** : au 5ᵉ code faux, la session est déconnectée et son adresse IP est
    bloquée 15 minutes.

## Technical Plan (Architecture)

### Vue d'ensemble

```text
                         VPS (Traefik, TLS)
   ┌────────────────────────────────────────────────────────┐
   │ conteneur 418cloud : nginx + php-fpm (Symfony)         │
   │                                                        │
   │  /api/wiki /api/news ──┐                               │
   │                        ├── Rendu (partials Twig) ──┐   │
   │  /  /wiki  /news ──────┘                           │   │
   │                                                    ▼   │      volume « donnees »
   │  /login /2fa /admin ── EasyAdmin ─────────────► Doctrine ──► contenu.sqlite
   │                     └─ envoi d'images ─────────────────────► medias/
   │  /medias/*  ── nginx ──────────────────────────────────────► medias/
   │  /api.json  ── fichier data/catalogue.json (dans l'image)  │
   │  /sante     ── SELECT 1 + catalogue                        │
   └────────────────────────────────────────────────────────┘
```

Un seul service, **Rendu**, transforme une section en HTML avec des partials
Twig. L'API et les pages l'appellent tous les deux : le HTML est le même partout.

### Pile

*   PHP 8.4 (image `php:8.4.<n>-fpm-alpine`, version exacte fixée au moment de
    l'implémentation), Symfony 7.4 LTS, squelette minimal. Bundles :
    `twig-bundle`, `orm-pack`, `monolog-bundle`, `html-sanitizer` (étape 2) ;
    `easyadmin-bundle`, `security-bundle`, `rate-limiter`, `scheb/2fa-bundle`,
    `scheb/2fa-totp` (étape 4).
*   Pas d'AssetMapper, de Webpack Encore, d'API Platform, de NelmioCors ni de
    Messenger. `public/assets/` est servi par nginx comme aujourd'hui.
*   TinyMCE 7 (GPL) copié dans le dépôt à une version exacte, chargé par l'admin
    seulement.

### Modèle de données

```text
Page
  id
  type        'wiki' | 'news'
  cle         'wiki' pour le wiki, 'v2.16.0' pour une note (unique)
  titre
  publiee     bool
  majLe       datetime
  sections    → Section[] (triées par ordre)

Section
  id
  page        → Page
  ordre       int
  ancre       slug unique dans la page, fixé à la création
  titre
  webSeulement bool   (absente de l'API)
  blocs       JSON : liste de { "type": "texte", "html": "..." }
                              | { "type": "code",  "code": "..." }
```

*   Le wiki est **une seule** Page (`cle = wiki`). Une patch note est une Page
    par version. Les versions sont triées avec `version_compare`, de la plus
    récente à la plus ancienne.
*   Les blocs sont stockés en JSON : ajouter un type ne demande pas de
    migration. Un type inconnu au rendu donne une chaîne vide et une ligne de
    journal.
*   `ancre` ne change plus après l'enregistrement de la section : elle sert de
    `#id`, d'entrée du sommaire, et plus tard de clé pour le lecteur PDA.

### Contrat de l'API (`format: 1`)

| Route | Réponse |
|---|---|
| `GET /api/wiki?format=1` | 200 : la page wiki publiée ; 404 si elle n'existe pas ou n'est pas publiée |
| `GET /api/news?format=1` | 200 : `{ "format": 1, "versions": ["v2.16.0", …] }` (vide si aucune note) |
| `GET /api/news/{version}?format=1` | 200 : la note publiée ; 404 sinon |
| `format` absent ou différent de `1` | 400 `{ "erreur": "format attendu : 1" }` |

```json
{
  "format": 1,
  "cle": "v2.16.0",
  "titre": "Nouveautés v2.16.0",
  "majLe": "2026-12-20T10:00:00+01:00",
  "sections": [
    { "ancre": "export", "titre": "Export",
      "html": "<section id=\"export\"><h2>Export</h2>…</section>" }
  ]
}
```

*   Seul `sections[].html` porte le contenu. Les sections `webSeulement` sont
    absentes.
*   Dans ce HTML, les `src="/medias/…"` et les liens internes `href="/…"` sont
    rendus **absolus** (`https://<hôte de la requête>/…`), pour qu'un client
    sur un autre domaine puisse les suivre. Les liens `#ancre` restent relatifs.
*   **Ce qui fait partie du contrat :** les clés ci-dessus et la structure HTML
    produite par les partials (`section[id]`, `h2`, `h3`, `h4`, `p`, `ul`, `ol`,
    `table`, `pre > code`, `img`, `blockquote`). Dans `format: 1`, on ne fait
    que des ajouts ; une rupture demandera un nouveau format.
*   Toutes les réponses `/api/*` : ETag + `Cache-Control: no-cache`, CORS `*`
    avec `Expose-Headers: ETag`. Les erreurs sont en JSON `{ "erreur": "…" }`.

### Site HTML

| Route | Rôle |
|---|---|
| `GET /` | accueil (hero 418) ; `?version` et `?theme` acceptés |
| `GET /wiki`, `/wiki/` | le wiki publié, toutes ses sections, sommaire à gauche ; page « Wiki en préparation » s'il n'existe pas encore |
| `GET /news`, `/news/` | la note publiée la plus récente ; page « Aucune note » s'il n'y en a pas |
| `GET /news/{version}` | la note ; inconnue → page « Pas encore de note pour cette version » en 200 |

*   Les deux formes, avec et sans barre oblique finale, sont des chemins de la
    même route (pas de redirection 301).
*   La regex de version est `[A-Za-z0-9_-][A-Za-z0-9_.-]{0,63}`.
*   Pages : ETag + `no-cache`, pas de CORS. Erreurs en HTML.

### Administration et sécurité

*   **Un utilisateur unique** construit à partir de trois variables Portainer :
    `ADMIN_NOM`, `ADMIN_HASH` (bcrypt) et `ADMIN_TOTP` (secret). Pas de table
    utilisateur.
*   `form_login` puis écran TOTP. **Deux limites :** `login_throttling` (5 essais
    par 15 minutes et par IP) sur le mot de passe, et un `RateLimiter` sur les
    échecs TOTP (5 codes faux → déconnexion et IP bloquée 15 minutes).
    `trusted_proxies` est réglé sur le réseau Traefik.
*   Cookie de session `Secure`, `HttpOnly`, `SameSite=Lax`. CSRF sur les
    formulaires, l'envoi d'images et la déconnexion. `/login`, `/2fa`,
    `/2fa_check`, `/logout` et `/admin/*` : `private, no-store`, jamais de CORS.
*   Connexions réussies et échouées journalisées avec l'IP (stderr).
*   **Filtre HTML à l'enregistrement** (sanitizer `contenu`) : balises `p h3 h4 ul
    ol li strong em code br blockquote table thead tbody tr th td a img` ;
    `a[href]` en `https:`, `mailto:`, `#ancre` ou chemin relatif ; `img` avec
    `src`, `alt`, `width`, `height`, et un filtre d'attribut maison qui retire
    `src` s'il ne commence pas par `/medias/`. Le rendu fait confiance au HTML
    stocké, qui ne passe en base qu'après ce filtre.
*   **Envoi d'images** (`POST /admin/medias`) : connexion et CSRF exigés ; plus de
    5 Mo → 413 ; type réel (`finfo`) autre que PNG, JPEG ou WebP → 415 ; fichier
    renommé `<sha256>.<png|jpg|webp>`. nginx `client_max_body_size 6m`, PHP
    `upload_max_filesize=5M` et `post_max_size=6M`.

### Exploitation

*   **Volume nommé** `donnees` monté sur `/srv/var/donnees` (base, `medias/`).
    Le cache Symfony reste dans `/srv/var/cache`, **hors** du volume : chaque
    image apporte son propre cache.
*   **Démarrage** (`docker/demarrer.sh`) : migrations Doctrine, puis php-fpm et
    nginx. Une erreur arrête le conteneur plutôt que de servir une base à moitié
    migrée.
*   **Healthcheck** Docker et Traefik sur `/sante` (`SELECT 1` + lecture du
    catalogue), `start-period` de 30 s.
*   **Variables Portainer :** `DOMAINE`, `APP_SECRET`, `TRUSTED_PROXIES`,
    `ADMIN_NOM`, `ADMIN_HASH`, `ADMIN_TOTP`.

--------------------------------------------------------------------------------

## Alternatives Considered

### A : garder pda.cloud comme serveur PDA (sur un serveur local)

*   **Pour** : le contenu PDA reste servi en HTML, sans code côté extension.
*   **Contre** : un second serveur à héberger, mettre à jour et surveiller. Il
    faudrait aussi le synchroniser, sinon les données divergent, ce qui se
    produit déjà.
*   **Raison du rejet (auteur)** : un serveur à héberger et maintenir pour
    n'ajouter qu'un logo, des couleurs et un hero. Les postes PDA atteignent internet, donc un lecteur
    local qui lit 418.cloud suffit.

### B : garder du PHP sans framework et ajouter un admin écrit à la main

*   **Pour** : aucune dépendance, et l'empreinte actuelle est conservée.
*   **Contre** : il faudrait écrire et maintenir l'authentification, la 2FA, CSRF,
    les formulaires et les migrations.
*   **Raison du rejet (auteur)** : Symfony est maîtrisé par l'auteur et
    fournit ces briques. Laravel a aussi été envisagé : même empreinte au repos
    sous php-fpm, mais l'auteur maîtrise Symfony.

### C : deux moteurs de rendu (Twig pour 418, JavaScript pour le lecteur PDA)

*   **Pour** : l'API ne transporte que des données, sans HTML.
*   **Contre** : chaque type de bloc devrait être écrit deux fois, dans deux
    langages, avec deux rythmes de livraison. Rien ne signalerait un écart. Et les
    lecteurs déjà installés casseraient au premier changement de forme.
*   **Raison du rejet (auteur)** : 418.cloud reste le seul moteur de
    rendu. L'API renvoie le HTML rendu, et les pages restent lisibles dans un
    navigateur.

### D : le lecteur PDA charge directement les pages du site, habillées par le serveur

*   **Pour** : un seul rendu, aucun JSON à concevoir.
*   **Contre** : l'habillage PDA (CSS, logo, hero) vivrait sur le serveur 418,
    alors que 418 est la référence et que PDA n'est qu'une surcouche.
*   **Raison du rejet (auteur)** : l'habillage PDA vit dans
    PDA.Extension (seconde phase). Cette option reste le repli le moins cher si
    le futur lecteur doit réimplémenter un comportement du site de plus que la
    recherche, le sommaire et le bouton Copier.

### E : écrire le lecteur PDA dans 418.extension, activé par un réglage de marque

*   **Pour** : le code vit dans le dépôt de référence, et la recette ne change
    qu'une valeur.
*   **Contre** : 418.extension porterait du code qu'elle n'utilise pas.
*   **Raison du rejet (auteur)** : PDA est un dépôt à part, une
    surcouche graphique. Le lecteur vit dans des fichiers nouveaux sous
    `lib/pda/`.

### F : contenu en Markdown au lieu d'un éditeur visuel

*   **Pour** : pas de HTML à filtrer, et un export lisible dans git.
*   **Contre** : moins confortable à écrire.
*   **Raison du rejet (auteur)** : en Markdown, les tableaux et les images
    s'écrivent à la main, sans voir le rendu. Le rédacteur veut un éditeur
    visuel ; le risque du HTML est compensé par le filtrage en liste blanche à
    l'enregistrement.

### G : blocs typés avec seulement l'éditeur d'EasyAdmin (Trix)

*   **Pour** : aucune dépendance JavaScript ajoutée.
*   **Contre** : Trix ne gère ni les tableaux ni plusieurs niveaux de titre. Il
    faudrait un bloc tableau avec un formulaire de lignes, et trois blocs pour
    mettre un tableau entre deux paragraphes.
*   **Raison du rejet (auteur)** : un bloc tableau en formulaire de lignes est
    du code à écrire, et l'édition devient lourde (trois blocs pour un tableau
    entre deux paragraphes). TinyMCE gère tableaux et images dans un seul bloc
    texte.

### H : une section égale un seul corps HTML, sans blocs

*   **Pour** : c'est le plus simple, et l'import depuis `wiki.php` est direct.
*   **Contre** : il n'y a plus de type pour distinguer le code (bouton Copier),
    ni de place pour de futurs types.
*   **Raison du rejet (auteur)** : le bloc `code` garantit un rendu échappé
    (`<pre><code>` sans HTML interprété), ce que TinyMCE ne garantit pas, et
    laisse la place à de futurs types de blocs sans migration de base.

### I : images par adresse externe, sans upload

*   **Pour** : rien à stocker ni à sauvegarder, pas de surface d'upload.
*   **Contre** : l'image dépend d'un service tiers qui peut la déplacer ou la
    supprimer, et il faudrait élargir la CSP du lecteur PDA à ces domaines.
*   **Raison du rejet (auteur)** : une image hébergée ailleurs peut disparaître
    sans prévenir, et chaque domaine tiers élargirait la CSP du lecteur PDA.
    L'envoi depuis l'admin garde les images sous le même contrôle et la même
    sauvegarde que le texte.

### J : historique dans une table `revision`

*   **Pour** : revenir en arrière depuis l'admin, sans git.
*   **Contre** : une table et un écran de plus.
*   **Raison du rejet (auteur)** : l'export JSON dans git, prévu avec la
    sauvegarde en seconde phase, donnera diff et historique sans table ni écran
    à maintenir.

### K : un mot de passe Traefik (basicAuth) devant `/admin` au lieu de la 2FA

*   **Pour** : quelques labels Traefik, aucune dépendance.
*   **Contre** : un second mot de passe statique, plus faible qu'un code TOTP
    quand on se connecte depuis n'importe où.
*   **Raison du rejet (auteur)** : basicAuth est un second mot de passe
    statique, sans second facteur : une fuite de mot de passe suffit à
    l'ouvrir. Le TOTP résiste à cette fuite, pour une connexion depuis
    n'importe où.

### L : reporter l'admin des patch notes, et faire le wiki d'abord

*   **Pour** : aucune note n'a encore été publiée, et les GitHub Releases
    existent déjà. Livraison plus petite.
*   **Contre** : un second chantier plus tard sur la même base.
*   **Raison du rejet (auteur)** : livrer le wiki seul obligerait plus tard à une
    seconde migration de schéma, un second écran d'admin et une seconde
    bascule. Les patch notes réutilisent les mêmes entités : les ajouter
    maintenant coûte peu.

### M : le serveur connaît les marques (`pour: 418|pda`, `?marque=`, marqueur `{marque}`)

*   **Pour** : le serveur filtre et remplace, le lecteur n'a rien à décider, et
    le masquage ne dépend pas des ancres.
*   **Contre** : 418.cloud contiendrait des données et du code propres à PDA.
*   **Raison du rejet (auteur)** : le serveur reste uniquement 418.
    Le lecteur PDA masque ses sections (liste d'ancres) et fait ses
    remplacements de texte lui-même. Le risque d'une ancre renommée est
    supprimé en rendant l'ancre non modifiable après création.

### N : reproduire d'abord le site à l'identique, puis ajouter l'admin

*   **Pour** : chaque étape garde les URL et le HTML actuels, avec un retour
    arrière par changement de `Host()`.
*   **Contre** : il faut porter un pour un des gabarits, une graine de contenu et
    une préproduction, pour un site qui n'est pas en production.
*   **Raison du rejet (auteur)** : rien n'est en production. Repartir d'un
    projet propre coûte moins que de porter l'ancien code, et la base peut
    démarrer vide.

### O : livrer d'abord l'API sur le PHP actuel, avec le lecteur PDA

*   **Pour** : la duplication de pda.cloud disparaît plus tôt.
*   **Contre** : on écrirait l'API deux fois, une en PHP actuel puis une en
    Symfony.
*   **Raison du rejet (auteur)** : on se concentre sur 418.cloud. Le lecteur PDA
    vient dans une seconde phase, sur l'API Symfony.

### P : garder le contenu en fichiers, édités dans GitHub, avec le GitOps de Portainer

*   **Pour** : ni base, ni admin, ni 2FA, ni filtre HTML ; l'historique git
    reste natif.
*   **Contre** : on édite du HTML ou du Markdown brut dans un navigateur, sans
    aperçu ni envoi d'images.
*   **Raison du rejet (auteur)** : le rédacteur veut un éditeur visuel avec
    tableaux et images, ce que l'édition de fichiers dans GitHub ne donne pas.

### Q : mettre en place la sauvegarde dès la première version

*   **Pour** : aucun contenu n'est jamais exposé à une perte du volume.
*   **Contre** : cron, clé git, Plakar et restauration à monter avant d'avoir le
    moindre contenu.
*   **Raison du rejet (auteur)** : la base démarre vide et rien n'est en
    production. La sauvegarde vient dans une seconde phase, avant que le contenu
    ait de la valeur.

### Écartées pour des raisons techniques pendant la conception

*   **Monter le volume sur `/srv/var`** : il masquerait le cache Symfony de
    chaque nouvelle image (un volume n'est rempli depuis l'image qu'à sa
    création). On monte `/srv/var/donnees`.
*   **Bind mount relatif pour SQLite** : sous Portainer, il pointe vers un dossier
    vide de l'hôte (comme l'avertit déjà `compose.yaml`). On utilise un volume
    nommé.
*   **Une ligne par bloc, avec de l'héritage Doctrine** : chaque nouveau type
    demanderait une migration, et SQLite reconstruit la table à chaque `ALTER`.
    On stocke un JSON par section.
*   **Servir `/api.json` en statique par nginx** : on perdrait l'ETag calculé sur
    le contenu (nginx le calcule à partir de la date et de la taille), le 503
    et le rôle de healthcheck.
*   **Charger TinyMCE depuis un CDN** : un script tiers s'exécuterait dans une
    page qui porte la session admin. La copie est versionnée dans le dépôt.

--------------------------------------------------------------------------------

## Risques et parades

| Risque | Impact | Parade |
|---|---|---|
| Perte du volume `donnees` (pile supprimée avec ses volumes, disque) | base et images perdues | volume nommé, avertissement dans `compose.yaml` ; **sauvegarde hors serveur à faire avant que le contenu ait de la valeur** (seconde phase) |
| Versions installées de 418.extension qui ouvrent d'anciennes URL | page d'erreur ou page vide dans Revit | accepté ; les chemins `/news/{version}` et `/` sont gardés quand c'est naturel ; corrigé dans la phase 418.extension |
| Sortie de `/api.json` modifiée par la réécriture | OpenArchi n'a plus de catalogue | même fichier servi tel quel ; tests de l'étape 1 (200, 304, `W/`, CORS, 503) |
| HTML malveillant ou mal formé dans l'admin | script exécuté dans le navigateur ou dans Revit | filtre HTML en liste blanche à l'enregistrement ; `src` limité à `/medias/` |
| Fuite du mot de passe admin | prise de contrôle du contenu | 2FA TOTP ; code TOTP limité à 5 essais ; journal des connexions avec IP |
| Fuite de `ADMIN_HASH` ou du secret TOTP | prise de contrôle du contenu | secrets uniquement dans Portainer ; changer les variables et redéployer révoque l'accès |
| Failles dans Symfony, EasyAdmin, scheb ou TinyMCE | admin compromise | `composer.lock` et TinyMCE figés ; l'auteur suit les avis de sécurité et redéploie |
| Changement de structure du HTML rendu | futurs clients de l'API cassés | la structure fait partie du contrat `format: 1` |
| Écritures simultanées dans SQLite | verrou, erreur 500 | mode WAL et `busy_timeout` ; un seul rédacteur |

--------------------------------------------------------------------------------

## Non-Functional Requirements

*   **Sécurité :** voir « Administration et sécurité » et les risques.
*   **Performance :** quelques requêtes par démarrage de Revit et un seul
    rédacteur. php-fpm garde `pm = ondemand`. SQLite suffit.
*   **Déploiement :** *Pull and redeploy* depuis la branche choisie dans
    Portainer. Rien n'est en production, donc pas de préproduction ; la
    première mise en ligne bascule `cloud.418.archi` sur la nouvelle pile.

--------------------------------------------------------------------------------

## Additional Resources

*   `concepts_brief.md` : le brief et l'analyse des sept relecteurs.
*   Rapports de relecture EGM : `zoom_out_report.md`, `comprehension_report.md`,
    `critic_report.md`, `intermediate_zoom_out_report.md`,
    `implementation_readiness_report.md`, `corrections_par_etape.md`
    (`C:\00_DEV\418\`).
*   `spec.md` : l'audit de sur-ingénierie du 2026-12-08.

## Future Improvements

Seconde phase, chacune dans son propre document :

*   **Sauvegarde :** `app:exporter` et `app:importer --page`, export nocturne sur
    une branche git `contenu`, Plakar vers le serveur perso (base + `medias/`),
    alerte en cas d'échec, restauration testée.
*   **Lecteur PDA** dans PDA.Extension (`lib/pda/`), qui lit l'API `format: 1`,
    masque des sections par ancre et remplace « 418 » par « PDA » dans le texte
    visible.
*   **418.extension :** garde `NavigationStarting` (avec un paramètre pour ne pas
    toucher OpenArchi) ; annonce d'une version seulement si
    `/api/news/{version}` répond 200, marquée vue avant d'ouvrir la fenêtre.
*   **Médiathèque, plusieurs administrateurs, `/api.json` en base.**

--------------------------------------------------------------------------------

## Detailed Implementation Plan

Cinq étapes, dans cet ordre. Les chemins sont relatifs à `C:\00_DEV\418\`.
Rien n'étant en production, chaque étape se déploie directement ; revenir en
arrière, c'est redéployer le commit précédent de la branche.

### Étape 0 : retirer pda.cloud

#### 0.1 `pda.cloud/` (Delete)

*   **Vérification préalable :** aucune référence à `pda.cloud` dans
    PDA.Extension ni dans 418.extension (`grep -ri pda.cloud`), et aucune
    requête dans les journaux Traefik des 30 derniers jours.
*   **Changements :** archiver le dépôt sur GitHub (lecture seule), puis
    supprimer la pile Portainer, l'entrée DNS et le dossier local, dans cet
    ordre.

### Étape 1 : projet Symfony neuf, `/api.json` et `/sante`

#### 1.1 Branche et commit de nettoyage (`418.cloud/`)

*   Créer la branche `symfony` depuis `main`.
*   **Commit de nettoyage** (`chore: repart de zéro pour Symfony`) : supprimer
    tout sauf :
    *   `public/assets/` (`418.css`, `theme.js`, `fond.jpg`) ;
    *   `data/catalogue.json`, `data/maison.json`, `outils/generer.py` (la
        chaîne du catalogue OpenArchi) ;
    *   `docs/`, `.claude/`, `.gitignore`.

    Supprimés : `src/`, `gabarits/`, `contenu/`, `public/index.php`, `tests/`,
    `docker/`, `Dockerfile`, `compose.yaml`, `README.md`, `.env.exemple`,
    `.dockerignore`. L'ancien code reste lisible dans l'historique de `main`
    (par exemple `git show main:gabarits/wiki.php`).

#### 1.2 Squelette Symfony (Create)

*   `composer create-project symfony/skeleton:"7.4.*"` dans un dossier
    temporaire, puis copier son contenu dans `418.cloud/` (le squelette ne
    s'installe pas dans un dossier non vide). Fichiers : `composer.json`,
    `composer.lock`, `symfony.lock`, `bin/console`, `config/`, `public/index.php`,
    `src/Kernel.php`, `.env`.
*   `composer require twig orm monolog` (étape 1) ; PHP `>=8.4`.
*   **`.env`** : réservé à Symfony, commité, sans secret
    (`APP_ENV=prod`, `APP_SECRET=changer`, `DATABASE_URL`). Retirer `.env` de
    `.gitignore` et ajouter `.env.local`, `/vendor/`, `/var/`.
*   **`config/packages/doctrine.yaml`** :
    `DATABASE_URL=sqlite:///%kernel.project_dir%/var/donnees/contenu.sqlite`.
*   **`src/Doctrine/PragmaSqlite.php`** (Create) : middleware de connexion
    Doctrine qui exécute `PRAGMA journal_mode=WAL` et `PRAGMA busy_timeout=5000`
    à l'ouverture.
*   **`config/packages/monolog.yaml`** : sortie `php://stderr`.
*   **`config/packages/framework.yaml`** : `trusted_proxies:
    '%env(TRUSTED_PROXIES)%'`, `trusted_headers` `x-forwarded-*` ; cookie de
    session `secure`, `httponly`, `samesite: lax`.

#### 1.3 `418.cloud/src/Service/Catalogue.php` (Create)

*   `brut(): string` lit `data/catalogue.json`, vérifie le JSON
    (`JSON_THROW_ON_ERROR`) et renvoie les octets. Lève une exception si le
    fichier manque ou est invalide. Utilisé par `/api.json` et `/sante`.

#### 1.4 `418.cloud/src/Controller/CatalogueController.php` et `SanteController.php` (Create)

*   `GET|HEAD /api.json` : `Catalogue::brut()` en `application/json;
    charset=utf-8`, `Cache-Control: public, max-age=900`. Exception → 503
    `{"erreur": "catalogue illisible : …"}` sans `max-age`.
*   `GET /sante` : `SELECT 1` par DBAL + `Catalogue::brut()` → 200 `ok`, sinon
    503. `Cache-Control: no-store`.
*   Les routes déclarent `methods: ['GET', 'HEAD']` : Symfony renvoie lui-même
    405 avec `Allow` pour les autres méthodes.

#### 1.5 `418.cloud/src/EventListener/EntetesHttp.php` (Create)

*   Écouteur `kernel.response`, qui ne fait que poser des en-têtes :
    *   réponses 200 à un GET/HEAD hors `/admin`, `/login`, `/2fa`, `/logout` :
        `setEtag(substr(sha256(corps), 0, 16))`, puis
        `isNotModified($request)` (gère `W/` et renvoie 304 sans corps) ;
    *   `/api/*` et `/api.json` : `Access-Control-Allow-Origin: *` et
        `Access-Control-Expose-Headers: ETag` (aussi sur les erreurs) ;
    *   pages et `/api/*` sans `Cache-Control` posé : `no-cache` ;
    *   `/admin`, `/login`, `/2fa`, `/2fa_check`, `/logout` :
        `private, no-store`.

#### 1.6 Docker (Create)

*   **`Dockerfile`** :
    1.  étape `deps` (`composer:2`) : copier `composer.json`, `composer.lock`,
        `symfony.lock` ; `composer install --no-dev --no-scripts --no-autoloader
        --ignore-platform-req=ext-intl`.
    2.  étape finale `php:8.4.<n>-fpm-alpine` (version exacte) :
        `apk add nginx icu-dev`, `docker-php-ext-install intl opcache`
        (`pdo_sqlite` est déjà dans l'image) ; copier `docker/nginx.conf`,
        `docker/fpm.conf` (en `zzz-418.conf`), `docker/php.ini` ;
        copier `vendor/` depuis `deps`, puis `composer.json`, `.env`, `bin/`,
        `config/`, `migrations/`, `public/`, `src/`, `templates/`, `data/`,
        `docker/demarrer.sh` ; copier le binaire `composer` depuis `deps` et
        lancer `composer dump-autoload --no-dev --classmap-authoritative`
        puis `bin/console assets:install public --no-interaction` ;
        créer `/srv/var/cache` et `/srv/var/donnees/medias`, `chown -R
        www-data /srv/var` ; `USER www-data` ; `bin/console cache:warmup`.
    3.  `HEALTHCHECK` sur `http://127.0.0.1:8418/sante`, `start-period=30s` ;
        `CMD ["/srv/docker/demarrer.sh"]`.
*   **`docker/demarrer.sh`** (`set -e`) : `bin/console
    doctrine:migrations:migrate -n --allow-no-migration`, puis
    `php-fpm -D && exec nginx -e /dev/stderr -g 'daemon off;'`.
*   **`docker/nginx.conf`** : reprise de l'ancien (récupéré par
    `git show main:docker/nginx.conf`), avec `location /assets/`,
    `location /bundles/`, `location /medias/ { alias /srv/var/donnees/medias/;
    add_header X-Content-Type-Options nosniff; expires 1h; }`,
    `client_max_body_size 6m` ; tout le reste vers `public/index.php`.
*   **`docker/fpm.conf`** : `listen = 127.0.0.1:9000`, `pm = ondemand`,
    `clear_env = no` (Symfony lit les variables Portainer).
*   **`docker/php.ini`** : `upload_max_filesize=5M`, `post_max_size=6M`.
*   **`.dockerignore`** : `.git`, `vendor`, `var`, `tests`, `docs`, `.env.local`.

#### 1.7 `418.cloud/compose.yaml` (Create)

*   Reprise de l'ancien (`git show main:compose.yaml` : réseau externe,
    labels Traefik, compression), avec :
    *   `volumes: [donnees:/srv/var/donnees]` et le volume `donnees` déclaré ;
        commentaire : « supprimer la pile avec ses volumes efface le contenu » ;
    *   `environment:` `DOMAINE`, `APP_SECRET`, `TRUSTED_PROXIES`
        (`private_ranges` par défaut), `ADMIN_NOM`, `ADMIN_HASH`,
        `ADMIN_TOTP` ; les `ADMIN_*` deviennent obligatoires (`:?`) à
        l'étape 4 seulement ;
    *   healthcheck Traefik sur `/sante`.
*   **`.env.pile.exemple`** (Create) : les variables de la pile pour un
    déploiement manuel (`docker compose --env-file .env.pile up -d --build`).
    Portainer, lui, les prend dans « Environment variables ».

#### 1.8 `418.cloud/tests/routes.php` (Create)

*   Script PHP sans framework, comme l'ancien : il crée une base temporaire
    (`DATABASE_URL` passé dans l'environnement), lance
    `bin/console doctrine:migrations:migrate -n`, puis démarre
    `php -S 127.0.0.1:<port> -t public public/index.php` avec `APP_ENV=test`.
*   Tests de l'étape 1 : `/api.json` 200 + JSON ; même ETag → 304 ; `W/` → 304 ;
    CORS et `Expose-Headers` ; `POST /api.json` → 405 ; catalogue cassé → 503 ;
    `/sante` → 200 ; chemin inconnu → 404.

#### 1.9 `418.cloud/.claude/launch.json` (Modify)

*   `php -S localhost:8418 -t public public/index.php` : `public/index.php`
    reste le routeur, sinon `/api.json` répond 404 en local.

### Étape 2 : modèle et API de contenu

#### 2.1 `418.cloud/src/Entity/Page.php`, `src/Entity/Section.php`, `src/Repository/PageRepository.php` (Create)

*   `Page` : `id` int auto ; `type` enum PHP `TypePage` (`wiki`, `news`) ; `cle`
    string(64) unique ; `titre` string(255) ; `publiee` bool (défaut faux) ;
    `majLe` datetime_immutable, mis à jour en `PreUpdate`/`PrePersist` ;
    `sections` OneToMany, `cascade: ['persist', 'remove']`,
    `orphanRemoval: true`, `OrderBy(['ordre' => 'ASC'])`.
*   `Section` : `id` ; `page` ManyToOne non nul ; `ordre` int ; `ancre`
    string(64) ; `titre` string(255) ; `webSeulement` bool ; `blocs` json.
    Contrainte unique `(page_id, ancre)`. `setAncre()` lève une exception si
    l'entité a déjà un `id` et que la valeur change.
*   `PageRepository::versionsPubliees(): string[]` : `cle` des notes publiées,
    triées par `version_compare` sur la chaîne sans le `v`, décroissant.
    `PageRepository::publiee(string $cle): ?Page`.

#### 2.2 `418.cloud/migrations/Version*.php` (Create)

*   Générée par `make:migration` (ou écrite à la main) : tables `page` et
    `section`.

#### 2.3 `418.cloud/src/Service/Rendu.php` et `templates/partials/`, `templates/blocs/` (Create)

*   `section(Section $s, ?string $hoteAbsolu): string` rend
    `partials/section.html.twig` (`<section id="{{ ancre }}"><h2>…</h2>…</section>`)
    et chaque bloc par `blocs/texte.html.twig` (`{{ html|raw }}`) ou
    `blocs/code.html.twig` (`<pre><code>{{ code }}</code></pre>`, échappé).
    Type inconnu : chaîne vide + journal.
*   Avec `$hoteAbsolu` (`https://` + hôte de la requête), le HTML rendu
    remplace `src="/` et `href="/` par `src="<hôte>/` et `href="<hôte>/`.
*   `sections(Page $p, bool $pourApi): Section[]` : exclut `webSeulement` si
    `$pourApi`.

#### 2.4 `418.cloud/src/Controller/ApiController.php` (Create)

*   `GET|HEAD /api/wiki`, `/api/news`, `/api/news/{version}` (même regex de
    version). Tous exigent `format=1`, sinon 400.
*   `/api/wiki` et `/api/news/{version}` : `PageRepository::publiee()`, 404 si
    absente ; réponse `{format, cle, titre, majLe, sections: [{ancre, titre,
    html}]}` rendue avec `Rendu` (hôte absolu, `pourApi`).
*   `/api/news` : `{format: 1, versions: versionsPubliees()}`.
*   Erreurs `/api/*` en JSON `{ "erreur": "…" }` : écouteur
    `src/EventListener/ErreursApi.php` sur `kernel.exception`, limité aux
    chemins `/api/` et `/api.json`.

#### 2.5 `418.cloud/tests/routes.php` (Modify) et `tests/donnees.sql` (Create)

*   `donnees.sql` : une page wiki publiée (deux sections, dont une
    `webSeulement`, un bloc texte avec `<img src="/medias/x.png">` et un lien
    `/wiki#export`, un bloc code), deux notes publiées (`v2.9.0`, `v2.10.0`) et
    une non publiée. Le script l'insère par PDO après les migrations.
*   Tests : base vide → `/api/wiki` 404 et `/api/news` `versions: []` (avant
    insertion) ; puis `format` absent → 400 ; `/api/wiki` sans la section
    `webSeulement` ; `src` et `href` absolus ; `#ancre` relatif ;
    `/api/news` trié `v2.10.0` avant `v2.9.0`, sans la note non publiée ;
    `/api/news/v9.9.9` → 404 ; ETag et 304 ; CORS.

### Étape 3 : le site HTML

#### 3.1 `418.cloud/src/Controller/SiteController.php` (Create)

*   `GET|HEAD /` → `accueil.html.twig`.
*   `GET|HEAD /wiki` et `/wiki/` (deux chemins, une route) → page `wiki`
    publiée, sinon `wiki_vide.html.twig` (« Wiki en préparation »), en 200.
*   `GET|HEAD /news`, `/news/` → note la plus récente ; aucune →
    `news_vide.html.twig`.
*   `GET|HEAD /news/{version}` → la note ; inconnue ou non publiée → page
    « Pas encore de note pour cette version », en 200.
*   Les pages utilisent `Rendu` sans hôte absolu et avec `pourApi=false`.

#### 3.2 `418.cloud/templates/` (Create)

*   `base.html.twig` : `<link rel="stylesheet" href="/assets/418.css">`,
    `theme.js`, barre de navigation (Documentation, Nouveautés, Boîte à idées).
*   `accueil.html.twig` : le hero 418, repris de `git show main:gabarits/accueil.php`.
*   `_menu.html.twig` : sommaire à gauche, partagé par le wiki et les news.
*   `wiki.html.twig` : sections rendues, plus le script de recherche, de
    surlignage du sommaire et du bouton « Copier », recopié de
    `git show main:gabarits/wiki.php` (lignes 147-168).
*   `news.html.twig` : versions à gauche (`versionsPubliees()`), note à droite
    (`<h1>{{ page.titre }}</h1>` puis les sections) ; lien « Toutes les
    releases sur GitHub » en pied.
*   `wiki_vide.html.twig`, `news_vide.html.twig`, `erreur.html.twig`
    (surcharge de `templates/bundles/TwigBundle/Exception/error.html.twig`).

#### 3.3 `418.cloud/tests/routes.php` (Modify)

*   `/` 200 HTML avec `class="hero"` ; `/wiki` et `/wiki/` 200 avec le sommaire
    et la section `webSeulement` ; `/news` montre `v2.10.0` ; `/news/v9.9.9`
    200 « Pas encore de note » ; `/assets/418.css` 200 ; inconnu → 404 HTML.

### Étape 4 : l'administration

#### 4.1 Dépendances et configuration (Create / Modify)

*   `composer require easycorp/easyadmin-bundle symfony/security-bundle
    symfony/rate-limiter symfony/html-sanitizer scheb/2fa-bundle scheb/2fa-totp`.
*   **`config/packages/security.yaml`** : fournisseur `App\Security\AdminFournisseur` ;
    pare-feu `main` avec `form_login` (`/login`), `login_throttling`
    (5 / 15 min), `two_factor` (`auth_form_path: 2fa_login`,
    `check_path: 2fa_login_check`), `logout` (`/logout`, CSRF).
    Règles d'accès, dans cet ordre : `^/logout` public ; `^/2fa` →
    `IS_AUTHENTICATED_2FA_IN_PROGRESS` ; `^/admin` → `ROLE_ADMIN`.
*   **`config/routes/scheb_2fa.yaml`** : routes `2fa_login` (`/2fa`) et
    `2fa_login_check` (`/2fa_check`).
*   **`config/packages/scheb_2fa.yaml`** : TOTP 6 chiffres, 30 s, émetteur
    `418.cloud`.
*   **`config/packages/rate_limiter.yaml`** : limiteur `totp`, `fixed_window`,
    5 essais par 15 minutes.
*   **`config/packages/html_sanitizer.yaml`** : sanitizer `contenu` avec
    `allow_elements` (la liste du Technical Plan, attributs par élément),
    `allowed_link_schemes: [https, mailto]`, `allow_relative_links: true`,
    `allow_relative_medias: true`, `allowed_media_hosts: []`, et
    `with_attribute_sanitizers: [App\Securite\SrcMedias]`.
*   **`compose.yaml`** : les `ADMIN_*` deviennent obligatoires (`:?`).

#### 4.2 Sécurité (Create)

*   `src/Security/Admin.php` : `UserInterface`,
    `PasswordAuthenticatedUserInterface`, `TotpTwoFactorInterface` (secret =
    `ADMIN_TOTP`).
*   `src/Security/AdminFournisseur.php` : construit `Admin` depuis
    `ADMIN_NOM`, `ADMIN_HASH`, `ADMIN_TOTP` ; refuse tout autre nom.
*   `src/EventListener/LimiteTotp.php` : abonné à
    `TwoFactorAuthenticationEvents::FAILURE` ; consomme le limiteur `totp`
    avec l'IP ; épuisé → invalide la session et redirige vers `/login` avec le
    message « trop d'essais, réessayez dans 15 minutes ».
*   `src/EventListener/JournalConnexions.php` : `LoginSuccessEvent` et
    `LoginFailureEvent` → une ligne Monolog avec l'IP.
*   `src/Securite/SrcMedias.php` : `AttributeSanitizerInterface` qui retire
    `img[src]` s'il ne commence pas par `/medias/`.
*   `src/Controller/ConnexionController.php`, `templates/securite/connexion.html.twig`,
    `templates/securite/totp.html.twig` (avec `418.css`).
*   **Création des secrets** (documentée dans le README) :
    `bin/console security:hash-password` pour `ADMIN_HASH` ; un secret base32
    de 32 caractères pour `ADMIN_TOTP` (`php -r` avec `random_bytes`), saisi
    dans l'application d'authentification par son URI `otpauth://`.

#### 4.3 EasyAdmin (Create)

*   `src/Controller/Admin/TableauController.php` : menu « Wiki » (lien direct
    vers l'édition de la page `wiki`, créée vide au premier clic si elle
    n'existe pas) et « Patch notes » (liste des pages `news`).
*   `src/Controller/Admin/PageCrudController.php` : `createIndexQueryBuilder`
    filtré sur `type = news` ; à la création, `type` forcé à `news` ; `cle`
    validée par la regex de version ; `publiee` en interrupteur ; `sections`
    en `CollectionField` avec `SectionType`.
*   `src/Form/SectionType.php` : `titre` ; `ancre` (préremplie par
    `AsciiSlugger` à partir du titre si vide, en lecture seule après le
    premier enregistrement) ; `ordre` (entier saisi) ; `webSeulement` ;
    `blocs` (collection de `BlocType`).
*   `src/Form/BlocType.php` : `type` (texte ou code) ; deux champs toujours
    rendus, `html` (textarea `data-tinymce`) et `code` (textarea monospace) ;
    `admin.js` n'affiche que celui qui correspond au type.
*   `src/Form/BlocsTransformer.php` : à la soumission, ne garde que le champ du
    type choisi, et passe `html` dans le sanitizer `contenu`.

#### 4.4 TinyMCE et envoi d'images (Create)

*   `public/assets/vendor/tinymce/` : TinyMCE 7.<n>.<p> (GPL), copie figée.
*   `templates/bundles/EasyAdminBundle/layout.html.twig` : surcharge qui ajoute
    `<meta name="csrf-medias" content="{{ csrf_token('medias') }}">`.
*   `public/assets/admin.js` (chargé par `TableauController::configureAssets()`) :
    initialise TinyMCE sur `[data-tinymce]` au chargement et sur l'événement
    `ea.collection.item-added` ; `license_key: 'gpl'`, `plugins: lists link
    table image code`, `block_formats: Paragraphe=p; Titre 3=h3; Titre 4=h4`,
    `relative_urls: false`, `convert_urls: false` ; `images_upload_handler`
    qui envoie le fichier en `fetch` POST vers `/admin/medias` avec l'en-tête
    `X-CSRF-Token` lu dans la balise `meta`.
*   `src/Controller/Admin/MediasController.php` : `POST /admin/medias`,
    `ROLE_ADMIN`, jeton `medias` vérifié ; plus de 5 Mo → 413 ; type `finfo`
    hors `image/png|jpeg|webp` → 415 ; enregistre
    `var/donnees/medias/<sha256>.<png|jpg|webp>` (sans écraser) ; répond
    `{"location": "/medias/…"}`.

#### 4.5 Tests (Modify / Create)

*   `tests/routes.php` (variables `ADMIN_*` de test fixées dans le script) :
    `/admin` → 302 vers `/login` ; `/admin` et `/login` sans CORS et en
    `private, no-store` ; `POST /admin/medias` sans session → 302 vers
    `/login`.
*   `tests/Sanitizer.php` : démarre le noyau en env `test` (alias public du
    sanitizer `contenu` dans `config/services_test.yaml`) et vérifie que
    `<script>`, `onerror`, `style`, `javascript:`, `<iframe>` et un `img`
    externe sont retirés, et que `table`, `h3`, `/wiki#export` et
    `img src="/medias/x.png"` restent.

#### 4.6 `418.cloud/README.md` (Create)

*   Développement local, variables de la pile, création de `ADMIN_HASH` et
    `ADMIN_TOTP`, volume `donnees` (et l'avertissement « remove volumes »),
    routes, mise à jour du catalogue (`outils/generer.py`, inchangé).

### Verification Plan

*   **Build :** `docker build .` puis `docker compose --env-file .env.pile up`.
*   **Tests :** `php tests/routes.php` à chaque étape ; `php tests/Sanitizer.php`
    à l'étape 4 ; `bin/console lint:twig templates/`, `lint:container`,
    `doctrine:schema:validate`.
*   **Redéploiement (CUJ 4) :** publier une page avec une image, changer un
    gabarit, *Pull and redeploy* : la page et l'image sont toujours là, et le
    changement de gabarit est visible.
*   **OpenArchi (CUJ 1) :** dans Revit, `/connect` liste les fournisseurs comme
    avant.
*   **Sécurité :** coller `<img src=x onerror=alert(1)>` et
    `<a href="javascript:alert(1)">` dans TinyMCE, enregistrer : ni `onerror` ni
    `javascript:` dans la base. Cinq codes TOTP faux → déconnexion.

--------------------------------------------------------------------------------

*Drafted with EGM*
