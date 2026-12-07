<?php
/* Nouveautés : les versions à gauche, la page de la version à droite. */
$q = $revit ? '?revit=1' : '';
?>
<div class="wiki-mise">
  <!-- Icônes Lucide panel-left-close / panel-left-open (ISC). Fixe : voir 418.css. -->
  <button class="wiki-bascule" type="button" data-menu aria-label="Masquer le menu" aria-expanded="true"><svg class="ic-fermer" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m16 15-3-3 3-3"/></svg><svg class="ic-ouvrir" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m14 9 3 3-3 3"/></svg></button>
  <aside class="wiki-gauche">
    <div class="wiki-tete">
      <span class="wiki-titre-nav">Versions</span>
    </div>
    <nav class="wiki-nav" aria-label="Versions">
      <?php foreach ($versions as $v): ?>
        <a href="/news/<?= e($v) ?><?= $q ?>"<?= $v === $courante ? ' class="actif"' : '' ?>><?= e($v) ?></a>
      <?php endforeach ?>
    </nav>
  </aside>
  <main class="wiki-contenu">
    <?= $contenu_news ?>
  </main>
</div>
