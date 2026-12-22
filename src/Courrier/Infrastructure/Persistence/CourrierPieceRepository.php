<?php

namespace App\Courrier\Infrastructure\Persistence;

use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Entity\CourrierPiece;
use App\Courrier\Domain\Repository\CourrierPieceRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CourrierPiece>
 */
class CourrierPieceRepository extends ServiceEntityRepository implements CourrierPieceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CourrierPiece::class);
    }

    public function getById(int $id): CourrierPiece
    {
        return $this->find($id) ?? throw new NotFoundException('Pièce du courrier', $id);
    }

    public function duCourrier(Courrier $courrier): array
    {
        return $this->findBy(['courrier' => $courrier], ['id' => 'ASC']);
    }

    public function derniereVersion(Courrier $courrier, string $libelle): int
    {
        return (int) $this->createQueryBuilder('p')->select('MAX(p.version)')
            ->andWhere('p.courrier = :c')->andWhere('LOWER(p.libelle) = LOWER(:l)')
            ->setParameter('c', $courrier)->setParameter('l', $libelle)->getQuery()->getSingleScalarResult();
    }

    public function save(CourrierPiece $piece): void
    {
        $this->getEntityManager()->persist($piece);
        $this->getEntityManager()->flush();
    }
}
