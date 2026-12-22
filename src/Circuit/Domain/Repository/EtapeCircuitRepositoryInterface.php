<?php

namespace App\Circuit\Domain\Repository;

use App\Circuit\Domain\Entity\EtapeCircuit;

interface EtapeCircuitRepositoryInterface
{
    /**
     * @return list<EtapeCircuit> du plus ancien au plus récent
     */
    public function findBySujet(string $circuit, int $sujetId): array;
}
