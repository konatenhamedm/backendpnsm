<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222070819 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE guichet_demande ADD message TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE guichet_demande ADD type_organisation VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE guichet_demande ADD pays VARCHAR(80) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE guichet_demande DROP message');
        $this->addSql('ALTER TABLE guichet_demande DROP type_organisation');
        $this->addSql('ALTER TABLE guichet_demande DROP pays');
    }
}
