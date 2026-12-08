<?php
/*
 * L'API : ce que l'extension lit.
 *
 *     GET /api.json   fournisseurs et modèles ; sert aussi aux healthchecks
 */
declare(strict_types=1);

/**
 * Les octets du catalogue. Lève si le fichier manque ou n'est pas du JSON :
 * un service qui répond 200 avec une liste vide est pire qu'un service qui
 * dit franchement qu'il n'a rien.
 */
function lire_catalogue(): string
{
    $fichier = RACINE . '/data/catalogue.json';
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

/**
 * Relit le catalogue à chaque appel : un JSON cassé fait tomber le conteneur
 * (Docker) et sortir de la rotation (Traefik) au lieu de servir du vide.
 */
function api_catalogue(): never
{
    try {
        $brut = lire_catalogue();
    } catch (Throwable $e) {
        erreur(503, 'catalogue illisible : ' . $e->getMessage());
    }
    avec_cache($brut, 'application/json; charset=utf-8');
}
