<?php
/* Nouveautés : les versions à gauche, la page de la version à droite. */
$q = $revit ? '?revit=1' : '';
?>
<div class="wiki-mise">
  <aside class="wiki-gauche">
    <p class="wiki-titre-nav">Versions</p>
    <nav class="wiki-nav" aria-label="Versions">
      <?php foreach ($versions as $v): ?>
        <a href="/news/<?= e($v) ?><?= $q ?>"<?= $v === $courante ? ' class="actif"' : '' ?>><?= e($v) ?></a>
      <?php endforeach ?>
    </nav>
  </aside>
  <main class="wiki-contenu"><?= $contenu_news ?></main>
</div>
