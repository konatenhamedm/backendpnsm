<?php

namespace App\Personnel\Infrastructure\Persistence;

use App\Personnel\Domain\Entity\Stage;
use App\Personnel\Domain\Enum\StatutStage;
use App\Personnel\Domain\Repository\StageRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Stage>
 */
class StageRepository extends ServiceEntityRepository implements StageRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Stage::class);
    }

    public function getById(int $id): Stage
    {
        return $this->find($id) ?? throw new NotFoundException('Stage', $id);
    }

    public function search(?string $terme, ?StatutStage $statut, ?int $uniteId, ?array $uniteIds, ?int $compteId, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('s')->innerJoin('s.unite', 'u')->addSelect('u')->orderBy('s.debut', 'DESC')->addOrderBy('s.id', 'DESC');
        if ($statut !== null) {
            $qb->andWhere('s.statut = :statut')->setParameter('statut', $statut);
        }
        if ($uniteId !== null) {
            $qb->andWhere('IDENTITY(s.unite) = :unite')->setParameter('unite', $uniteId);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(s.nom) LIKE :t OR LOWER(s.prenoms) LIKE :t OR LOWER(s.ecole) LIKE :t OR LOWER(s.theme) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }
        if ($uniteIds !== null) {
            $qb->andWhere('IDENTITY(s.unite) IN (:visibles) OR IDENTITY(s.compte) = :moi')->setParameter('visibles', $uniteIds ?: [0])->setParameter('moi', $compteId ?? 0);
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findATerme(\DateTimeImmutable $jour): array
    {
        return $this->createQueryBuilder('s')->where('s.statut = :cours AND s.fin < :jour')
            ->setParameter('cours', StatutStage::EN_COURS)->setParameter('jour', $jour->setTime(0, 0))->getQuery()->getResult();
    }

    public function save(Stage $stage): void
    {
        $this->getEntityManager()->persist($stage);
        $this->getEntityManager()->flush();
    }
}
