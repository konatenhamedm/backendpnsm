<?php

namespace App\Presence\Infrastructure\Persistence;

use App\Organisation\Domain\Entity\Agent;
use App\Presence\Domain\Entity\Pointage;
use App\Presence\Domain\Repository\PointageRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pointage>
 */
class PointageRepository extends ServiceEntityRepository implements PointageRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pointage::class);
    }

    public function findOneDuJour(Agent $agent, \DateTimeImmutable $jour): ?Pointage
    {
        return $this->findOneBy(['agent' => $agent, 'jour' => $jour->setTime(0, 0)]);
    }

    public function parAgentLe(\DateTimeImmutable $jour): array
    {
        $resultat = [];
        foreach ($this->findBy(['jour' => $jour->setTime(0, 0)]) as $pointage) {
            $resultat[(int) $pointage->getAgent()->getId()] = $pointage;
        }

        return $resultat;
    }

    public function premierJour(): ?\DateTimeImmutable
    {
        $jour = $this->createQueryBuilder('p')->select('MIN(p.jour)')->getQuery()->getSingleScalarResult();

        return $jour !== null ? new \DateTimeImmutable($jour) : null;
    }

    public function save(Pointage $pointage): void
    {
        $this->getEntityManager()->persist($pointage);
        $this->getEntityManager()->flush();
    }
}
