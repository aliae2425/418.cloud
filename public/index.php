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
if ($methode === 'OPTIONS') {
    preflight();
}
if ($methode !== 'GET' && $methode !== 'HEAD') {
    header('Allow: GET, HEAD, OPTIONS');
    erreur(405, 'méthode non permise');
}

$chemin = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';

$routes = [
    // L'API
    '/api/catalogue' => 'api_catalogue',
    '/api/news'      => 'api_news',
    '/api/sante'     => 'api_sante',
    // Le site
    '/'              => 'page_accueil',
    '/wiki'          => 'page_wiki',
    // Adresses d'avant la réorganisation : des postes déployés les ont en
    // dur. Servies, pas redirigées — un client qui ne suit pas les
    // redirections, ou qui y perdrait son ETag, continue de marcher.
    '/api.json'      => 'api_catalogue',
    '/sante'         => 'api_sante',
];

if (isset($routes[$chemin])) {
    $routes[$chemin]();
}
// Ni `/` ni `..` dans la version : rien ne sort de contenu/news/.
if (preg_match('#^/news(?:/([A-Za-z0-9_-][A-Za-z0-9_.-]{0,63}))?$#', $chemin, $m)) {
    page_news($m[1] ?? '');
}
erreur(404, 'inconnu');
