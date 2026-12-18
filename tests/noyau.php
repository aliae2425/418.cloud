<?php
/*
 * Ce qui se teste sans serveur : le filtre HTML, l'ancre figée, les médias
 * et la limite TOTP, sur le noyau Symfony en environnement de test.
 *
 *     php tests/noyau.php
 */
declare(strict_types=1);

use App\Entity\Section;
use App\Form\BlocsTransformer;
use App\Kernel;
use App\Security\EchecTotp;
use App\Service\Medias;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

require dirname(__DIR__).'/vendor/autoload.php';
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
$noyau = new Kernel('test', true);
$noyau->boot();
$services = $noyau->getContainer()->get('test.service_container');

$echecs = 0;
function verifier(string $nom, bool $ok): void
{
    global $echecs;
    echo ($ok ? 'ok    ' : 'ECHEC ').$nom."\n";
    $echecs += $ok ? 0 : 1;
}
function leve(callable $f, int $statut = 0): bool
{
    try {
        $f();
    } catch (HttpException $e) {
        return $statut === 0 || $e->getStatusCode() === $statut;
    } catch (Throwable) {
        return $statut === 0;
    }

    return false;
}

// Le filtre HTML, tel que l'admin l'applique (BlocsTransformer).
$filtre = fn (string $html) => $services->get(BlocsTransformer::class)->reverseTransform([['type' => 'texte', 'html' => $html]])[0]['html'];
foreach ([
    '<script>alert(1)</script>' => 'script',
    '<img src=x onerror=alert(1)>' => 'onerror',
    '<p style="color:red">x</p>' => 'style',
    '<a href="javascript:alert(1)">x</a>' => 'javascript:',
    '<iframe src="https://exemple.fr"></iframe>' => 'iframe',
    '<img src="https://exemple.fr/x.png">' => 'exemple.fr',
    '<img src="/assets/fond.jpg">' => 'fond.jpg',
] as $html => $interdit) {
    verifier("filtre : retire $interdit", !str_contains($filtre($html), $interdit));
}
// Le filtre normalise le HTML (<tbody> ajouté, <img … />) : on vérifie ce qui compte.
foreach ([
    '<table><tr><td colspan="2">x</td></tr></table>' => '<td colspan="2">x</td>',
    '<h3>Titre</h3>' => '<h3>Titre</h3>',
    '<a href="/wiki#export">lien</a>' => '<a href="/wiki#export">lien</a>',
    '<a href="#export">ancre</a>' => '<a href="#export">ancre</a>',
    '<a href="https://github.com/aliae2425">gh</a>' => '<a href="https://github.com/aliae2425">gh</a>',
    '<img src="/medias/x.png" alt="x">' => 'src="/medias/x.png"',
    '<img src="/assets/capture-a-venir.svg" alt="x">' => 'src="/assets/capture-a-venir.svg"',
] as $html => $garde) {
    verifier("filtre : garde $html", str_contains($filtre($html), $garde));
}
$blocs = $services->get(BlocsTransformer::class)->reverseTransform([['type' => 'code', 'html' => '<p>x</p>', 'code' => 'a < b']]);
verifier('bloc code : seul le code est gardé', $blocs === [['type' => 'code', 'code' => 'a < b']]);

// L'ancre ne change plus une fois la section enregistrée.
$section = (new Section())->setAncre('export');
(new ReflectionProperty(Section::class, 'id'))->setValue($section, 1);
verifier('ancre figée après enregistrement', leve(fn () => $section->setAncre('autre')));
verifier('même ancre acceptée', !leve(fn () => $section->setAncre('export')));

// Les médias : 413, 415, nom par empreinte.
$dossier = sys_get_temp_dir().'/418medias'.getmypid();
$medias = new Medias($dossier);
$fichier = function (string $contenu, string $nom) {
    $chemin = tempnam(sys_get_temp_dir(), '418');
    file_put_contents($chemin, $contenu);

    return new UploadedFile($chemin, $nom, null, null, true);
};
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
verifier('média : PNG enregistré', $medias->enregistrer($fichier($png, 'a.png')) === '/medias/'.hash('sha256', $png).'.png');
verifier('média : le nom envoyé est ignoré', is_file("$dossier/".hash('sha256', $png).'.png'));
verifier('média : GIF → 415', leve(fn () => $medias->enregistrer($fichier('GIF89a'.str_repeat("\0", 20), 'a.gif')), 415));
verifier('média : SVG → 415', leve(fn () => $medias->enregistrer($fichier('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'a.png')), 415));
verifier('média : plus de 5 Mo → 413', leve(fn () => $medias->enregistrer($fichier($png.str_repeat('0', Medias::TAILLE_MAX), 'gros.png')), 413));
verifier('média : rien → 413', leve(fn () => $medias->enregistrer(null), 413));

// La limite TOTP : 4 codes faux renvoient au code, le 5ᵉ déconnecte.
$limiteur = new RateLimiterFactory(['id' => 'totp', 'policy' => 'fixed_window', 'limit' => 5, 'interval' => '15 minutes'], new InMemoryStorage());
$echec = new EchecTotp($limiteur);
$requete = Request::create('/2fa_check', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']);
$requete->setSession(new Session(new MockArraySessionStorage()));
$cibles = [];
for ($i = 0; $i < 5; $i++) {
    $cibles[] = $echec->onAuthenticationFailure($requete, new BadCredentialsException())->headers->get('Location');
}
verifier('TOTP : 4 échecs → retour au code', array_slice($cibles, 0, 4) === array_fill(0, 4, '/2fa'));
verifier('TOTP : 5ᵉ échec → connexion', $cibles[4] === '/login');
verifier('TOTP : message affiché', $requete->getSession()->getFlashBag()->peek('erreur') === [EchecTotp::MESSAGE]);
verifier('TOTP : IP bloquée ensuite', $limiteur->create('203.0.113.7')->consume(0)->getRemainingTokens() === 0);
verifier('TOTP : autre IP libre', $limiteur->create('198.51.100.1')->consume(0)->getRemainingTokens() === 5);

echo $echecs ? "\n$echecs échec(s)\n" : "\ntout passe\n";
exit($echecs ? 1 : 0);
