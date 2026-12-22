<?php

namespace App\Rapport\Application\Tache;

use App\Planification\Domain\Model\TacheAutomatique;
use App\Rapport\Application\Service\RapportsAttendusService;

/** Ouvre chaque jour les rapports périodiques de la dernière période écoulée (sans doublon). */
final class RapportsAttendusTache implements TacheAutomatique
{
    public function __construct(private readonly RapportsAttendusService $attendus)
    {
    }

    public function code(): string
    {
        return 'rapports_attendus';
    }

    public function libelle(): string
    {
        return 'Ouverture des rapports périodiques attendus';
    }

    public function frequence(): string
    {
        return '0 6 * * *';
    }

    public function executer(): int
    {
        return $this->attendus->generer(new \DateTimeImmutable())['crees'];
    }
}
