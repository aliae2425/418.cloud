<section class="carte">
  <div class="entete">
    <span class="version">418</span>
    <h1>418.cloud</h1>
  </div>
  <p class="resume">Le service de <a href="https://github.com/aliae2425/418.extension">418.extension</a> :
    sa documentation, les nouveautés de chaque version, et le catalogue des modèles que l'extension sait employer.</p>
</section>

<section class="carte">
  <h2>Documentation</h2>
  <p><a href="/docs">Installer et utiliser 418.extension</a> — les outils, l'export, le nommage, les réglages.</p>
</section>

<section class="carte" id="news">
  <h2>Nouveautés</h2>
  <ul>
    <?php foreach ($versions as $v): ?>
      <li><a href="/news/<?= e($v) ?>"><?= e($v) ?></a></li>
    <?php endforeach ?>
    <?php if (!$versions): ?>
      <li><a href="/news">Page type</a> — aucune version n'a encore sa page.</li>
    <?php endif ?>
  </ul>
</section>

<section class="carte" id="api">
  <h2>API</h2>
  <ul>
    <li><a href="/api/catalogue"><code>/api/catalogue</code></a> — fournisseurs et modèles</li>
    <li><a href="/api/news"><code>/api/news</code></a> — versions qui ont leurs nouveautés</li>
    <li><a href="/api/sante"><code>/api/sante</code></a> — état du service</li>
  </ul>
</section>
