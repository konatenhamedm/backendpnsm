<?php

namespace App\Mission\Domain\Model;

/**
 * Missions visibles : tout le programme, celles des pôles couverts, et toujours celles dont on fait partie.
 */
final readonly class VisibiliteMission
{
    /**
     * @param list<int> $uniteIds
     */
    public function __construct(public int $utilisateurId, public ?int $agentId, public array $uniteIds, public bool $programme)
    {
    }
}
