<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222104430 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reunion ADD serie VARCHAR(36) DEFAULT NULL');
        $this->addSql('ALTER TABLE reunion ADD serie_rang INT DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_5B00A482AA3A9334 ON reunion (serie)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX IDX_5B00A482AA3A9334');
        $this->addSql('ALTER TABLE reunion DROP serie');
        $this->addSql('ALTER TABLE reunion DROP serie_rang');
    }
}
