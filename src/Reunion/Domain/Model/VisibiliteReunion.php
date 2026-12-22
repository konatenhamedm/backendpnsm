<?php

namespace App\Reunion\Domain\Model;

/**
 * Réunions visibles : tout le programme, celles des pôles couverts, et toujours celles qu'on organise ou où l'on est convoqué.
 */
final readonly class VisibiliteReunion
{
    /**
     * @param list<int> $uniteIds
     */
    public function __construct(public int $utilisateurId, public ?int $agentId, public array $uniteIds, public bool $programme)
    {
    }
}
