<?php

namespace App\Annuaire\Infrastructure\Persistence;

use App\Annuaire\Domain\Entity\Organisme;
use App\Annuaire\Domain\Repository\OrganismeRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Organisme>
 */
class OrganismeRepository extends ServiceEntityRepository implements OrganismeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Organisme::class);
    }

    public function getById(int $id): Organisme
    {
        return $this->find($id) ?? throw new NotFoundException('Organisation', $id);
    }

    public function search(?string $terme, ?string $type, bool $actifsSeulement, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('o')->orderBy('o.nom', 'ASC');
        if ($actifsSeulement) {
            $qb->andWhere('o.isActive = true');
        }
        if ($type !== null && $type !== '') {
            $qb->andWhere('o.type = :type')->setParameter('type', $type);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(o.nom) LIKE :t OR LOWER(o.sigle) LIKE :t OR LOWER(o.pointFocal) LIKE :t OR LOWER(o.email) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findOneByNom(string $nom): ?Organisme
    {
        return $this->createQueryBuilder('o')->where('LOWER(o.nom) = :nom')->setParameter('nom', mb_strtolower(trim($nom)))->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    public function save(Organisme $organisme): void
    {
        $this->getEntityManager()->persist($organisme);
        $this->getEntityManager()->flush();
    }
}
