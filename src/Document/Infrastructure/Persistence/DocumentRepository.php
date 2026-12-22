<?php

namespace App\Document\Infrastructure\Persistence;

use App\Document\Domain\Entity\Document;
use App\Document\Domain\Enum\AccesDocument;
use App\Document\Domain\Repository\DocumentRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Document>
 */
class DocumentRepository extends ServiceEntityRepository implements DocumentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    public function getById(int $id): Document
    {
        return $this->find($id) ?? throw new NotFoundException('Document', $id);
    }

    public function search(bool $modeles, ?string $categorie, ?string $terme, ?array $uniteIds, bool $direction, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('d')->where('d.isActive = true AND d.modele = :modele')->setParameter('modele', $modeles)->orderBy('d.titre', 'ASC');
        if ($categorie !== null && $categorie !== '') {
            $qb->andWhere('d.categorie = :categorie')->setParameter('categorie', $categorie);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(d.titre) LIKE :t OR LOWER(d.description) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }
        if ($uniteIds !== null) {
            $qb->andWhere('d.acces = :tous OR (d.acces = :pole AND IDENTITY(d.unite) IN (:unites)) OR (d.acces = :direction AND :voitDirection = true)')
                ->setParameter('tous', AccesDocument::TOUS)->setParameter('pole', AccesDocument::POLE)->setParameter('direction', AccesDocument::DIRECTION)
                ->setParameter('unites', $uniteIds ?: [0])->setParameter('voitDirection', $direction);
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function save(Document $document): void
    {
        $this->getEntityManager()->persist($document);
        $this->getEntityManager()->flush();
    }
}
