# Product Marketing Context — 418

**Document version:** v2
**Last updated:** 2026-12-17

> Rédigé à partir de 418.extension (README, CLAUDE.md, CONTEXT.md, scripts), de l'ancien site (commit `f7f5c60`) et de la maquette Symfony. Les lignes marquées **À CONFIRMER** sont des hypothèses ; rien n'a été inventé pour les preuves ou les coûts.

## Product Overview
**One-liner:** Ce qu'un architecte refait dix fois par semaine dans Revit, en un clic, avec un aperçu avant d'appliquer.
**What it does:** Extension pyRevit pour Revit 2026+ qui regroupe les gestes répétitifs de la production de documents : export PDF/DWG en lot, duplication et renommage en cascade de jeux de feuilles, feuilles et vues, recadrage d'images, import SVG, matériaux, alignement. Chaque outil montre un aperçu ; rien n'est modifié dans le modèle tant que l'utilisateur n'a pas validé.
**Product category:** Extension / add-in Revit (pyRevit) de productivité documentaire. Recherches probables : « export PDF lot Revit », « renommer feuilles Revit », « extension pyRevit ».
**Product type:** Outil gratuit open source (extension de bureau) + site de documentation 418.cloud.
**Business model:** Gratuit, licence MIT. Outil général, pour toute agence sous Revit ; PDA l'utilise, mais ce n'est pas un outil interne.
**Signature:** Aliae (pseudonyme de Noam Carmi ; on signe « Aliae » pour l'instant).
**Domaine:** à décider (renouvellement en cours) ; ne pas figer d'URL absolue dans les textes.

## Target Audience
**Target companies:** Agences d'architecture françaises qui produisent leurs dossiers dans Revit (PC, APS, DCE, carnets de plans).
**Decision-makers:** L'architecte ou le BIM manager qui installe lui-même (pas d'achat, pas de DSI : `pyrevit extend ui 418 …`).
**Primary use case:** Sortir un jeu de documents propre (nommé, exporté, reproductible) sans refaire les mêmes manipulations feuille par feuille.
**Jobs to be done:**
- Exporter un carnet ou un dossier en PDF/DWG d'un coup, avec des noms de fichiers corrects.
- Préparer la phase suivante : dupliquer un jeu de feuilles et tout renommer en cascade.
- Mettre en page vite : aligner, recadrer une image, importer un SVG, nettoyer les matériaux.
**Use cases:**
- Rendu de phase (APS → PRO → DCE) : dupliquer le jeu, renommer, exporter.
- Export récurrent du carnet avec gabarits de nommage d'agence (`{projet_numero}`, `{param:NOM}`).

## Personas
| Persona | Cares about | Challenge | Value we promise |
|---------|-------------|-----------|------------------|
| Architecte / chef de projet (utilisateur) | Rendre à l'heure, sans erreur de nom | Revit « rend tout possible et rien rapide » | Le geste de la semaine derrière un bouton, relu avant d'appliquer |
| BIM manager (prescripteur) | Conventions d'agence respectées, modèle sain | Chacun nomme et exporte à sa façon | Gabarits de nommage et profils partagés, export reproductible |
| Curieux IA | Piloter Revit en langage naturel | Peur qu'une IA casse le modèle | OpenArchi (en vitrine, marqué bêta) : écriture annulable, accord explicite pour l'irréversible |

## Problems & Pain Points
**Core problem:** Les tâches de production (exporter, nommer, dupliquer, renommer) se font feuille par feuille dans Revit.
**Why alternatives fall short:**
- Revit natif : export et renommage unitaires, pas de cascade jeu → feuilles → vues.
- Scripts Dynamo maison : fragiles, à maintenir, pas d'aperçu.
- Add-ins commerciaux : payants, en anglais, pas pensés pour les conventions françaises. **À CONFIRMER :** lesquels sont réellement utilisés (DiRoots, BIM One, pyRevit natif…) ?
**What it costs them:** Des heures par rendu, et des erreurs de nom qui partent chez le client.
**Emotional tension:** La peur de « tout casser » en appliquant un traitement en lot sur le modèle.

## Competitive Landscape
**Direct:** Add-ins Revit d'export et de renommage — **À CONFIRMER** (noms et limites à relever, voir skill competitor-profiling).
**Secondary:** Dynamo / scripts pyRevit maison — pas d'aperçu, pas de doc, dépend d'une personne.
**Indirect:** Le faire à la main — sûr, mais lent.

## Differentiation
**Key differentiators:**
- Aperçu systématique avant toute modification ; transaction annulée automatiquement en cas d'erreur.
- Cascade : renommer un jeu renomme ses feuilles et les vues placées.
- Nommage par jetons, reproductible (« un export donne deux fois le même résultat »).
- En français, pensé pour le vocabulaire de l'agence (carnet, DCE, jeux de feuilles).
- Gratuit, MIT, code sur GitHub ; installation en une ligne pyRevit.
- Interface sombre calée sur le thème Revit.
**Why customers choose us:** **À CONFIRMER** (aucun retour utilisateur collecté).

## Objections
| Objection | Response |
|-----------|----------|
| « Ça va abîmer mon modèle » | Aperçu obligatoire, rien n'est appliqué avant validation, rollback automatique sur erreur. |
| « Il faut pyRevit, c'est compliqué » | Une commande, puis Reload ; procédure illustrée dans Démarrer. |
| « Qui maintient ça ? » | Journal des versions public, code ouvert (MIT). **À CONFIRMER :** engagement de maintenance. |

**Anti-persona:** Qui cherche un modeleur, un gestionnaire de projet ou un garde-fou (« 418 déplace, nomme, exporte et recadre. Il ne dessine rien. ») ; utilisateurs Revit < 2026 ou hors Windows.

## Switching Dynamics
**Push:** Les rendus de phase où tout se refait à la main.
**Pull:** Un bouton + un aperçu ; gratuit.
**Habit:** Les scripts Dynamo et routines existantes de l'agence.
**Anxiety:** Installer pyRevit, toucher au modèle en lot, confier le modèle à une IA (OpenArchi).

## Customer Language
**How they describe the problem:** **À CONFIRMER** (aucune citation client). Vocabulaire du code : « carnet », « jeu de feuilles », « DCE », « plan de repérage ».
**How they describe us:** **À CONFIRMER.**
**Words to use:** geste, aperçu, valider, jeu de feuilles, carnet, en cascade, en lot, reproductible.
**Words to avoid:** révolutionnaire, IA magique, sans effort ; « garde-fou » (le produit dit explicitement qu'il n'en est pas un).
**Glossary:**
| Term | Meaning |
|------|---------|
| Jeu de feuilles | Ensemble de feuilles Revit exporté ensemble (paramètres Oui/Non Export, Carnet, DWG) |
| Jeton | Variable de nommage, ex. `{projet_numero}`, `{param:NOM}` |
| Aperçu | Liste des changements à relire avant d'appliquer |
| OpenArchi | Volet de chat IA dans Revit (bêta) |

## Brand Values
**1. Rien ne change sans vous.** Chaque outil montre ce qu'il va faire avant de le faire.
*Costs us:* un écran de plus à chaque outil, plus lent que l'application directe.

**2. Le même clic, le même résultat.** Un export ou un nom ne dépend pas de l'humeur du jour.
*Costs us:* **À CONFIRMER.**

**3. On dit ce qu'on ne fait pas.** Bêta marquée, « Ce que ce n'est pas » publié.
*Costs us:* **À CONFIRMER.**

**Where each one is enforced:**
1. Aperçus dans chaque outil ; `lib/core/transaction.py` (rollback).
2. Jetons de nommage : « jamais de `{...}` brut en sortie ».
3. Section « Ce que ce n'est pas » du wiki ; marquage bêta (Manage, OpenArchi, Audit).

## Brand Voice
| Attribute | Means | Doesn't mean | Example line |
|-----------|-------|--------------|--------------|
| Direct | Phrases courtes, concrètes | Sec ou technique | « 418 déplace, nomme, exporte et recadre. Il ne dessine rien. » |
| Honnête | Dit les limites | Se dévaloriser | « L'aperçu vous protège de la faute de frappe, pas de la mauvaise décision. Relisez-le. » |
| Un clin d'œil | Une touche d'humour geek | Blagues partout | « I'm a teapot. » |

**Tone by context:**
- Support / erreurs : factuel, la cause et le geste suivant.
- Lancement (notes de version) : Nouveau / Amélioré / Corrigé, sans superlatifs.
- Bêta : prévenir clairement (« Ne comptez pas dessus en production »).
**Terms we own:** « les gestes de la semaine », « en un clic », la théière / 418.
**Never use (and why):** « garde-fou » (contredit la doc), superlatifs non prouvés.

## Proof Points
**Metrics:** 22 boutons (18 hors bêta), version 2.15.0, 596 commits depuis oct. 2025, licence MIT. Aucun chiffre d'usage.
**Customers:** Aucun nom citable. Ne pas écrire « utilisé chez PDA ».
**Testimonials:** aucun.
**Value themes:**
| Theme | Proof |
|-------|-------|
| Sûr | Aperçu + rollback automatique |
| Rapide | Export en lot, cascade jeu → feuilles → vues |
| Ouvert | MIT, GitHub, journal des versions |

## Goals
**Business goal:** Adoption par d'autres agences sous Revit (outil général, gratuit).
**Conversion action:** Installer l'extension (commande pyRevit) ; secondaire : lire Démarrer, ouvrir une idée sur GitHub.
**Current metrics:** aucune mesure (pas d'analytics sur le site, pas de télémétrie dans l'extension).

## Learnings
*Decisions and tested lessons. Newest first.*
| Date | Learning | Evidence | Applies to | Status |
|------|----------|----------|------------|--------|
| 2026-12-17 | Signer « Aliae », pas « Noam Carmi » ni PDA | Décision de l'auteur | Tous les textes, pied de page, hero | active |
| 2026-12-17 | Ne pas citer PDA comme client ou référence | Décision de l'auteur | Preuves, accueil, FAQ | active |
| 2026-12-17 | OpenArchi en vitrine, toujours avec la pastille « Bêta » | Décision de l'auteur | Accueil, doc, notes de version | active |

## Changelog
- v2 (2026-12-17) — Signature Aliae, outil général (pas interne PDA), PDA non citable, OpenArchi en vitrine marqué bêta, domaine en suspens.
- v1 (2026-12-17) — Contexte initial, brouillon tiré du code (extension, ancien site, maquette).
