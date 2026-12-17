<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Premier jet de la documentation de chaque outil et des patch notes depuis
 * la v2.5.0 : un fichier JSON par page dans migrations/donnees/ (format :
 * LISEZMOI.md). Une page dont la clé existe déjà est laissée telle quelle.
 */
final class Version20261217160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Documentation des outils et patch notes v2.5.0 à v2.15.0 (premier jet)';
    }

    public function up(Schema $schema): void
    {
        foreach (glob(__DIR__.'/donnees/*.json') as $fichier) {
            $p = json_decode(file_get_contents($fichier), true, flags: JSON_THROW_ON_ERROR);
            if ($this->connection->fetchOne('SELECT 1 FROM page WHERE cle = ?', [$p['cle']])) {
                continue;
            }
            $this->connection->insert('page', [
                'type' => $p['type'], 'cle' => $p['cle'], 'titre' => $p['titre'], 'publiee' => 1,
                'maj_le' => $p['date'], 'rubrique' => $p['rubrique'], 'ordre' => $p['ordre'],
            ]);
            $id = $this->connection->lastInsertId();
            foreach ($p['sections'] as $i => $s) {
                $this->connection->insert('section', [
                    'page_id' => $id, 'ordre' => $i + 1, 'ancre' => $s['ancre'], 'titre' => $s['titre'],
                    'niveau' => $s['niveau'] ?? 1, 'web_seulement' => (int) ($s['web_seulement'] ?? false),
                    'blocs' => json_encode($s['blocs'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        $cles = array_map(fn ($f) => json_decode(file_get_contents($f), true)['cle'], glob(__DIR__.'/donnees/*.json'));
        $this->connection->executeStatement('DELETE FROM page WHERE cle IN (?)', [$cles], [\Doctrine\DBAL\ArrayParameterType::STRING]);
    }
}
