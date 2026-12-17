# Audit marketing — 418 et 418.cloud (2026-12-17)

Base : `.agents/product-marketing.md` (v1), extension 2.15.0, ancien site (`f7f5c60`), site Symfony et maquette (`d4fa46a`).

## 1. Ce que le produit doit mettre en avant (par ordre)

1. **L'aperçu avant validation.** « Rien n'est modifié dans le modèle tant que vous n'avez pas validé. » C'est l'argument central de l'ancien site et du README, et la réponse à la première peur (« ça va casser mon modèle »). **Il a disparu de la maquette.**
2. **La cascade sur les jeux de feuilles.** Dupliquer / renommer un jeu entraîne feuilles et vues placées. C'est le geste le plus spécifique à la production française (APS → DCE) et aucun outil natif ne le fait.
3. **L'export reproductible.** PDF/DWG en lot, fusion, nommage par jetons (`{projet_numero}`, `{param:NOM}`) : « un export donne deux fois le même résultat ».
4. **Gratuit, open source, en français.** MIT, GitHub, installation en une ligne. Jamais dit sur aucun des trois sites.
5. **Le reste en boîte à outils** : Align, ImageCrop, SVG, Matériaux (bêta).
6. **OpenArchi en vitrine, avec la pastille « Bêta »** partout où il apparaît. Son vrai argument est la sécurité : écriture annulable par Ctrl+Z, accord explicite pour les 4 outils irréversibles.

## 2. La maquette (accueil)

| Zone | Constat | À faire |
|------|---------|---------|
| Hero H1 | Lorem | Reprendre la vraie accroche : « Ce qu'un architecte refait dix fois par semaine, en un clic. » (partie grise : « en un clic. ») |
| Chapeau | Lorem | Nommer les gestes + la promesse : « Exporter, dupliquer, renommer, aligner. Chaque outil montre un aperçu ; rien ne change tant que vous n'avez pas validé. » |
| Note sous les CTA | « Revit 2026 · pyRevit 5 » | « Revit 2026+ · Windows · Gratuit, licence MIT » (vérifier pyRevit : le code cite 7.0) |
| Illustration | SVG plan → maison | Garde-la, mais elle dit « modéliser » alors que 418 « ne dessine rien ». Faire porter le plan / la maison sur des **feuilles** et un **PDF** qui en sortent (déjà en partie là) |
| 4 cases | Exporter, Organiser, Graphisme, OpenArchi | Exporter · Dupliquer & renommer · Mettre en page (Align, ImageCrop, SVG) · OpenArchi avec pastille « Bêta ». L'aperçu avant validation passe dans le chapeau du hero et dans une section dédiée |
| Preuve visuelle | Aucune capture | **Le manque n°1.** Un GIF de l'aperçu d'un renommage en cascade vaut plus que toute la page. Prévoir 1 section « Voir un aperçu » avec capture réelle |
| Nouveautés | Lorem, 2.16 | Brancher sur les patch notes (version réelle : 2.15.0) |
| Installer | URL factice `github.com/lorem/ipsum.git` | Vraie commande : `pyrevit extend ui 418 https://github.com/aliae2425/418.extension.git` + Reload + mise à jour `pyrevit extensions update 418` |
| Manquant | — | Petite FAQ : « Ce que ce n'est pas », compatibilité, « est-ce que ça modifie mon modèle ? », « c'est gratuit ? » (contenu existant dans l'ancien wiki) |
| En-tête | Fonctionnalités, Nouveautés, Communauté, GitHub en `#` ; recherche inerte | Fonctionnalités → ancre des 4 cases ; Communauté → « Boîte à idées » (GitHub issues, comme avant) ; recherche : brancher le filtre de l'ancien wiki ou retirer |
| Pied | 16 liens en `#`, Licence/Confidentialité/Statut | Ne garder que ce qui existe : Doc, Nouveautés, GitHub, Boîte à idées, Licence (MIT) |

## 3. Le site de documentation

- **Architecture** : la maquette propose 6 rubriques (Démarrer, Guides, Outils, Référence, Dépannage, Contribuer) ; le contenu réel est l'ancien wiki d'une seule page. Répartition proposée :
  - **Démarrer** : Installation, Premier export, Mettre à jour, Ce que ce n'est pas.
  - **Outils** : une page par panneau (Export, Dupliquer, Renommer, ImageCrop & SVG, Matériaux, Align) + OpenArchi et Audit, avec la pastille « Bêta » et l'encadré « Attention ».
  - **Référence** : jetons de nommage, paramètres Oui/Non (Export, Carnet, DWG), réglages et profils.
  - **Dépannage** : « Problème ? » + où trouver `418.log`.
  - Fusionner **Guides** dans Outils tant qu'il n'y a pas de tutoriels ; **Contribuer** → un lien GitHub suffit.
- **La page type est bonne** (fil d'Ariane, pastille de version, encadrés, TOC). À corriger : le TOC actif est en dur (le wiki actuel a déjà un scrollspy à réutiliser), la nav de gauche oublie Dépannage.
- **Depuis Revit** : la doc est ouverte par le bouton À propos (`?version=`). Chaque page d'outil devrait commencer par « Où le trouver : onglet 418 › panneau › bouton » et une capture de la fenêtre.
- **Captures** : aucune dans l'ancien wiki. Une capture par outil (la fenêtre + l'aperçu) est le plus gros gain de la doc.

## 4. Technique / SEO (site en production)
- `base.html.twig` : aucune meta description, aucun og:* ni canonical, pas de favicon. Ajouter description + og:image (le SVG du hero en PNG) au moins sur l'accueil et chaque page de doc.
- Titres de page : « 418 » seul ne se trouve pas. Proposer « 418 · Export PDF et renommage en lot pour Revit ».
- Aucune mesure : sans analytics, impossible de savoir si on installe. Option légère : compteur sur `/news/v{version}` (l'extension l'appelle une fois par version) = estimation des installations actives, sans télémétrie dans l'extension.

## 5. Décisions (2026-12-17)
1. **Signature** : Aliae (même personne que Noam Carmi). Remplacer « by Noam Carmi » par « by Aliae ».
2. **Domaine** : en suspens (renouvellement). Liens relatifs dans le site ; l'URL `cloud.418.archi` de l'extension reste à aligner plus tard.
3. **Cible** : outil général pour toute agence sous Revit.
4. **Preuve** : ne pas citer PDA. La preuve passe par le produit (captures, aperçu, code ouvert, journal des versions).
5. **OpenArchi** : en vitrine, toujours marqué « Bêta ».

## 6. Priorités
1. Remplacer le lorem du hero, des 4 cases et du bandeau Installer par les vrais textes ci-dessus (copywriting).
2. Faire 3 captures / 1 GIF : aperçu de renommage en cascade, fenêtre Export, ruban.
3. Répartir l'ancien wiki dans l'architecture de la doc.
4. Meta et og sur le site en production.
5. Remplacer « by Noam Carmi » par « by Aliae » sur le site.
