<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * La documentation passe à plusieurs pages, rangées par rubrique ; première
 * page : l'installation. Le HTML ci-dessous n'utilise que les balises du
 * filtre `contenu` (config/packages/html_sanitizer.yaml).
 */
final class Version20261217120000 extends AbstractMigration
{
    private const PYREVIT = 'https://github.com/pyrevitlabs/pyRevit/releases/latest';
    private const DEPOT = 'https://github.com/aliae2425/418.extension';

    public function getDescription(): string
    {
        return 'Documentation en plusieurs pages (rubrique, ordre) ; page Installation';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE page ADD COLUMN rubrique VARCHAR(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE page ADD COLUMN ordre INTEGER DEFAULT 0 NOT NULL');
        // L'ancienne page unique : rangée dans Outils, à redécouper depuis l'admin.
        $this->addSql("UPDATE page SET rubrique = 'outils', ordre = 99 WHERE type = 'wiki'");

        $this->addSql(
            "INSERT INTO page (type, cle, titre, publiee, maj_le, rubrique, ordre) VALUES ('wiki', 'installation', 'Installation', 1, :maj, 'demarrer', 1)",
            ['maj' => date('Y-m-d H:i:s')],
        );
        foreach ($this->sections() as $ordre => [$ancre, $titre, $blocs]) {
            $this->addSql(
                "INSERT INTO section (page_id, ordre, ancre, titre, web_seulement, blocs) VALUES ((SELECT id FROM page WHERE cle = 'installation'), :ordre, :ancre, :titre, 0, :blocs)",
                ['ordre' => $ordre + 1, 'ancre' => $ancre, 'titre' => $titre, 'blocs' => json_encode($blocs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM page WHERE cle = 'installation'");
        $this->addSql('ALTER TABLE page DROP COLUMN rubrique');
        $this->addSql('ALTER TABLE page DROP COLUMN ordre');
    }

    /** @return list<array{string, string, list<array<string, string>>}> */
    private function sections(): array
    {
        $t = fn (string $html) => ['type' => 'texte', 'html' => $html];
        $c = fn (string $code) => ['type' => 'code', 'code' => $code];

        return [
            ['avant', 'Avant de commencer', [
                $t('<p>418 n\'est pas un plugin autonome : c\'est une <strong>extension de pyRevit</strong>, le programme qui construit le ruban. Il en faut donc deux, dans cet ordre : pyRevit, puis 418.</p>'
                    .'<table><thead><tr><th>Il faut</th><th>Version</th></tr></thead><tbody>'
                    .'<tr><td>Revit</td><td>2026 ou plus récent</td></tr>'
                    .'<tr><td>Windows</td><td>pyRevit n\'existe pas ailleurs</td></tr>'
                    .'<tr><td>pyRevit</td><td>la dernière version</td></tr>'
                    .'</tbody></table>'
                    .'<p>Deux façons d\'installer 418 : <a href="#automatique">en une commande</a>, qui fait aussi les mises à jour, ou <a href="#manuelle">à la main</a>, sans ligne de commande (cinq minutes).</p>'),
            ]],
            ['pyrevit', '1. Installer pyRevit', [
                $t('<ol>'
                    .'<li><strong>Fermez Revit.</strong> L\'installateur de pyRevit ne peut pas travailler pendant que Revit tourne.</li>'
                    .'<li>Sur la <a href="'.self::PYREVIT.'">page des versions de pyRevit</a>, téléchargez le fichier <code>pyRevit_&lt;version&gt;_signed.exe</code> (le premier de la liste <em>Assets</em>).</li>'
                    .'<li>Lancez-le et gardez les choix par défaut.</li>'
                    .'</ol>'
                    .'<blockquote><p><strong>Pour vérifier :</strong> ouvrez Revit, un onglet <strong>pyRevit</strong> est apparu dans le ruban. S\'il n\'est pas là, l\'installation a échoué : inutile de continuer, rien de la suite ne s\'affichera.</p></blockquote>'),
            ]],
            ['automatique', '2. Installer 418 en une commande', [
                $t('<p>pyRevit est livré avec un utilitaire en ligne de commande, <code>pyrevit</code>, qui installe une extension et la tient à jour. Dans un terminal (PowerShell ou <code>cmd</code>) :</p>'),
                $c('pyrevit extend ui 418 '.self::DEPOT.'.git'),
                $t('<p>Le dossier <code>418.extension</code> est créé dans <code>%APPDATA%\\pyRevit\\Extensions</code>. Passez à l\'étape <a href="#verifier">3. Vérifier</a>.</p>'),
            ]],
            ['manuelle', 'Ou : installer 418 à la main', [
                $t('<ol>'
                    .'<li>Sur <a href="'.self::DEPOT.'">la page du dépôt</a>, bouton vert <strong>Code</strong>, puis <strong>Download ZIP</strong>.</li>'
                    .'<li>Clic droit sur <code>418.extension-main.zip</code>, <strong>Extraire tout…</strong>, puis <strong>Extraire</strong>.</li>'
                    .'<li><strong>Renommez le dossier en <code>418.extension</code></strong>, exactement, sans le <code>-main</code> : pyRevit ignore tout dossier qui ne finit pas par <code>.extension</code>.</li>'
                    .'<li>Tapez <code>Windows + R</code>, collez la ligne ci-dessous, puis <code>Entrée</code>. Si le dossier <code>Extensions</code> n\'existe pas, créez-le, avec la majuscule.</li>'
                    .'</ol>'),
                $c('%APPDATA%\\pyRevit\\Extensions'),
                $t('<ol start="5"><li>Déplacez <code>418.extension</code> dans ce dossier. Au bout du chemin, vous devez avoir exactement ceci :</li></ol>'),
                $c("%APPDATA%\\pyRevit\\Extensions\\\n└── 418.extension\\\n    ├── 418.tab\\\n    ├── lib\\\n    └── README.md"),
                $t('<blockquote><p><strong>Le piège classique :</strong> un dossier de trop, parce que la décompression a créé une enveloppe (<code>418.extension\\418.extension-main\\418.tab</code>). Si <code>418.tab</code> n\'est pas directement sous <code>418.extension</code>, remontez son contenu d\'un cran et supprimez l\'enveloppe.</p></blockquote>'),
            ]],
            ['verifier', '3. Vérifier', [
                $t('<p>Ouvrez Revit, onglet <strong>pyRevit</strong>, bouton <strong>Reload</strong> (ou <code>Ctrl+F5</code>). L\'onglet <strong>418</strong> apparaît dans le ruban : c\'est fini.</p>'
                    .'<p>Le premier bouton de l\'onglet, <strong>418</strong>, ouvre la fenêtre « À propos » : la version installée, les nouveautés et cette documentation.</p>'),
            ]],
            ['mettre-a-jour', 'Mettre à jour', [
                $t('<p><strong>Installé en une commande :</strong> dans un terminal, puis <strong>Reload</strong> dans Revit.</p>'),
                $c('pyrevit extensions update 418'),
                $t('<p><strong>Installé à la main :</strong> supprimez l\'ancien dossier <code>418.extension</code>, puis refaites les étapes de l\'<a href="#manuelle">installation à la main</a>.</p>'
                    .'<p>Après chaque mise à jour, une fenêtre présente les nouveautés de la version, une seule fois.</p>'),
            ]],
            ['variantes', 'Variantes et désinstallation', [
                $t('<table><thead><tr><th>Besoin</th><th>Commande</th></tr></thead><tbody>'
                    .'<tr><td>Installer ailleurs que dans le dossier par défaut</td><td><code>pyrevit extend ui 418 &lt;url&gt; --dest="D:\\pyRevit"</code></td></tr>'
                    .'<tr><td>Déclarer ce dossier à pyRevit</td><td><code>pyrevit extensions paths add "D:\\pyRevit"</code></td></tr>'
                    .'<tr><td>Tout mettre à jour d\'un coup</td><td><code>pyrevit extensions update --all</code></td></tr>'
                    .'<tr><td>Désinstaller</td><td><code>pyrevit extensions delete 418</code></td></tr>'
                    .'</tbody></table>'),
            ]],
            ['probleme', 'Rien n\'apparaît ?', [
                $t('<ul>'
                    .'<li><strong>Pas d\'onglet pyRevit</strong> : pyRevit n\'est pas installé ; reprenez l\'<a href="#pyrevit">étape 1</a>, Revit fermé.</li>'
                    .'<li><strong>Pas d\'onglet 418</strong> : le dossier doit s\'appeler exactement <code>418.extension</code>, être dans <code>%APPDATA%\\pyRevit\\Extensions</code>, et contenir directement <code>418.tab</code>. Puis <strong>Reload</strong>.</li>'
                    .'<li><strong>Des boutons restent grisés</strong> : 418 demande Revit 2026 ou plus récent.</li>'
                    .'<li><strong>Autre chose</strong> : <a href="'.self::DEPOT.'/issues/new">ouvrez une issue</a> en décrivant ce que vous voyez.</li>'
                    .'</ul>'),
            ]],
        ];
    }
}
