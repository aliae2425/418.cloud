<?php
/*
 * Routeur du serveur intégré de PHP, pour le local et les tests :
 *
 *     php -S localhost:8418 -t public outils/routeur.php
 *
 * Les fichiers de public/ sont servis tels quels (comme nginx le fait en
 * production) ; tout le reste passe par Symfony.
 */
if (is_file(__DIR__.'/../public'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}
// Le serveur intégré ne met pas l'environnement du processus dans $_SERVER :
// sans ça, Symfony ignorerait APP_ENV, DATABASE_URL… et prendrait ceux de .env.
$_SERVER += getenv();
// Comme sous nginx : le point d'entrée est /index.php, quel que soit le
// chemin demandé (sinon Symfony prendrait « /wiki/ » pour un dossier de base).
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
require $_SERVER['SCRIPT_FILENAME'];
