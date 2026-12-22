<?php

namespace App\Reunion\Application\DTO;

use App\Reunion\Domain\Enum\StatutDecision;

final readonly class AvancerDecisionRequest
{
    public function __construct(public StatutDecision $statut = StatutDecision::EN_COURS)
    {
    }
}
