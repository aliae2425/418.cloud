<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Les emplacements de capture (« 📷 Capture à venir : … » en citation)
 * deviennent une image d'attente animée ; la description passe dans son
 * texte alternatif. Ne touche que les blocs qui en contiennent.
 */
final class Version20261218090000 extends AbstractMigration
{
    private const MOTIF = '#<blockquote><p>📷 <strong>Capture à venir</strong>\s*:\s*(.*?)</p></blockquote>#su';

    public function getDescription(): string
    {
        return 'Emplacements de capture : image d\'attente au lieu d\'une citation';
    }

    public function up(Schema $schema): void
    {
        foreach ($this->connection->fetchAllAssociative("SELECT id, blocs FROM section WHERE blocs LIKE '%Capture à venir%'") as $ligne) {
            $blocs = json_decode($ligne['blocs'], true);
            foreach ($blocs as &$bloc) {
                if (isset($bloc['html'])) {
                    $bloc['html'] = self::convertir($bloc['html']);
                }
            }
            $this->connection->update('section', ['blocs' => json_encode($blocs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], ['id' => $ligne['id']]);
        }
    }

    public static function convertir(string $html): string
    {
        return preg_replace_callback(self::MOTIF, fn ($m) => '<p><img src="/assets/capture-a-venir.svg" alt="'
            .htmlspecialchars('Capture à venir : '.html_entity_decode(strip_tags($m[1])), ENT_QUOTES).'"></p>', $html);
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException();
    }
}
