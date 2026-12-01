<section class="hero">
  <div class="hero-titre">
    <h1>418</h1>
    <p class="tagline">Ce qu'un architecte refait dix fois par semaine, en un clic.</p>
    <p class="auteur">par Aliae</p>
  </div>

  <div class="hero-texte">
    <div class="hero-cartes">
      <a class="verre" href="/docs">
        <span class="etiquette">Documentation</span>
        <strong>Installer et utiliser 418.extension</strong>
        <span>Les outils, l'export, le nommage, les réglages.</span>
      </a>
      <a class="verre" href="<?= e($news) ?>">
        <span class="etiquette">Dernier patch note</span>
        <strong><?= $derniere ? 'Nouveautés de la ' . e($derniere) : 'Nouveautés' ?></strong>
        <span>Ce qui a changé dans la dernière version.</span>
      </a>
    </div>

    <!-- target=_blank : dans Revit, l'extension ouvre ces liens dans le navigateur. -->
    <nav class="liens">
      <span>Dans le navigateur :</span>
      <a href="/" target="_blank" rel="noopener">418.cloud ↗</a>
      <a href="/docs" target="_blank" rel="noopener">Documentation ↗</a>
      <a href="/news/" target="_blank" rel="noopener">Toutes les nouveautés ↗</a>
    </nav>
  </div>
</section>
