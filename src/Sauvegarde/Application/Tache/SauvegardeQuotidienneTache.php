<?php

namespace App\Sauvegarde\Application\Tache;

use App\Planification\Domain\Model\TacheAutomatique;
use App\Sauvegarde\Application\Service\SauvegardeService;

/**
 * Chaque nuit à 2 h (Africa/Abidjan) : base de données et fichiers, puis nettoyage des anciennes sauvegardes.
 */
final class SauvegardeQuotidienneTache implements TacheAutomatique
{
    public function __construct(private readonly SauvegardeService $sauvegardes)
    {
    }

    public function code(): string
    {
        return 'sauvegarde_quotidienne';
    }

    public function libelle(): string
    {
        return 'Sauvegarde quotidienne (base et fichiers)';
    }

    public function frequence(): string
    {
        return '0 2 * * *';
    }

    public function executer(): int
    {
        $this->sauvegardes->sauvegarder();

        return 1;
    }
}
