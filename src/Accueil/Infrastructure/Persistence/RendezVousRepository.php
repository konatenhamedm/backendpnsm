<?php

namespace App\Accueil\Infrastructure\Persistence;

use App\Accueil\Domain\Entity\RendezVous;
use App\Accueil\Domain\Enum\StatutRendezVous;
use App\Accueil\Domain\Repository\RendezVousRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RendezVous>
 */
class RendezVousRepository extends ServiceEntityRepository implements RendezVousRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    public function getById(int $id): RendezVous
    {
        return $this->find($id) ?? throw new NotFoundException('Rendez-vous', $id);
    }

    public function entre(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?array $agentIds): array
    {
        $qb = $this->createQueryBuilder('r')->where('r.statut NOT IN (:clos) AND r.finAt > :debut AND r.debutAt < :fin')
            ->setParameter('clos', [StatutRendezVous::ANNULE, StatutRendezVous::NON_HONORE])->setParameter('debut', $debut)->setParameter('fin', $fin)->orderBy('r.debutAt', 'ASC');
        if ($agentIds !== null) {
            $qb->andWhere('IDENTITY(r.agent) IN (:agents)')->setParameter('agents', $agentIds ?: [0]);
        }

        return $qb->getQuery()->getResult();
    }

    public function demandes(): array
    {
        return $this->createQueryBuilder('r')->where('r.statut = :demande')->setParameter('demande', StatutRendezVous::DEMANDE)->orderBy('r.debutAt', 'ASC')->getQuery()->getResult();
    }

    public function save(RendezVous $rendezVous): void
    {
        $this->getEntityManager()->persist($rendezVous);
        $this->getEntityManager()->flush();
    }
}
