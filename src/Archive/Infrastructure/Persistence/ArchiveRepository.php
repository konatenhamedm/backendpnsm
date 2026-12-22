<?php

namespace App\Archive\Infrastructure\Persistence;

use App\Archive\Domain\Entity\Archive;
use App\Archive\Domain\Entity\Rubrique;
use App\Archive\Domain\Enum\AccesArchive;
use App\Archive\Domain\Enum\StatutArchive;
use App\Archive\Domain\Enum\TypeDossier;
use App\Archive\Domain\Repository\ArchiveRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Archive>
 */
class ArchiveRepository extends ServiceEntityRepository implements ArchiveRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Archive::class);
    }

    public function getById(int $id): Archive
    {
        return $this->find($id) ?? throw new NotFoundException('Archive', $id);
    }

    public function search(?string $terme, ?StatutArchive $statut, ?TypeDossier $type, ?AccesArchive $acces, ?int $rubriqueId, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('a')->orderBy('a.id', 'DESC');
        foreach (['statut' => $statut, 'typeDossier' => $type, 'acces' => $acces] as $champ => $valeur) {
            if ($valeur !== null) {
                $qb->andWhere("a.$champ = :$champ")->setParameter($champ, $valeur);
            }
        }
        if ($rubriqueId !== null) {
            $qb->andWhere('IDENTITY(a.rubrique) = :rubrique')->setParameter('rubrique', $rubriqueId);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(a.reference) LIKE :t OR LOWER(a.sourceReference) LIKE :t OR LOWER(a.titre) LIKE :t OR LOWER(a.contenu) LIKE :t OR LOWER(a.lot) LIKE :t')
                ->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findEcheancesDepassees(\DateTimeImmutable $jour): array
    {
        return $this->createQueryBuilder('a')->where('a.statut = :classee AND a.echeance IS NOT NULL AND a.echeance <= :jour')
            ->setParameter('classee', StatutArchive::CLASSEE)->setParameter('jour', $jour)->getQuery()->getResult();
    }

    public function save(Archive $archive): void
    {
        $this->getEntityManager()->persist($archive);
        $this->getEntityManager()->flush();
    }

    public function getRubrique(int $id): Rubrique
    {
        return $this->getEntityManager()->find(Rubrique::class, $id) ?? throw new NotFoundException('Rubrique', $id);
    }

    public function findRubriqueParCode(string $code): ?Rubrique
    {
        return $this->getEntityManager()->getRepository(Rubrique::class)->findOneBy(['code' => $code]);
    }

    public function rubriques(): array
    {
        return $this->getEntityManager()->getRepository(Rubrique::class)->findBy([], ['code' => 'ASC']);
    }

    public function saveRubrique(Rubrique $rubrique): void
    {
        $this->getEntityManager()->persist($rubrique);
        $this->getEntityManager()->flush();
    }
}
