<?php
/*
 * Réponses HTTP communes à l'API et au site : CORS, ETag, cache, erreurs.
 */
declare(strict_types=1);

const RACINE = __DIR__ . '/..';

/** Réglage lu dans l'environnement (php-fpm le transmet : clear_env = no). */
function reglage(string $cle, string $defaut): string
{
    $valeur = getenv($cle);
    return $valeur === false || $valeur === '' ? $defaut : $valeur;
}

/**
 * Le volet de l'extension tourne sur une origine locale servie par WebView2 ;
 * sans CORS, le navigateur refuse de lire la réponse. L'ETag doit être
 * EXPOSÉ, sinon le navigateur le cache au script et le 304 ne sert à rien.
 */
function cors(): void
{
    header('Access-Control-Allow-Origin: ' . reglage('ORIGINE', '*'));
    header('Access-Control-Expose-Headers: ETag');
}

function preflight(): never
{
    http_response_code(204);
    cors();
    header('Access-Control-Allow-Methods: GET, HEAD');
    header('Access-Control-Allow-Headers: If-None-Match');
    header('Access-Control-Max-Age: 86400');
    exit;
}

/**
 * Sert `$corps` avec une empreinte. Le client renvoie celle qu'il a ; si
 * elle n'a pas bougé, 304 et zéro octet sur le fil. Chaque Revit qui démarre
 * tire le catalogue : c'est là que ça compte.
 */
function avec_cache(string $corps, string $type): never
{
    $etag = '"' . substr(hash('sha256', $corps), 0, 16) . '"';
    cors();
    header('ETag: ' . $etag);
    header('Cache-Control: public, max-age=' . (int) reglage('DUREE', '900'));
    // Un proxy qui compresse peut affaiblir l'ETag (W/"…") : même empreinte.
    $recu = preg_replace('#^W/#', '', $_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
    if ($recu === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: ' . $type);
    echo $corps;
    exit;
}

function json(mixed $donnees, int $statut = 200): never
{
    http_response_code($statut);
    cors();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function erreur(int $statut, string $message): never
{
    json(['erreur' => $message], $statut);
}

function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
