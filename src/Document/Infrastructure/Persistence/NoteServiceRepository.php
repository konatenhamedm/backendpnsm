<?php

namespace App\Document\Infrastructure\Persistence;

use App\Document\Domain\Entity\AccuseNote;
use App\Document\Domain\Entity\NoteService;
use App\Document\Domain\Enum\StatutNote;
use App\Document\Domain\Repository\NoteServiceRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NoteService>
 */
class NoteServiceRepository extends ServiceEntityRepository implements NoteServiceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NoteService::class);
    }

    public function getById(int $id): NoteService
    {
        return $this->find($id) ?? throw new NotFoundException('Note de service', $id);
    }

    public function search(string $onglet, ?StatutNote $statut, ?string $terme, int $utilisateurId, bool $voitTout, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('n')->orderBy('n.id', 'DESC');
        $accuse = sprintf('EXISTS (SELECT 1 FROM %s a WHERE a.note = n AND IDENTITY(a.utilisateur) = :moi%%s)', AccuseNote::class);

        if (!$voitTout) {
            $qb->andWhere('n.statut IN (:diffusees) AND ' . sprintf($accuse, ''))->setParameter('diffusees', [StatutNote::PUBLIEE, StatutNote::ABROGEE])->setParameter('moi', $utilisateurId);
        }
        match ($onglet) {
            'a_lire' => $qb->andWhere('n.statut = :publiee AND ' . sprintf($accuse, ' AND a.luLe IS NULL'))->setParameter('publiee', StatutNote::PUBLIEE)->setParameter('moi', $utilisateurId),
            'a_signer' => $qb->andWhere('n.statut = :visa')->setParameter('visa', StatutNote::EN_VISA),
            default => null,
        };
        if ($statut !== null) {
            $qb->andWhere('n.statut = :statut')->setParameter('statut', $statut);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(n.reference) LIKE :t OR LOWER(n.titre) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function save(NoteService $note): void
    {
        $this->getEntityManager()->persist($note);
        $this->getEntityManager()->flush();
    }
}
