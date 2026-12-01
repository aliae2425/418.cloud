<?php
/*
 * Le site : pages HTML.
 *
 *     GET /                 l'accueil
 *     GET /docs             la documentation de 418.extension
 *     GET /news/<version>   les nouveautés d'une version, ou la page type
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
    rendre('accueil', '418.cloud', ['versions' => versions_news()]);
}

/**
 * Le README de l'extension, rendu en HTML au build de l'image
 * (outils/docs.php). Absent en local tant qu'on ne l'a pas généré.
 */
function page_docs(): never
{
    $fichier = RACINE . '/contenu/docs.html';
    $doc = is_file($fichier) ? (string) file_get_contents($fichier) : null;
    rendre('docs', '418 · Documentation', ['doc' => $doc]);
}

/**
 * Pages autonomes (pas de mise en page commune) : la modale de l'extension
 * les affiche telles quelles, sur son propre fond. Une version sans page à
 * elle reçoit la page type — la modale affiche toujours quelque chose.
 */
function page_news(string $version): never
{
    $page = RACINE . "/contenu/news/$version.html";
    if ($version === '' || !is_file($page)) {
        $page = RACINE . '/contenu/news/modele.html';
    }
    avec_cache((string) file_get_contents($page), HTML);
}
