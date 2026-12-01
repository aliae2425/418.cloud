<section class="hero">
  <div class="hero-image">
    <img class="logo-clair" src="/assets/logo.png" alt="418.extension">
    <img class="logo-sombre" src="/assets/logo.sombre.png" alt="418.extension">
  </div>

  <div class="hero-cartes">
    <section class="carte">
      <div class="entete">
        <h1>418.extension</h1>
        <?php if ($version): ?><span class="version">v<?= e($version) ?></span><?php endif ?>
      </div>
      <p class="resume">Extension pyRevit pour l'automatisation et la gestion dans Revit :
        export en lot, duplication et renommage en cascade, matériaux, alignement.</p>
      <p class="date"><a href="https://github.com/aliae2425/418.extension">github.com/aliae2425/418.extension</a>
        · Aliae · Licence MIT © 2025</p>
    </section>

    <section class="carte">
      <h2>Pour commencer</h2>
      <ul>
        <li><a href="<?= e($news) ?>">Nouveautés<?= $version ? ' de la v' . e($version) : '' ?></a> — ce qui a changé.</li>
        <li><a href="/docs">Documentation</a> — installer, exporter, nommer, régler.</li>
      </ul>
    </section>
  </div>
</section>

<section class="fonctions" id="fonctions">
  <?php foreach ([
      ['Export', 'PDF et DWG en lot, par jeu de feuilles ou feuille par feuille, avec un nommage à jetons.'],
      ['Matériaux', 'Voir, éditer, remplacer et renommer les matériaux du modèle.'],
      ['Dupliquer', 'Jeux, feuilles et vues en N copies, renommées en cascade.'],
      ['Renommer', 'Rechercher-remplacer, préfixe, suffixe sur jeux, feuilles et vues.'],
      ['Outils', 'Découper une image selon des pochages, importer un SVG dans la vue.'],
      ['Aligner', 'Aligner, centrer et répartir les éléments d\'une vue.'],
      ['Chat', 'Un assistant dans Revit, ancré en panneau, qui agit sur la maquette.'],
      ['Audit', 'Un bilan de santé du modèle.'],
  ] as [$nom, $texte]): ?>
    <section class="carte">
      <h2><?= e($nom) ?></h2>
      <p><?= e($texte) ?></p>
    </section>
  <?php endforeach ?>
</section>
