<?php
/*
 * Les routes, de bout en bout, contre le serveur intégré de PHP.
 *
 *     php tests/routes.php
 */
declare(strict_types=1);

$port = 8495;
$racine = dirname(__DIR__);
$serveur = proc_open(
    [PHP_BINARY, ...array_slice($_SERVER['argv'], 1), '-S', "127.0.0.1:$port", '-t', "$racine/public", "$racine/public/index.php"],
    [1 => ['file', 'php://stderr', 'w'], 2 => ['file', 'php://stderr', 'w']],
    $tuyaux
);
register_shutdown_function(fn () => proc_terminate($serveur));

function requete(string $chemin, array $entetes = [], string $methode = 'GET'): array
{
    global $port;
    $corps = @file_get_contents("http://127.0.0.1:$port$chemin", false, stream_context_create(['http' => [
        'method' => $methode, 'header' => $entetes, 'ignore_errors' => true,
    ]]));
    $statut = (int) explode(' ', $http_response_header[0] ?? 'HTTP/1.1 0')[1];
    $h = [];
    foreach (array_slice($http_response_header ?? [], 1) as $ligne) {
        [$cle, $valeur] = array_map('trim', explode(':', $ligne, 2)) + [1 => ''];
        $h[strtolower($cle)] = $valeur;
    }
    return [$statut, $h, (string) $corps];
}

for ($i = 0; $i < 50 && requete('/api/sante')[0] !== 200; $i++) {
    usleep(100_000);
}

$echecs = 0;
function verifier(string $nom, bool $ok): void
{
    global $echecs;
    echo ($ok ? 'ok    ' : 'ECHEC ') . $nom . "\n";
    $echecs += $ok ? 0 : 1;
}

[$s, $h, $c] = requete('/api/catalogue');
verifier('catalogue 200 + JSON', $s === 200 && isset(json_decode($c, true)['fournisseurs']));
verifier('alias /api.json identique', requete('/api.json')[2] === $c);
verifier('ETag → 304 sans corps', requete('/api/catalogue', ['If-None-Match: ' . $h['etag']])[0] === 304);
verifier('ETag affaibli → 304', requete('/api/catalogue', ['If-None-Match: W/' . $h['etag']])[0] === 304);
verifier('CORS expose l\'ETag', ($h['access-control-allow-origin'] ?? '') === '*'
    && stripos($h['access-control-expose-headers'] ?? '', 'etag') !== false);
verifier('préflight 204', requete('/api/catalogue', [], 'OPTIONS')[0] === 204);
verifier('POST refusé', requete('/api/catalogue', [], 'POST')[0] === 405);

verifier('santé + alias', requete('/api/sante')[2] === '{"ok":true}' && requete('/sante')[0] === 200);
verifier('news : liste JSON', is_array(json_decode(requete('/api/news')[2], true)));

[$s, $h, $c] = requete('/');
verifier('accueil HTML', $s === 200 && str_contains($h['content-type'], 'text/html') && str_contains($c, '418.cloud'));
verifier('accueil : héros seul', str_contains($c, 'class="hero"') && !str_contains($c, 'id="fonctions"'));
verifier('fond servi', requete('/assets/fond.jpg')[0] === 200);
verifier('/docs supprimée', requete('/docs')[0] === 404);
[$s, , $c] = requete('/wiki');
verifier('wiki : sommaire + installation', $s === 200 && str_contains($c, 'wiki-nav') && str_contains($c, 'id="installation"'));
$c = requete('/wiki?revit=1')[2];
verifier('wiki Revit : sans installation', str_contains($c, 'class="wiki revit"') && !str_contains($c, 'id="installation"') && str_contains($c, 'id="export"'));
verifier('version inconnue → page type', str_contains(requete('/news/v9.9.9?theme=sombre')[2], 'Page type'));
verifier('news : mise en page du wiki', str_contains(requete('/news')[2], 'wiki-mise') && str_contains(requete('/news?revit=1')[2], 'class="wiki revit"'));
verifier('/news seul → page type', str_contains(requete('/news')[2], 'Page type'));
foreach (['/news/..%2Fsrc%2Fhttp', '/news/../src/http.php', '/../src/http.php', '/src/http.php'] as $chemin) {
    verifier("rien ne sort : $chemin", !str_contains(requete($chemin)[2], 'function reglage'));
}
verifier('assets servis', requete('/assets/418.css')[0] === 200);
verifier('css : wiki, news et accueil présents', ($css = requete('/assets/418.css')[2]) && str_contains($css, '.wiki-mise') && str_contains($css, '.hero-pied') && str_contains($css, '.revit'));
verifier('inconnu → 404', requete('/nimporte')[0] === 404);

echo $echecs ? "\n$echecs échec(s)\n" : "\ntout passe\n";
exit($echecs ? 1 : 0);
