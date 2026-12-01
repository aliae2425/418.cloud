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
  <nav class="barre">
    <a class="marque" href="/">418.cloud</a>
    <a href="/docs">Documentation</a>
    <a href="/news/">Nouveautés</a>
    <a href="/api/news">API</a>
  </nav>
  <?= $contenu ?>
</body>
</html>
