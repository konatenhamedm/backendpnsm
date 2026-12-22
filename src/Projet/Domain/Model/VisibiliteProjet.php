<?php

namespace App\Projet\Domain\Model;

/**
 * Projets visibles : tout le programme, ceux des pôles couverts, et toujours ceux qu'on pilote, dont on fait partie ou qu'on a créés.
 */
final readonly class VisibiliteProjet
{
    /**
     * @param list<int> $uniteIds
     */
    public function __construct(public int $utilisateurId, public ?int $agentId, public array $uniteIds, public bool $programme)
    {
    }
}
