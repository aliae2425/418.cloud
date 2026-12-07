<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?></title>
  <script src="/assets/theme.js"></script>
  <link rel="stylesheet" href="/assets/418.css">
</head>
<body class="<?= e($classe ?? '') ?>">
  <?php $ici = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH); ?>
  <header class="barre">
    <nav>
      <a class="marque" href="/">418.cloud</a>
      <a href="/wiki"<?= $ici === '/wiki' ? ' aria-current="page"' : '' ?>>Documentation</a>
      <a href="/news/"<?= str_starts_with($ici, '/news') ? ' aria-current="page"' : '' ?>>Nouveautés</a>
      <!-- target=_blank : dans Revit, l'extension ouvre ces liens dans le navigateur. -->
      <a href="https://github.com/aliae2425/418.extension/issues/new" target="_blank" rel="noopener">Boîte à idées ↗</a>
    </nav>
  </header>
  <?= $contenu ?>
</body>
</html>
