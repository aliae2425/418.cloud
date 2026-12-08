<?php
/*
 * Le site : pages HTML.
 *
 *     GET /                 l'accueil
 *     GET /wiki             les fonctionnalités en détail (?revit : version de la modale)
 *     GET /news/<version>   les nouveautés d'une version (la dernière, ou la page type)
 */
declare(strict_types=1);

const HTML = 'text/html; charset=utf-8';

/**
 * Rend `gabarits/<nom>.php` dans la mise en page commune. `?revit` : la
 * modale de l'extension (classe `revit` sur le body, rendu étroit).
 */
function rendre(string $nom, string $titre, string $classe, array $vars = []): never
{
    extract($vars);
    $revit = isset($_GET['revit']);
    $classe .= $revit ? ' revit' : '';
    ob_start();
    require RACINE . "/gabarits/$nom.php";
    $contenu = ob_get_clean();
    ob_start();
    require RACINE . '/gabarits/page.php';
    avec_cache((string) ob_get_clean(), HTML);
}

function page_accueil(): never
{
    rendre('accueil', '418', 'accueil');
}

function page_wiki(): never
{
    rendre('wiki', '418 · Wiki', 'wiki');
}

/**
 * Les nouveautés, dans la mise en page du site : les versions à gauche, la
 * page de la version à droite (fragment HTML de contenu/news/). Sans version,
 * ou sans page pour elle, c'est la plus récente — à défaut, la page type.
 * `?revit` : la modale de l'extension (même rendu étroit que le wiki).
 */
function page_news(string $version): never
{
    $versions = versions_news();
    $courante = in_array($version, $versions, true) ? $version : '';
    if ($courante === '' && $version === '') {
        $courante = $versions[0] ?? '';
    }
    $fichier = RACINE . '/contenu/news/' . ($courante ?: 'modele') . '.html';
    rendre('news', '418 · Nouveautés', 'wiki', [
        'versions' => $versions,
        'courante' => $courante,
        'contenu_news' => (string) file_get_contents($fichier),
    ]);
}
