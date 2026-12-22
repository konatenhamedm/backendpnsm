<?php

namespace App\Guichet\Infrastructure\Persistence;

use App\Guichet\Domain\Entity\Demande;
use App\Guichet\Domain\Entity\Echange;
use App\Guichet\Domain\Enum\AuteurEchange;
use App\Guichet\Domain\Repository\EchangeRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Echange>
 */
class EchangeRepository extends ServiceEntityRepository implements EchangeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Echange::class);
    }

    public function findByDemande(Demande $demande): array
    {
        return $this->findBy(['demande' => $demande], ['createdAt' => 'ASC', 'id' => 'ASC']);
    }

    public function compterPublicsSansReponse(Demande $demande): int
    {
        $dernier = $this->createQueryBuilder('e')->select('MAX(e.id)')->where('e.demande = :d AND e.auteur = :agent')
            ->setParameter('d', $demande)->setParameter('agent', AuteurEchange::AGENT)->getQuery()->getSingleScalarResult();

        return (int) $this->createQueryBuilder('e')->select('COUNT(e.id)')->where('e.demande = :d AND e.auteur = :public AND e.id > :dernier')
            ->setParameter('d', $demande)->setParameter('public', AuteurEchange::PUBLIC)->setParameter('dernier', (int) $dernier)->getQuery()->getSingleScalarResult();
    }

    public function save(Echange $echange): void
    {
        $this->getEntityManager()->persist($echange);
        $this->getEntityManager()->flush();
    }
}
