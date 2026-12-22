<?php

namespace App\Guichet\Infrastructure\Persistence;

use App\Guichet\Domain\Entity\Demande;
use App\Guichet\Domain\Enum\StatutDemande;
use App\Guichet\Domain\Repository\DemandeRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Demande>
 */
class DemandeRepository extends ServiceEntityRepository implements DemandeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Demande::class);
    }

    public function getById(int $id): Demande
    {
        return $this->find($id) ?? throw new NotFoundException('Demande', $id);
    }

    public function findOneByReference(string $reference): ?Demande
    {
        return $this->findOneBy(['reference' => $reference]);
    }

    public function search(?string $statut, ?string $type, ?string $qualification, bool $aQualifier, bool $messageNonLu, ?\DateTimeImmutable $recuesAvant, ?string $terme, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('d')->orderBy('d.createdAt', 'DESC');
        if ($statut !== null) {
            $qb->andWhere('d.statut = :statut')->setParameter('statut', StatutDemande::from($statut));
        }
        if ($type !== null) {
            $qb->andWhere('d.type = :type')->setParameter('type', $type);
        }
        if ($qualification !== null) {
            $qb->andWhere('d.qualification = :q')->setParameter('q', $qualification);
        }
        if ($aQualifier) {
            $qb->andWhere('d.qualification IS NULL AND d.statut <> :close')->setParameter('close', StatutDemande::CLOTUREE);
        }
        if ($messageNonLu) {
            $qb->andWhere('d.messageNonLu = true');
        }
        if ($recuesAvant !== null) {
            $qb->andWhere('d.statut = :recue AND d.createdAt < :avant')->setParameter('recue', StatutDemande::RECUE)->setParameter('avant', $recuesAvant);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(d.reference) LIKE :t OR LOWER(d.nom) LIKE :t OR LOWER(d.objet) LIKE :t OR LOWER(d.email) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function save(Demande $demande): void
    {
        $this->getEntityManager()->persist($demande);
        $this->getEntityManager()->flush();
    }
}
