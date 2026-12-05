<?php
/*
 * Le wiki des fonctionnalités : sommaire à gauche, contenu à droite.
 * Même contenu dans Revit (?revit) ; seule la mise en page change, et
 * l'installation disparaît : on y est déjà.
 * Une section = un id, un titre, du HTML. En ajouter une : une entrée ici.
 */
$sections = [
  'outils' => ['Vue d\'ensemble', <<<'H'
<p>418 met les gestes qu'un architecte refait chaque semaine derrière un bouton
et derrière un <strong>aperçu</strong> : rien n'est modifié dans le modèle tant
que vous n'avez pas validé.</p>
<table>
  <tr><th>Onglet</th><th>Bouton</th><th>Ce que ça fait</th></tr>
  <tr><td>Export</td><td><strong>Export</strong></td><td>PDF/DWG en lot, par jeu de feuilles ou feuille par feuille</td></tr>
  <tr><td>Tools</td><td><strong>Dupliquer feuilles</strong></td><td>Duplique des feuilles avec leur contenu, en renommant à la volée</td></tr>
  <tr><td>Tools</td><td><strong>Dupliquer vues</strong></td><td>Duplique des vues en N copies</td></tr>
  <tr><td>Tools</td><td><strong>Renommer feuilles / vues</strong></td><td>Rechercher-remplacer, préfixe, suffixe</td></tr>
  <tr><td>Tools</td><td><strong>ImageCrop</strong></td><td>Découpe une image importée selon des zones de pochage</td></tr>
  <tr><td>Tools</td><td><strong>Importer SVG</strong></td><td>Importe un SVG dans la vue active</td></tr>
  <tr><td>Manage</td><td><strong>Matériaux</strong></td><td>Voir, éditer, remplacer, renommer</td></tr>
  <tr><td>Align</td><td><strong>8 boutons</strong></td><td>Aligner, centrer, répartir</td></tr>
</table>
H],
  'export' => ['Export', <<<'H'
<h3>Par jeu — préprogrammé</h3>
<p>L'outil lit les jeux de feuilles du modèle et exporte ceux qui portent le bon
paramètre. Mappez une fois, dans <strong>Paramètres → Mappage des paramètres</strong>,
trois paramètres Oui/Non : <strong>Export</strong> (le jeu part-il ?),
<strong>Carnet</strong> (relié en un seul PDF ?) et <strong>DWG</strong>.</p>
<h3>Feuille par feuille — manuel</h3>
<p>Toutes les feuilles, une case PDF et une case DWG par ligne. Recherche, filtres
par jeu, sélection multiple. <strong>Combiné</strong> fusionne la sélection en un seul PDF.</p>
<h3>Organisation</h3>
<p>Dossier de destination, sous-dossier par jeu, séparation PDF/DWG. Les setups
d'impression sont ceux de Revit.</p>
H],
  'nommage' => ['Nommage', <<<'H'
<p>Le motif se compose dans <strong>Paramètres → Nommage des fichiers</strong> :
du texte libre et des jetons entre accolades.</p>
<pre>{projet_numero}-{numero}_{nom}   →  2412-A101_Plan RDC.pdf
{date}_{titre}                   →  2026-08-25_Carnet DCE.pdf</pre>
<table>
  <tr><th>Jeton</th><th>Valeur</th></tr>
  <tr><td><code>{numero}</code></td><td>numéro de la feuille</td></tr>
  <tr><td><code>{nom}</code></td><td>nom de la feuille ou du jeu (<code>{nom_tiret}</code>, <code>{nom_underscore}</code>)</td></tr>
  <tr><td><code>{titre}</code></td><td>titre du jeu de feuilles (carnet)</td></tr>
  <tr><td><code>{date}</code></td><td>AAAA-MM-JJ (aussi <code>{date_jour}</code>, <code>{date_mois}</code>, <code>{date_annee}</code>)</td></tr>
  <tr><td><code>{projet_nom}</code> <code>{projet_numero}</code> <code>{projet_client}</code> <code>{projet_statut}</code></td><td>infos du projet</td></tr>
  <tr><td><code>{param:NOM}</code></td><td>un paramètre de la feuille</td></tr>
  <tr><td><code>{param_projet:NOM}</code></td><td>un paramètre des informations du projet</td></tr>
</table>
<p>Un jeton vide ou introuvable disparaît du nom. Les caractères interdits par
Windows sont retirés.</p>
H],
  'dupliquer' => ['Dupliquer et renommer', <<<'H'
<p>Sélection → options → aperçu → validation. Vous choisissez ce qui suit la copie
(vues, légendes, nomenclatures, détails), le mode de duplication et le renommage
appliqué aux copies. Les renommages se relisent avant de s'appliquer.</p>
H],
  'images' => ['ImageCrop et SVG', <<<'H'
<p><strong>ImageCrop.</strong> Dessinez des régions remplies par-dessus une image
importée, sélectionnez l'image <em>et</em> ces zones, lancez : chaque zone produit un
morceau calé dans son cadre. L'original est conservé.</p>
<p><strong>Importer SVG.</strong> Passe par un DXF temporaire et prévient avant une
décomposition vouée à échouer, plutôt que de produire un import vide.</p>
H],
  'materiaux' => ['Matériaux', <<<'H'
<p>L'éditeur montre un aperçu fidèle des motifs de surface : taille réelle,
densité, phase des tirets.</p>
H],
  'align' => ['Align', <<<'H'
<p>L'alignement se cale sur les extrêmes de la sélection, pas sur la vue. Les
<strong>éléments épinglés servent de référence</strong> : ils ne bougent pas. Si toute la
sélection est épinglée, l'outil le dit et ne touche à rien. La répartition espace
également les centres.</p>
H],
  'reglages' => ['Réglages', <<<'H'
<p>Mappage, motifs de nommage, destination, setups : tout est mémorisé entre les
sessions, en local sur votre poste.</p>
H],
  'limites' => ['Ce que ce n\'est pas', <<<'H'
<ul>
  <li><strong>Pas un modeleur.</strong> 418 déplace, nomme, exporte et recadre. Il ne dessine rien.</li>
  <li><strong>Pas un gestionnaire de projet.</strong> Aucun suivi, aucun rendu.</li>
  <li><strong>Pas un garde-fou.</strong> L'aperçu protège de la faute de frappe, pas de la mauvaise décision.</li>
</ul>
H],
  'depannage' => ['Problème ?', <<<'H'
<ul>
  <li><strong>L'onglet 418 n'apparaît pas</strong> — le dossier doit s'appeler <code>418.extension</code>, dans <code>%APPDATA%\pyRevit\Extensions</code>, puis Reload.</li>
  <li><strong>Un bouton reste grisé</strong> — Revit 2026 minimum.</li>
  <li><strong>« Aucun jeu qualifié » à l'export</strong> — le mappage n'est pas fait, ou le paramètre Oui/Non n'est coché sur aucun jeu.</li>
</ul>
H],
];
if (!$revit) {
    $sections = ['installation' => ['Installation', <<<'H'
<p>418 est une extension de <a href="https://github.com/eirannejad/pyRevit" target="_blank" rel="noopener">pyRevit</a>
(Revit 2026 minimum, Windows). Installer pyRevit, puis :</p>
<pre>pyrevit extend ui 418 https://github.com/aliae2425/418.extension.git</pre>
<p>Dans Revit : <strong>pyRevit → Reload</strong> (<code>Ctrl+F5</code>). Mise à jour :
<code>pyrevit extensions update 418</code>.</p>
H]] + $sections;
}
?>
<div class="wiki-mise">
  <aside class="wiki-gauche">
    <input class="wiki-recherche" type="search" placeholder="Rechercher…" aria-label="Rechercher dans le wiki">
    <p class="wiki-titre-nav">Sommaire</p>
    <nav class="wiki-nav" aria-label="Fonctionnalités">
      <?php foreach ($sections as $id => [$titre]): ?>
        <a href="#<?= e($id) ?>"><?= e($titre) ?></a>
      <?php endforeach ?>
    </nav>
  </aside>
  <main class="wiki-contenu">
    <h1>Les fonctionnalités de 418</h1>
    <p class="wiki-info">Rien n'est modifié dans le modèle tant que vous n'avez pas validé l'aperçu.
      Le détail de chaque outil est ci-dessous.</p>
    <?php foreach ($sections as $id => [$titre, $html]): ?>
      <section id="<?= e($id) ?>">
        <h2><?= e($titre) ?></h2>
        <?= $html ?>
      </section>
    <?php endforeach ?>
  </main>
</div>
<script>
// Recherche : filtre le sommaire. Sommaire : la section lue est surlignée.
// Copier : un bouton sur chaque bloc de code.
const liens = [...document.querySelectorAll('.wiki-nav a')];
document.querySelector('.wiki-recherche').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  const ids = new Set([...document.querySelectorAll('.wiki-contenu section')]
    .filter(s => s.textContent.toLowerCase().includes(q)).map(s => '#' + s.id));
  liens.forEach(a => a.hidden = !ids.has(a.getAttribute('href')));
});
const obs = new IntersectionObserver(es => es.forEach(en => {
  if (en.isIntersecting) liens.forEach(a => a.classList.toggle('actif', a.getAttribute('href') === '#' + en.target.id));
}), {rootMargin: '0px 0px -70% 0px'});
document.querySelectorAll('.wiki-contenu section').forEach(s => obs.observe(s));
document.querySelectorAll('.wiki pre').forEach(pre => {
  const b = document.createElement('button');
  b.className = 'copier'; b.textContent = 'Copier';
  b.onclick = () => navigator.clipboard.writeText(pre.firstChild.textContent).then(() => {
    b.textContent = 'Copié'; setTimeout(() => b.textContent = 'Copier', 1500);
  });
  pre.append(b);
});
</script>
