<?php

namespace App\Accueil\Application\DTO;

use App\Accueil\Domain\Enum\ReponseVisiteur;

final readonly class ReponseVisiteurRequest
{
    public function __construct(public ReponseVisiteur $reponse = ReponseVisiteur::EN_ATTENTE)
    {
    }
}
