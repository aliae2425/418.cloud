<?php
/* Nouveautés : les versions à gauche, la page de la version à droite. */
$q = $revit ? '?revit=1' : '';
$nav = 'Versions';
$liens = [];
foreach ($versions as $v) {
    $liens["/news/$v$q"] = [$v, $v === $courante];
}
?>
<div class="wiki-mise">
<?php require __DIR__ . '/menu.php' ?>
  <main class="wiki-contenu">
    <?= $contenu_news ?>
  </main>
</div>
