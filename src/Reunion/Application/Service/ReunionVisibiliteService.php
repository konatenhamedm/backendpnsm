<?php

namespace App\Reunion\Application\Service;

use App\Organisation\Application\Service\PerimetreService;
use App\Reunion\Domain\Model\VisibiliteReunion;
use App\Security\Domain\Entity\Utilisateur;

class ReunionVisibiliteService
{
    public function __construct(private readonly PerimetreService $perimetre)
    {
    }

    public function pour(Utilisateur $utilisateur): VisibiliteReunion
    {
        $portee = $this->perimetre->portee($utilisateur);

        return new VisibiliteReunion((int) $utilisateur->getId(), $portee->agentId, $portee->uniteIds, $portee->programme);
    }
}
