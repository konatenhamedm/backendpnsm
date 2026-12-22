<?php

namespace App\Document\Infrastructure\Persistence;

use App\Document\Domain\Entity\BonCommande;
use App\Document\Domain\Enum\StatutApprobation;
use App\Document\Domain\Repository\BonCommandeRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BonCommande>
 */
class BonCommandeRepository extends ServiceEntityRepository implements BonCommandeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BonCommande::class);
    }

    public function getById(int $id): BonCommande
    {
        return $this->find($id) ?? throw new NotFoundException('Bon de commande', $id);
    }

    public function search(string $onglet, ?StatutApprobation $statut, ?string $terme, int $utilisateurId, bool $voitTout, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('x')->orderBy('x.id', 'DESC');
        $voitTout || $qb->andWhere('IDENTITY(x.createur) = :moi')->setParameter('moi', $utilisateurId);
        $onglet !== 'a_signer' || $qb->andWhere('x.statut IN (:attente)')->setParameter('attente', [StatutApprobation::EN_VISA, StatutApprobation::A_SIGNER]);
        $statut === null || $qb->andWhere('x.statut = :statut')->setParameter('statut', $statut);
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(x.reference) LIKE :t OR LOWER(x.fournisseur) LIKE :t OR LOWER(x.objet) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function save(BonCommande $entite): void
    {
        $this->getEntityManager()->persist($entite);
        $this->getEntityManager()->flush();
    }
}
