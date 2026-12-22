<?php

namespace App\Rapport\Domain\Model;

/**
 * Rapports visibles : tout le programme, ceux des pôles couverts, et toujours les siens.
 */
final readonly class VisibiliteRapport
{
    /**
     * @param list<int> $uniteIds
     */
    public function __construct(public int $utilisateurId, public array $uniteIds, public bool $programme)
    {
    }
}
