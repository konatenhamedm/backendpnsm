<?php

namespace App\Mission\Application\Service;

use App\Mission\Domain\Model\VisibiliteMission;
use App\Organisation\Application\Service\PerimetreService;
use App\Security\Domain\Entity\Utilisateur;

class MissionVisibiliteService
{
    public function __construct(private readonly PerimetreService $perimetre)
    {
    }

    public function pour(Utilisateur $utilisateur): VisibiliteMission
    {
        $portee = $this->perimetre->portee($utilisateur);

        return new VisibiliteMission((int) $utilisateur->getId(), $portee->agentId, $portee->uniteIds, $portee->programme);
    }
}
