-- Jeu de données des tests : il remplace ce que posent les migrations (la page
-- Installation). Doc : deux pages publiées dans deux rubriques, un brouillon.
-- Notes : deux publiées, une non publiée.
DELETE FROM section;
DELETE FROM page;

INSERT INTO page (id, type, cle, titre, publiee, maj_le, rubrique, ordre) VALUES
  (1, 'wiki', 'export', 'Export', 1, '2026-12-16 10:00:00', 'outils', 1),
  (2, 'news', 'v2.9.0', 'Nouveautés v2.9.0', 1, '2026-12-01 10:00:00', NULL, 0),
  (3, 'news', 'v2.10.0', 'Nouveautés v2.10.0', 1, '2026-12-10 10:00:00', NULL, 0),
  (4, 'news', 'v2.11.0', 'Nouveautés v2.11.0 (brouillon)', 0, '2026-12-15 10:00:00', NULL, 0),
  (5, 'wiki', 'premiers-pas', 'Premiers pas', 1, '2026-12-16 10:00:00', 'demarrer', 1),
  (6, 'wiki', 'brouillon', 'Page en cours', 0, '2026-12-16 10:00:00', 'outils', 2);

INSERT INTO section (id, page_id, ordre, ancre, titre, web_seulement, blocs) VALUES
  (1, 1, 1, 'export', 'Export', 0,
   '[{"type":"texte","html":"<p>Voir <a href=\"/wiki#nommage\">le nommage</a> et <a href=\"#export\">ici</a>.</p><p><img src=\"/medias/x.png\" alt=\"x\"></p>"},{"type":"code","code":"<script>alert(1)</script>"},{"type":"inconnu"}]'),
  (2, 1, 2, 'installation', 'Installation', 1,
   '[{"type":"texte","html":"<p>Copiez le dossier.</p>"}]'),
  (3, 3, 1, 'nouveau', 'Nouveau', 0,
   '[{"type":"texte","html":"<p>Dix.</p>"}]'),
  (4, 2, 1, 'nouveau', 'Nouveau', 0,
   '[{"type":"texte","html":"<p>Neuf.</p>"}]'),
  (5, 5, 1, 'bienvenue', 'Bienvenue [bêta]', 0,
   '[{"type":"texte","html":"<p>Bonjour [release].</p>"},{"type":"code","code":"[bêta]"}]');
