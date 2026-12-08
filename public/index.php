<?php
/*
 * Point d'entrée unique : nginx envoie ici tout ce qui n'est pas /assets/.
 * Aucun autre fichier PHP n'est atteignable depuis le web.
 *
 * En local, sans nginx : php -S localhost:8418 -t public public/index.php
 */
declare(strict_types=1);

// Serveur intégré de PHP : les fichiers statiques sont servis tels quels.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require __DIR__ . '/../src/http.php';
require __DIR__ . '/../src/api.php';
require __DIR__ . '/../src/pages.php';

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode !== 'GET' && $methode !== 'HEAD') {
    header('Allow: GET, HEAD');
    erreur(405, 'méthode non permise');
}

$chemin = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';

$routes = [
    '/api.json' => 'api_catalogue', // en dur dans l'extension (harnais/catalogue.js)
    '/'         => 'page_accueil',
    '/wiki'     => 'page_wiki',
];

if (isset($routes[$chemin])) {
    $routes[$chemin]();
}
// Ni `/` ni `..` dans la version : rien ne sort de contenu/news/.
if (preg_match('#^/news(?:/([A-Za-z0-9_-][A-Za-z0-9_.-]{0,63}))?$#', $chemin, $m)) {
    page_news($m[1] ?? '');
}
erreur(404, 'inconnu');
