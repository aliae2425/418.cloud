<?php
/*
 * L'API, sous /api : ce que l'extension lit.
 *
 *     GET /api/catalogue   fournisseurs et modèles
 *     GET /api/news        les versions qui ont une page de nouveautés
 *     GET /api/sante       pour les healthchecks
 */
declare(strict_types=1);

/**
 * Les octets du catalogue. Lève si le fichier manque ou n'est pas du JSON :
 * un service qui répond 200 avec une liste vide est pire qu'un service qui
 * dit franchement qu'il n'a rien.
 */
function lire_catalogue(): string
{
    $fichier = reglage('CATALOGUE', RACINE . '/data/catalogue.json');
    $brut = @file_get_contents($fichier);
    if ($brut === false) {
        throw new RuntimeException("introuvable : $fichier");
    }
    json_decode($brut, flags: JSON_THROW_ON_ERROR);
    return $brut;
}

/** Les versions qui ont leur page, de la plus récente à la plus ancienne. */
function versions_news(): array
{
    $versions = array_map(
        fn (string $f) => basename($f, '.html'),
        glob(RACINE . '/contenu/news/v*.html') ?: []
    );
    usort($versions, fn ($a, $b) => version_compare(substr($b, 1), substr($a, 1)));
    return $versions;
}

function api_catalogue(): never
{
    try {
        $brut = lire_catalogue();
    } catch (Throwable $e) {
        erreur(503, 'catalogue illisible : ' . $e->getMessage());
    }
    avec_cache($brut, 'application/json; charset=utf-8');
}

function api_news(): never
{
    json(array_map(
        fn (string $v) => ['version' => $v, 'url' => "/news/$v"],
        versions_news()
    ));
}

function api_sante(): never
{
    // Relit le catalogue : un JSON cassé fait tomber le conteneur (Docker)
    // et sortir de la rotation (Traefik) au lieu de servir du vide.
    try {
        lire_catalogue();
    } catch (Throwable $e) {
        erreur(503, 'catalogue illisible : ' . $e->getMessage());
    }
    json(['ok' => true]);
}
