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

// Étape 2 : l'API de contenu, d'abord sur la base telle que la posent les migrations.
$sommaire = array_column(json_decode(requete("$site/api/wiki?format=1")[2], true)['pages'], 'rubrique', 'cle');
verifier('base neuve : la doc des migrations, Installation en tête', array_key_first($sommaire) === 'installation' && count($sommaire) >= 14 && $sommaire['openarchi'] === 'beta');
[$s, , $c] = requete("$site/wiki/installation");
verifier('base neuve : /wiki/installation', $s === 200 && str_contains($c, 'id="automatique"') && str_contains($c, 'pyrevit extend ui 418'));
verifier('sommaire : Titre 2 décalé, rendu en h3', str_contains($c, 'class="niveau-2" href="#manuelle"') && str_contains($c, '<h3>Ou : installer 418 à la main</h3>'));
$versions = json_decode(requete("$site/api/news?format=1")[2], true)['versions'];
verifier('base neuve : les notes v2.5.0 à v2.15.0, la plus récente en tête', $versions[0] === 'v2.15.0' && end($versions) === 'v2.5.0');

(new PDO('sqlite:'.$base))->exec(file_get_contents("$racine/tests/donnees.sql"));

[$s, $h, $c] = requete("$site/api/wiki");
verifier('format absent → 400', $s === 400 && isset(json_decode($c, true)['erreur']));
verifier('format 2 → 400', requete("$site/api/wiki?format=2")[0] === 400);
verifier('sommaire : ordre de lecture, sans brouillon', array_column(json_decode(requete("$site/api/wiki?format=1")[2], true)['pages'], 'cle') === ['premiers-pas', 'export']);
verifier('page de doc brouillon → 404', requete("$site/api/wiki/brouillon?format=1")[0] === 404);
[$s, $h, $c] = requete("$site/api/wiki/export?format=1");
$wiki = json_decode($c, true);
verifier('page de doc 200, format 1', $s === 200 && $wiki['format'] === 1 && $wiki['cle'] === 'export');
verifier('wiki : sans la section web seulement', array_column($wiki['sections'], 'ancre') === ['export']);
$html = $wiki['sections'][0]['html'];
verifier('image en URL absolue', str_contains($html, 'src="http://127.0.0.1:8495/medias/x.png"'));
verifier('lien interne absolu', str_contains($html, 'href="http://127.0.0.1:8495/wiki#nommage"'));
verifier('ancre relative', str_contains($html, 'href="#export"'));
verifier('bloc code échappé', str_contains($html, '&lt;script&gt;') && !str_contains($html, '<script>'));
verifier('bloc inconnu ignoré', substr_count($html, '<p>') === 2);
verifier('API : CORS et ETag', ($h['access-control-allow-origin'] ?? '') === '*' && isset($h['etag']));
verifier('API : ETag → 304', requete("$site/api/wiki/export?format=1", ['If-None-Match: '.$h['etag']])[0] === 304);
verifier('API : revalidation à chaque requête', str_contains($h['cache-control'] ?? '', 'no-cache'));
verifier('versions triées, sans brouillon', json_decode(requete("$site/api/news?format=1")[2], true)['versions'] === ['v2.10.0', 'v2.9.0']);
verifier('note 200', json_decode(requete("$site/api/news/v2.10.0?format=1")[2], true)['titre'] === 'Nouveautés v2.10.0');
verifier('note brouillon → 404', requete("$site/api/news/v2.11.0?format=1")[0] === 404);
verifier('note inconnue → 404', requete("$site/api/news/v9.9.9?format=1")[0] === 404);
verifier('une page de doc n\'est pas une note', requete("$site/api/news/export?format=1")[0] === 404);

// Étape 3 : le site HTML.
[$s, $h, $c] = requete("$site/extension?version=2.16.0&theme=sombre");
verifier('/extension : la fenêtre À propos, nouveau design', $s === 200 && str_contains($h['content-type'] ?? '', 'text/html') && str_contains($c, 'class="mq-ext"') && str_contains($c, 'Version 2.16.0 installée'));
verifier('/extension : nouveautés de la version, ouvrir dans le navigateur', str_contains($c, 'href="/news/v2.16.0"') && str_contains($c, 'class="mq-navigateur"'));
verifier('/extension : le titre est 418, la phrase en chapeau', str_contains($c, '<h1 class="marque">418</h1>') && str_contains($c, '<p class="mq-chapeau">Ce qu\'un architecte'));
verifier('fenêtre Revit : le logo des autres pages ramène à /extension', str_contains(requete("$site/wiki")[2], 'class="mq-logo mq-logo--revit" href="/extension"'));
verifier('/extension : version invalide ignorée', !str_contains(requete("$site/extension?version=%3Cb%3E")[2], 'installée'));
verifier('/?version= : la même page (extensions jusqu’à la 2.15)', str_contains(requete("$site/?version=2.16.0")[2], 'Version 2.16.0 installée'));
verifier('accueil : theme.js avant la CSS', strpos($c, 'theme.js') < strpos($c, 'site.css'));
[$s, , $c] = requete("$site/");
verifier('accueil navigateur : site', $s === 200 && str_contains($c, 'class="mq nuit"') && str_contains($c, 'id="installer"') && str_contains($c, 'id="fonctions"'));
verifier('accueil : annonce de la dernière note, sans brouillon', str_contains($c, 'Nouveautés v2.10.0') && !str_contains($c, 'v2.11.0'));
verifier('accueil : bien démarrer → sections de la doc', str_contains($c, 'id="demarrer"') && str_contains($c, 'href="/wiki/export"'));
verifier('accueil : meta description', str_contains($c, '<meta name="description"'));
verifier('pages : pas de CORS', !isset($h['access-control-allow-origin']));
[$s, , $c] = requete("$site/wiki");
verifier('doc : index par rubrique, sans brouillon', $s === 200 && strpos($c, 'Démarrer') < strpos($c, 'Outils') && str_contains($c, 'href="/wiki/export"') && !str_contains($c, '/wiki/brouillon'));
verifier('wiki/ sans redirection', requete("$site/wiki/")[0] === 200);
[$s, , $c] = requete("$site/wiki/export");
verifier('doc : page, nav, sur cette page', $s === 200 && str_contains($c, 'mq-page-nav') && str_contains($c, 'mq-page-toc') && str_contains($c, 'id="export"'));
verifier('doc : section web seulement présente', str_contains($c, 'id="installation"'));
verifier('doc : liens restés relatifs', str_contains($c, 'src="/medias/x.png"'));
verifier('doc : précédente dans l\'ordre de lecture', str_contains($c, '← Précédent') && str_contains($c, 'href="/wiki/premiers-pas"') && !str_contains($c, 'Suivant →'));
verifier('doc : brouillon → 404', requete("$site/wiki/brouillon")[0] === 404);
[, , $c] = requete("$site/wiki/premiers-pas");
verifier('étiquettes : pastille dans le titre, le texte et le sommaire', str_contains($c, '<h2>Bienvenue <span class="pastille pastille--attente">Bêta</span></h2>')
    && str_contains($c, 'Bonjour <span class="pastille pastille--ok">Release</span>.') && substr_count($c, 'pastille--attente">Bêta') === 2);
verifier('étiquettes : pas dans un bloc de code', str_contains($c, '<code>[bêta]</code>'));
[$s, , $c] = requete("$site/news/");
verifier('news/ : la plus récente', $s === 200 && str_contains($c, 'Nouveautés v2.10.0') && !str_contains($c, 'v2.11.0'));
verifier('news : par mois, sections sous la note, version précédente', str_contains($c, '>Décembre 2026<') && str_contains($c, 'href="#nouveau"') && str_contains($c, '← Version précédente') && !str_contains($c, 'Version suivante →'));
verifier('news sans barre', requete("$site/news")[0] === 200);
[$s, , $c] = requete("$site/news/v9.9.9?theme=clair");
verifier('version inconnue → 200 pas encore de note', $s === 200 && str_contains($c, 'Pas encore de note'));
verifier('CSS servie', requete("$site/assets/418.css")[0] === 200 && requete("$site/assets/site.css")[0] === 200);
[$s, $h] = requete("$site/nimporte/ou");
verifier('inconnu → 404 HTML', $s === 404 && str_contains($h['content-type'] ?? '', 'text/html'));

// Étape 4 : l'administration, vue de l'extérieur (le reste : tests/noyau.php).
[$s, $h] = requete("$site/admin");
verifier('admin → connexion', in_array($s, [301, 302], true) && str_ends_with($h['location'] ?? '', '/login'));
verifier('admin : privé, sans CORS', str_contains($h['cache-control'] ?? '', 'no-store') && !isset($h['access-control-allow-origin']));
[$s, $h, $c] = requete("$site/login");
verifier('connexion : formulaire, étape 1 sur 2', $s === 200 && str_contains($c, 'name="_password"') && str_contains($c, 'class="etapes"'));
verifier('connexion : privé, sans CORS', str_contains($h['cache-control'] ?? '', 'private') && str_contains($h['cache-control'] ?? '', 'no-store') && !isset($h['access-control-allow-origin']));
[$s, $h] = requete("$site/admin/medias", [], 'POST');
verifier("envoi d'image sans session → connexion", in_array($s, [301, 302], true) && str_ends_with($h['location'] ?? '', '/login'));
verifier('code TOTP sans mot de passe → refusé', requete("$site/2fa")[0] !== 200);
verifier('TinyMCE servi', requete("$site/assets/vendor/tinymce/tinymce.min.js")[0] === 200);

verifier('maquette retirée', requete("$site/maquette")[0] === 404);

echo $echecs ? "\n$echecs échec(s)\n" : "\ntout passe\n";
@unlink($base);
exit($echecs ? 1 : 0);
