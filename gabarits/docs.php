<?php if ($doc === null): ?>
  <section class="carte">
    <h2>Documentation non générée</h2>
    <p>Elle est rendue au build de l'image. En local :
      <code>composer install &amp;&amp; php outils/docs.php</code></p>
  </section>
<?php else: ?>
  <div class="doc"><?= $doc ?></div>
<?php endif ?>
