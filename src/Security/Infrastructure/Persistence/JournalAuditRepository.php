<?php

namespace App\Security\Infrastructure\Persistence;

use App\Security\Domain\Entity\JournalAudit;
use App\Security\Domain\Repository\JournalAuditRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JournalAudit>
 */
class JournalAuditRepository extends ServiceEntityRepository implements JournalAuditRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JournalAudit::class);
    }

    public function search(?string $terme, ?string $utilisateur, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('j')->orderBy('j.survenuAt', 'DESC')->addOrderBy('j.id', 'DESC');

        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(j.action) LIKE :t OR LOWER(j.objetRef) LIKE :t OR LOWER(j.utilisateur) LIKE :t')
                ->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }
        if ($utilisateur !== null && $utilisateur !== '') {
            $qb->andWhere('j.utilisateur = :u')->setParameter('u', $utilisateur);
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function save(JournalAudit $ligne): void
    {
        $this->getEntityManager()->persist($ligne);
        $this->getEntityManager()->flush();
    }
}
