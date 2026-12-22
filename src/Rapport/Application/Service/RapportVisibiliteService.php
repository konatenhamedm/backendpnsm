<?php

namespace App\Rapport\Application\Service;

use App\Organisation\Application\Service\PerimetreService;
use App\Rapport\Domain\Model\VisibiliteRapport;
use App\Security\Domain\Entity\Utilisateur;

class RapportVisibiliteService
{
    public function __construct(private readonly PerimetreService $perimetre)
    {
    }

    public function pour(Utilisateur $utilisateur): VisibiliteRapport
    {
        $portee = $this->perimetre->portee($utilisateur);

        return new VisibiliteRapport((int) $utilisateur->getId(), $portee->uniteIds, $portee->programme);
    }
}
