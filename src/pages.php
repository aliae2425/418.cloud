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

/**
 * `?version=2.13.0` : posé par « À propos » de l'extension, pour pointer
 * sur les nouveautés de la version installée.
 */
function page_accueil(): never
{
    $version = (string) ($_GET['version'] ?? '');
    if (!preg_match('#^[0-9A-Za-z][0-9A-Za-z.-]{0,31}$#', $version)) {
        $version = '';
    }
    // La dernière version publiée ; à défaut, celle installée (page type).
    $derniere = versions_news()[0] ?? ($version ? "v$version" : '');
    rendre('accueil', '418', [
        'derniere' => $derniere,
        'news' => "/news/$derniere",
        'classe' => 'accueil',
    ]);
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
