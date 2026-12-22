<?php

namespace App\Circuit\Infrastructure\Persistence;

use App\Circuit\Domain\Entity\EtapeCircuit;
use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EtapeCircuit>
 */
class EtapeCircuitRepository extends ServiceEntityRepository implements EtapeCircuitRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EtapeCircuit::class);
    }

    public function findBySujet(string $circuit, int $sujetId): array
    {
        return $this->findBy(['circuit' => $circuit, 'sujetId' => $sujetId], ['id' => 'ASC']);
    }
}
