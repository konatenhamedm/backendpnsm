<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222112433 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // Périodicité des rapports attendus : les types déjà en base reçoivent le réglage des valeurs initiales.
        foreach (['MENSUEL_POLE' => 'MENSUELLE', 'MENSUEL_DIRECTION' => 'MENSUELLE', 'TRIMESTRIEL' => 'TRIMESTRIELLE', 'ANNUEL' => 'ANNUELLE'] as $code => $periodicite) {
            $this->addSql("UPDATE valeur_referentiel SET meta = (meta::jsonb || '{\"periodicite\": \"$periodicite\"}'::jsonb)::json WHERE referentiel = 'type-rapport' AND code = '$code' AND meta IS NOT NULL");
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE valeur_referentiel SET meta = (meta::jsonb - 'periodicite')::json WHERE referentiel = 'type-rapport' AND meta IS NOT NULL");
    }
}
