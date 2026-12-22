<?php

namespace App\Projet\Application\DTO;

use App\Projet\Domain\Enum\StatutJalon;

final readonly class AvancerJalonRequest
{
    public function __construct(public StatutJalon $statut = StatutJalon::EN_COURS)
    {
    }
}
