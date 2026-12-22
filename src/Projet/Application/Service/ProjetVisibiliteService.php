<?php

namespace App\Projet\Application\Service;

use App\Organisation\Application\Service\PerimetreService;
use App\Projet\Domain\Model\VisibiliteProjet;
use App\Security\Domain\Entity\Utilisateur;

class ProjetVisibiliteService
{
    public function __construct(private readonly PerimetreService $perimetre)
    {
    }

    public function pour(Utilisateur $utilisateur): VisibiliteProjet
    {
        $portee = $this->perimetre->portee($utilisateur);

        return new VisibiliteProjet((int) $utilisateur->getId(), $portee->agentId, $portee->uniteIds, $portee->programme);
    }
}
