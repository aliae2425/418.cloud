# 418.cloud

Le service de **418.extension** : un site et une API, en PHP derrière nginx,
dans un conteneur.

- **le site** (`/`, `/docs`, `/news/...`) — l'accueil, la documentation de
  l'extension, et les pages de nouveautés que sa modale affiche ;
- **l'API** (`/api/...`) — le catalogue des fournisseurs et des modèles que
  l'extension sait employer, et la liste des nouveautés.

Au repos : un nginx et un maître php-fpm, quelques dizaines de Mo à eux deux.
Les processus PHP ne naissent qu'avec les requêtes.

## Pourquoi pas models.dev directement

models.dev décrit ce qui **existe** chez les fournisseurs d'API. Deux choses
lui manquent, et ce sont exactement celles qui nous intéressent :

- **l'abonnement ChatGPT.** Son backend Codex n'expose aucun catalogue — ni
  route, ni config, ni cache — et models.dev ne le décrit pas non plus : il
  décrit l'API facturée au jeton. Sans cette liste tenue à la main, `/model`
  sur l'abonnement n'a rien à proposer.
- **ce qu'on gère.** Un fournisseur présent chez eux et absent ici ne doit
  pas apparaître dans `/connect` : on n'a rien écrit pour le brancher.

D'où un catalogue à nous, qui **hérite** de models.dev pour ce qu'il sait et
le **complète** pour le reste. Le résultat est sous notre contrôle : on y met
ce qu'on gère, on en retire ce qu'on ne gère pas.

---

## Ce qu'il y a

```
public/           la racine web : nginx sert /assets/ lui-même, tout le reste
├── index.php       passe par ce point d'entrée unique (le routeur)
└── assets/         418.css (la DA de l'extension) · theme.js
src/
├── http.php        CORS, ETag/304, cache, erreurs — communs à l'API et au site
├── api.php         /api/catalogue · /api/news · /api/sante
└── pages.php       / · /docs · /news/<version>
gabarits/         page.php (mise en page commune) · accueil.php · docs.php
contenu/news/     une page par version (vX.Y.Z.html) + modele.html, la page type
data/
├── catalogue.json  servi par /api/catalogue. **Généré — ne pas l'éditer**
└── maison.json     ce que models.dev ignore. Tenu à la main, et assumé
outils/
├── generer.py      fabrique catalogue.json — miroir filtré de models.dev + maison.json
└── docs.php        rend le README de l'extension en HTML (contenu/docs.html)
docker/           nginx.conf · fpm.conf
tests/routes.php  les routes, de bout en bout
```

Aucune dépendance à l'exécution. Composer ne sert qu'à **générer la doc**, au
build de l'image : l'image finale n'embarque que le HTML produit.

## Travailler en local

```bash
composer install && php outils/docs.php          # la doc (facultatif)
php -S localhost:8418 -t public public/index.php # http://localhost:8418
php tests/routes.php                             # les routes, de bout en bout
```

Le serveur intégré de PHP remplace nginx en local ; le routeur est le même.

## Mettre à jour le catalogue

```bash
python outils/generer.py --verifier   # dit ce qui changerait, n'écrit rien
python outils/generer.py              # écrit data/catalogue.json
git diff data/catalogue.json          # relire AVANT de pousser
```

Ajouter un fournisseur : une entrée dans `SERVIS` (`outils/generer.py`) s'il
est chez models.dev, dans `data/maison.json` sinon. En retirer un : l'enlever.
Il disparaît de `/connect` au prochain chargement.

**Rien ne signale qu'un modèle a disparu chez le fournisseur.** Un nom refusé
revient en clair dans l'erreur de l'API, et c'est le seul signal qu'on aura.
Relancer `generer.py` de temps en temps est la seule hygiène.

## Déployer

Derrière **Traefik**, qui termine le TLS et route sur le nom, déployé par
**Portainer** depuis ce dépôt :

1. *Stacks → Add stack → Repository* : l'URL du dépôt, la branche,
   *Compose path* `compose.yaml`.
2. *Environment variables* : `DOMAINE` (obligatoire, ex. `cloud.418.archi`),
   `RESEAU`, `CERTRESOLVER`, `ENTREE` si leurs défauts ne conviennent pas.
3. *Deploy*. Puis `curl -s https://<domaine>/api/sante`.

Mettre à jour = pousser, puis *Pull and redeploy* : `pull_policy: build`
reconstruit l'image à chaque fois.

Sans Portainer, la même chose à la main : `cp .env.exemple .env`, remplir,
`docker compose up -d --build`.

**Aucun port n'est publié sur l'hôte.** Traefik joint le conteneur par le
réseau partagé ; publier un port ouvrirait une seconde porte, en clair, qui
contournerait le TLS et les middlewares.

Le réseau est déclaré `external` : s'il manque, `up` échoue tout de suite
plutôt que de monter un conteneur que rien ne joindra. `docker network ls`
dira son nom — `traefik` chez beaucoup, `proxy` chez d'autres.

Un seul middleware Traefik, et il se mesure : **7 184 octets → 1 054 en gzip,
85 % en moins** sur le catalogue. Chaque Revit qui démarre le tire.

| variable | défaut | où |
|---|---|---|
| `DOMAINE` | — | Portainer (ou `.env`), le nom routé par Traefik |
| `RESEAU` | `traefik` | Portainer (ou `.env`), le réseau que Traefik écoute |
| `CERTRESOLVER` | `letsencrypt` | Portainer (ou `.env`), le résolveur déclaré chez Traefik |
| `ENTREE` | `websecure` | Portainer (ou `.env`), le point d'entrée HTTPS de Traefik |
| `CATALOGUE` | `/srv/data/catalogue.json` | image — chemin du catalogue servi |
| `ORIGINE` | `*` | compose — `Access-Control-Allow-Origin` |
| `DUREE` | `900` | compose — `max-age`, en secondes |

`data/`, `contenu/` et la doc sont **cuits dans l'image**, aucun volume : Portainer
clone le dépôt dans son propre conteneur, un montage relatif pointerait vers
un chemin que l'hôte n'a pas. Docker y créerait un dossier vide, et le
service répondrait 503.

## Les routes

```
GET /api/catalogue    le catalogue      200 · 304 si l'ETag n'a pas bougé · 503 s'il est cassé
GET /api/news         [{version, url}] des versions qui ont leur page, la plus récente d'abord
GET /api/sante        pour les healthchecks (Docker et Traefik)

GET /                 l'accueil
GET /docs             la documentation de 418.extension
GET /news/<version>   contenu/news/<version>.html, ou la page type s'il n'y en a pas
GET /assets/...       public/assets/, servi par nginx

GET /api.json         alias de /api/catalogue — des postes déployés l'ont en dur
GET /sante            alias de /api/sante
```

Les alias sont **servis**, pas redirigés : un client qui ne suit pas les
redirections, ou qui y perdrait son ETag, continue de marcher. Les retirer le
jour où plus aucune version de l'extension ne les appelle.

`503` sur un catalogue illisible est délibéré : un service qui répond `200`
avec une liste vide est pire qu'un service qui dit franchement qu'il n'a
rien. Le `healthcheck` relit le fichier, donc un JSON cassé fait tomber le
conteneur au lieu de servir du vide en silence.

L'`ETag` est **exposé** par CORS (`Access-Control-Expose-Headers`). Sans ça
le navigateur le cache au script, et le `304` ne sert plus à rien.

## La documentation

`/docs` affiche le README de 418.extension, **branche `main`** : la doc de ce
qui est livré. Il est récupéré et rendu au build de l'image, donc un *Pull
and redeploy* suffit à la rafraîchir. Les liens relatifs du README (LICENSE,
icônes…) sont réécrits vers GitHub. Un README qui contient des marqueurs de
conflit git fait échouer le build plutôt que de publier une doc cassée.

Une autre branche : argument de build `DOCS_REF` (`docker compose build
--build-arg DOCS_REF=Developpement`).

## Le format

```jsonc
{
  "version": 1,
  "genere": "2026-10-09T13:06:26Z",
  "source": "https://models.dev/api.json",
  "fournisseurs": {
    "openai": {
      "nom": "OpenAI",
      "connexion": "cle",            // 'cle' | 'abonnement'
      "env": ["OPENAI_API_KEY"],
      "doc": "https://platform.openai.com/docs",
      "modeles": {
        "gpt-5.6": {
          "nom": "GPT-5.6",
          "outils": true,            // sans ça, inutile dans ce volet
          "pieces": true,            // images ou PDF en entrée
          "raisonnement": true,
          "limite": { "contexte": 1050000, "sortie": 128000 },
          "cout": { "entree": 4, "sortie": 20, "cache": 0.4 },
          "sorti": "2026-02-11",
          "defaut": true             // facultatif : le choisi par défaut
        }
      }
    }
  }
}
```

Les coûts sont en **dollars par million de jetons**, comme chez models.dev.
Sur l'abonnement ils valent zéro : le forfait est payé, afficher un prix au
jeton serait faux.

`version` existe pour que le client refuse un format qu'il ne sait pas lire
plutôt que d'en tirer n'importe quoi.

## Ce que ce service ne fait PAS

Il **sert**, il n'administre pas. Pas d'écriture, pas de compte, pas de base.
Le catalogue et les nouveautés se changent par un commit et un *Pull and
redeploy*.

Le jour où il faudra éditer sans passer par git — des réglages par agence,
une interface — ce sera un autre sujet, avec du stockage et de
l'authentification. Pas avant que quelqu'un en ait besoin.

## Les nouveautés

La modale « Nouveautés » de 418.extension ouvre `/news/v<version>`. Pour
publier celles d'une version :

```bash
cp contenu/news/modele.html contenu/news/v2.14.0.html   # remplir, puis commit + Pull and redeploy
```

La page apparaît d'elle-même dans `/api/news` et sur l'accueil. Tant qu'une
version n'a pas sa page, c'est la page type qui s'affiche. Le nom est filtré
(`[A-Za-z0-9_.-]`, sans `/`) : rien ne sort de `contenu/news/`.
