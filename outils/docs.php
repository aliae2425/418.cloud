<?php
/*
 * Rend le README de 418.extension en HTML, une fois pour toutes, au build de
 * l'image : le serveur n'embarque aucune bibliothèque Markdown.
 *
 *     composer install
 *     php outils/docs.php [source] [sortie]
 *
 * source : chemin ou URL du README (défaut : celui de la branche DOCS_REF,
 *          `main` par défaut — la doc de ce qui est LIVRÉ)
 * sortie : défaut contenu/docs.html
 *
 * Les liens relatifs du README (LICENSE, CLAUDE.md, icônes) pointent dans le
 * dépôt de l'extension, pas ici : ils sont réécrits vers GitHub.
 */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use League\CommonMark\GithubFlavoredMarkdownConverter;

$ref = getenv('DOCS_REF') ?: 'main';
$depot = 'aliae2425/418.extension';
$source = $argv[1] ?? "https://raw.githubusercontent.com/$depot/$ref/README.md";
$sortie = $argv[2] ?? __DIR__ . '/../contenu/docs.html';

$markdown = file_get_contents($source);
if ($markdown === false || trim($markdown) === '') {
    fwrite(STDERR, "README illisible : $source\n");
    exit(1);
}
// Un marqueur de conflit commité par erreur s'afficherait tel quel : on
// refuse de publier plutôt que de servir une doc cassée.
if (preg_match('/^(<{7}|>{7}) /m', $markdown)) {
    fwrite(STDERR, "README contient des marqueurs de conflit git : $source\n");
    exit(1);
}

// Le README est à nous : son HTML (logo, badges centrés) passe tel quel.
$html = (string) (new GithubFlavoredMarkdownConverter(['html_input' => 'allow']))
    ->convert($markdown);

// Liens relatifs → GitHub (fichiers) ou raw (images).
$html = preg_replace_callback(
    '/\b(href|src|srcset)="(?!https?:|mailto:|#|\/)([^"]+)"/',
    fn ($m) => sprintf('%s="https://%s/%s/%s"', $m[1],
        $m[1] === 'href' ? "github.com/$depot/blob" : "raw.githubusercontent.com/$depot",
        $ref, $m[2]),
    $html
);

// Ancres sur les <h2>, et le sommaire qui va avec.
$sommaire = [];
$html = preg_replace_callback('#<h2>(.*?)</h2>#s', function ($m) use (&$sommaire) {
    $texte = trim(strip_tags($m[1]));
    // L'algorithme de GitHub : les liens internes du README (« #problème- »)
    // tombent juste. Minuscules, ponctuation retirée, espaces → tirets.
    $id = str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\s_-]/u', '', mb_strtolower($texte)));
    $sommaire[] = sprintf('<li><a href="#%s">%s</a></li>', $id, htmlspecialchars($texte));
    return sprintf('<h2 id="%s">%s</h2>', $id, $m[1]);
}, $html);

file_put_contents($sortie, sprintf(
    "<nav class=\"sommaire carte\"><h2>Sommaire</h2><ul>%s</ul></nav>\n<article class=\"carte\">\n%s</article>\n",
    implode('', $sommaire), $html
));
printf("%s : %d sections, %.1f ko\n", $sortie, count($sommaire), filesize($sortie) / 1024);
