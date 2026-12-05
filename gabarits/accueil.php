<section class="hero">
  <div class="hero-titre">
    <h1>418</h1>
    <p class="auteur">by Noam Carmi</p>
    <p class="tagline">Ce qu'un architecte refait dix fois par semaine, en un clic.</p>
    <div class="cta">
      <a class="cta-principal" href="/wiki">Documentation</a>
      <a class="cta-secondaire" href="/news/">Patch notes</a>
    </div>
  </div>

  <!-- target=_blank : dans Revit, l'extension ouvre ces liens dans le navigateur. -->
  <footer class="hero-pied">
    <a href="https://github.com/aliae2425/418.extension" target="_blank" rel="noopener">GitHub ↗</a>
    <a href="/" target="_blank" rel="noopener">Ouvrir dans le navigateur ↗</a>
  </footer>

  <?php if ($grille): ?>
    <!-- /?grille : les 32 cellules du blocage, numérotées colonne·ligne. -->
    <div class="cellules" aria-hidden="true">
      <?php for ($l = 1; $l <= 4; $l++) for ($c = 1; $c <= 6; $c++): ?><span><?= "{$c}·{$l}" ?></span><?php endfor ?>
    </div>
  <?php endif ?>
</section>
