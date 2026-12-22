<?php

namespace App\Accueil\Infrastructure\Persistence;

use App\Accueil\Domain\Entity\Visiteur;
use App\Accueil\Domain\Enum\ReponseVisiteur;
use App\Accueil\Domain\Repository\VisiteurRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Visiteur>
 */
class VisiteurRepository extends ServiceEntityRepository implements VisiteurRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Visiteur::class);
    }

    public function getById(int $id): Visiteur
    {
        return $this->find($id) ?? throw new NotFoundException('Visiteur', $id);
    }

    public function search(string $onglet, ?string $terme, ?\DateTimeImmutable $du, ?\DateTimeImmutable $au, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('v')->innerJoin('v.personneVisee', 'p')->addSelect('p')->orderBy('v.arriveeAt', 'DESC');
        $aujourdhui = new \DateTimeImmutable('today');
        match ($onglet) {
            'jour' => $qb->andWhere('v.arriveeAt >= :jour')->setParameter('jour', $aujourdhui),
            'en_attente' => $qb->andWhere('v.reponse = :attente AND v.departAt IS NULL')->setParameter('attente', ReponseVisiteur::EN_ATTENTE),
            'presents' => $qb->andWhere('v.departAt IS NULL'),
            default => null,
        };
        if ($du !== null) {
            $qb->andWhere('v.arriveeAt >= :du')->setParameter('du', $du);
        }
        if ($au !== null) {
            $qb->andWhere('v.arriveeAt < :au')->setParameter('au', $au->modify('+1 day'));
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(v.nom) LIKE :t OR LOWER(v.organisation) LIKE :t OR LOWER(v.motif) LIKE :t OR LOWER(p.nom) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function duJour(\DateTimeImmutable $jour): array
    {
        return $this->createQueryBuilder('v')->where('v.arriveeAt >= :jour AND v.arriveeAt < :lendemain')
            ->setParameter('jour', $jour->setTime(0, 0))->setParameter('lendemain', $jour->setTime(0, 0)->modify('+1 day'))->getQuery()->getResult();
    }

    public function save(Visiteur $visiteur): void
    {
        $this->getEntityManager()->persist($visiteur);
        $this->getEntityManager()->flush();
    }
}
