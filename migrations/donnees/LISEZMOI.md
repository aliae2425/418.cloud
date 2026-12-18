# Contenu initial (documentation et patch notes)

Chargé une seule fois par la migration `Version20261217160000` : un fichier
JSON par page. Ensuite, le contenu vit en base et s'édite dans l'admin ; ces
fichiers ne sont plus relus.

```json
{
  "type": "wiki",                 // ou "news"
  "cle": "export",                // /wiki/export ou /news/v2.15.0
  "titre": "Export",
  "rubrique": "outils",           // wiki : demarrer | outils | beta | reference | depannage ; news : null
  "ordre": 1,                     // wiki : place dans la rubrique ; news : 0
  "date": "2026-12-16 10:00:00",  // maj_le (news : date de la version)
  "sections": [
    {
      "ancre": "ou-le-trouver",   // [a-z0-9-], unique dans la page
      "titre": "Où le trouver",
      "niveau": 1,                // 1, 2 ou 3
      "web_seulement": false,
      "blocs": [
        {"type": "texte", "html": "<p>…</p>"},
        {"type": "code", "code": "texte brut, affiché tel quel"}
      ]
    }
  ]
}
```

HTML autorisé dans un bloc texte (filtre `contenu`) : `p h3 h4 ul ol(start)
li strong em code br blockquote table thead tbody tr th td a(href)
img(src sous /medias/)`. Rien d'autre (pas de `class`, pas de `div`).

Étiquettes, dans un titre de section ou un bloc texte : `[bêta]` (outil en
bêta) et `[release]` (outil qui sort de bêta), rendues en pastille par
`Rendu::ETIQUETTES`.

Capture à fournir : l'image d'attente animée, la description dans `alt`,
`<p><img src="/assets/capture-a-venir.svg" alt="Capture à venir : ce qu'elle montre."></p>`,
à remplacer par l'image dans l'admin.
