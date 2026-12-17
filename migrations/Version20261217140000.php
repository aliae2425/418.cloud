<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Le niveau d'une section (Titre 1, 2, 3), pour classer le sommaire. */
final class Version20261217140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Section : niveau de titre';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE section ADD COLUMN niveau INTEGER DEFAULT 1 NOT NULL');
        // Installation : l'installation à la main est une variante de l'étape 2,
        // les variantes de commande complètent la mise à jour.
        $this->addSql("UPDATE section SET niveau = 2 WHERE ancre IN ('manuelle', 'variantes') AND page_id = (SELECT id FROM page WHERE cle = 'installation')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE section DROP COLUMN niveau');
    }
}
