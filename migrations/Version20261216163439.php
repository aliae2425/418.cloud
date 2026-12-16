<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216163439 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pages (wiki, notes) et leurs sections';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE page (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, type VARCHAR(8) NOT NULL, cle VARCHAR(64) NOT NULL, titre VARCHAR(255) NOT NULL, publiee BOOLEAN NOT NULL, maj_le DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_140AB62041401D17 ON page (cle)');
        $this->addSql('CREATE TABLE section (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, ordre INTEGER NOT NULL, ancre VARCHAR(64) NOT NULL, titre VARCHAR(255) NOT NULL, web_seulement BOOLEAN NOT NULL, blocs CLOB NOT NULL, page_id INTEGER NOT NULL, CONSTRAINT FK_2D737AEFC4663E4 FOREIGN KEY (page_id) REFERENCES page (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2D737AEFC4663E4D3C9D20A ON section (page_id, ancre)');
        $this->addSql('CREATE INDEX IDX_2D737AEFC4663E4 ON section (page_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE page');
        $this->addSql('DROP TABLE section');
    }
}
