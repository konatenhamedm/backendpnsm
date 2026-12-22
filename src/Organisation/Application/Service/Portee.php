<?php

namespace App\Organisation\Application\Service;

/**
 * Étendue des dossiers qu'un compte peut voir : tout le programme, certaines unités,
 * et toujours son propre dossier agent.
 */
final readonly class Portee
{
    /**
     * @param list<int> $uniteIds unités couvertes (rôles de pôle, délégations comprises)
     */
    public function __construct(public bool $programme, public array $uniteIds, public ?int $agentId)
    {
    }

    public function couvreUnite(?int $uniteId): bool
    {
        return $this->programme || ($uniteId !== null && \in_array($uniteId, $this->uniteIds, true));
    }
}
