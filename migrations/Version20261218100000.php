<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** « (bêta) » devient l'étiquette `[bêta]`, rendue en pastille (Rendu::ETIQUETTES). */
final class Version20261218100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Contenu : (bêta) → étiquette [bêta]';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE section SET blocs = REPLACE(blocs, '(bêta)', '[bêta]'), titre = REPLACE(titre, '(bêta)', '[bêta]')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE section SET blocs = REPLACE(blocs, '[bêta]', '(bêta)'), titre = REPLACE(titre, '[bêta]', '(bêta)')");
    }
}
