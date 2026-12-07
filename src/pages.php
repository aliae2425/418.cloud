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

/** Rend `gabarits/<nom>.php` dans la mise en page commune. */
function rendre(string $nom, string $titre, array $vars = []): never
{
    extract($vars);
    ob_start();
    require RACINE . "/gabarits/$nom.php";
    $contenu = ob_get_clean();
    ob_start();
    require RACINE . '/gabarits/page.php';
    avec_cache((string) ob_get_clean(), HTML);
}

function page_accueil(): never
{
    $grille = isset($_GET['grille']);
    rendre('accueil', '418', ['grille' => $grille, 'classe' => 'accueil' . ($grille ? ' grille' : '')]);
}

/** `?revit` : la modale de l'extension. Une colonne, sommaire en bandeau. */
function page_wiki(): never
{
    $revit = isset($_GET['revit']);
    rendre('wiki', '418 · Wiki', ['revit' => $revit, 'classe' => 'wiki' . ($revit ? ' revit' : '')]);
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
    $revit = isset($_GET['revit']);
    rendre('news', '418 · Nouveautés', [
        'versions' => $versions,
        'courante' => $courante,
        'contenu_news' => (string) file_get_contents($fichier),
        'revit' => $revit,
        'classe' => 'wiki' . ($revit ? ' revit' : ''),
    ]);
}
