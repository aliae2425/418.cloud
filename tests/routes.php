<?php
/*
 * Les routes, de bout en bout, contre le serveur intégré de PHP et une base
 * SQLite temporaire.
 *
 *     php tests/routes.php
 */
declare(strict_types=1);

$racine = dirname(__DIR__);
$base = tempnam(sys_get_temp_dir(), '418test');
$env = getenv() + [
    'APP_ENV' => 'test',
    'DATABASE_URL' => 'sqlite:///'.str_replace('\\', '/', $base),
];

/** `bin/console` avec l'environnement de test ; lève si la commande échoue. */
function console(string ...$args): void
{
    global $racine, $env;
    $p = proc_open([PHP_BINARY, "$racine/bin/console", ...$args, '-n', '-q'], [], $tuyaux, $racine, $env);
    if (proc_close($p) !== 0) {
        throw new RuntimeException('échec : bin/console '.implode(' ', $args));
    }
}

/** Un serveur intégré sur `$port`, arrêté à la fin du script. */
function serveur(int $port, array $plus = []): void
{
    global $racine, $env;
    $p = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', "$racine/public", "$racine/outils/routeur.php"],
        [1 => ['file', 'php://stderr', 'w'], 2 => ['file', 'php://stderr', 'w']],
        $tuyaux, $racine, $plus + $env
    );
    register_shutdown_function(fn () => proc_terminate($p));
    for ($i = 0; $i < 100 && @fsockopen('127.0.0.1', $port) === false; $i++) {
        usleep(100_000);
    }
}

/** [statut, en-têtes en minuscules, corps]. Ne suit pas les redirections. */
function requete(string $url, array $entetes = [], string $methode = 'GET'): array
{
    $corps = @file_get_contents($url, false, stream_context_create(['http' => [
        'method' => $methode, 'header' => $entetes, 'ignore_errors' => true, 'follow_location' => 0,
    ]]));
    $statut = (int) explode(' ', $http_response_header[0] ?? 'HTTP/1.1 0')[1];
    $h = [];
    foreach (array_slice($http_response_header ?? [], 1) as $ligne) {
        [$cle, $valeur] = array_map('trim', explode(':', $ligne, 2)) + [1 => ''];
        $h[strtolower($cle)] = $valeur;
    }

    return [$statut, $h, (string) $corps];
}

$echecs = 0;
function verifier(string $nom, bool $ok): void
{
    global $echecs;
    echo ($ok ? 'ok    ' : 'ECHEC ').$nom."\n";
    $echecs += $ok ? 0 : 1;
}

console('cache:clear');
console('doctrine:migrations:migrate', '--allow-no-migration');
serveur(8495);
serveur(8496, ['CATALOGUE_CHEMIN' => "$racine/tests/introuvable.json"]);
$site = 'http://127.0.0.1:8495';

// Étape 1 : /api.json (OpenArchi) et /sante.
[$s, $h, $c] = requete("$site/api.json");
verifier('catalogue 200 + JSON', $s === 200 && isset(json_decode($c, true)['fournisseurs']));
verifier('catalogue identique au fichier', $c === file_get_contents("$racine/data/catalogue.json"));
verifier('catalogue : cache public 15 min', str_contains($h['cache-control'] ?? '', 'max-age=900'));
verifier('ETag → 304 sans corps', requete("$site/api.json", ['If-None-Match: '.$h['etag']])[0] === 304);
verifier('ETag affaibli → 304', requete("$site/api.json", ['If-None-Match: W/'.$h['etag']])[0] === 304);
verifier('CORS expose l\'ETag', ($h['access-control-allow-origin'] ?? '') === '*'
    && stripos($h['access-control-expose-headers'] ?? '', 'etag') !== false);
verifier('POST refusé', requete("$site/api.json", [], 'POST')[0] === 405);
[$s, $h] = requete('http://127.0.0.1:8496/api.json');
verifier('catalogue illisible → 503', $s === 503 && ($h['access-control-allow-origin'] ?? '') === '*');
verifier('santé 200', requete("$site/sante")[0] === 200);
verifier('santé 503 sans catalogue', requete('http://127.0.0.1:8496/sante')[0] === 503);
verifier('inconnu → 404', requete("$site/nimporte")[0] === 404);

echo $echecs ? "\n$echecs échec(s)\n" : "\ntout passe\n";
@unlink($base);
exit($echecs ? 1 : 0);
