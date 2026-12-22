<?php

namespace App\Parametrage\Infrastructure\Persistence;

use App\Parametrage\Domain\Entity\Parametre;
use App\Parametrage\Domain\Repository\ParametreRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Parametre>
 */
class ParametreRepository extends ServiceEntityRepository implements ParametreRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Parametre::class);
    }

    public function findOneByCle(string $cle): ?Parametre
    {
        return $this->findOneBy(['cle' => $cle]);
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['cle' => 'ASC']);
    }

    public function save(Parametre $parametre): void
    {
        $this->getEntityManager()->persist($parametre);
        $this->getEntityManager()->flush();
    }
}
