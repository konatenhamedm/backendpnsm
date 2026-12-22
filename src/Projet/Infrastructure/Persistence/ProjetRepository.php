<?php

namespace App\Projet\Infrastructure\Persistence;

use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\StatutProjet;
use App\Projet\Domain\Model\VisibiliteProjet;
use App\Projet\Domain\Repository\ProjetRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Projet>
 */
class ProjetRepository extends ServiceEntityRepository implements ProjetRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Projet::class);
    }

    public function getVisible(int $id, VisibiliteProjet $visibilite): Projet
    {
        $qb = $this->createQueryBuilder('p')->where('p.id = :id')->setParameter('id', $id);

        return $this->restreindre($qb, $visibilite)->getQuery()->getOneOrNullResult() ?? throw new NotFoundException('Projet', $id);
    }

    public function findVisibles(VisibiliteProjet $visibilite, ?StatutProjet $statut, ?int $uniteId, ?string $terme): array
    {
        $qb = $this->restreindre($this->createQueryBuilder('p')->orderBy('p.dateDebut', 'DESC')->addOrderBy('p.id', 'DESC'), $visibilite);
        if ($statut !== null) {
            $qb->andWhere('p.statut = :statut')->setParameter('statut', $statut);
        }
        if ($uniteId !== null) {
            $qb->andWhere('p.unite = :unite')->setParameter('unite', $uniteId);
        }
        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(p.reference) LIKE :t OR LOWER(p.titre) LIKE :t OR LOWER(p.financeur) LIKE :t')->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return $qb->getQuery()->getResult();
    }

    public function getJalon(int $projetId, int $jalonId): Jalon
    {
        return $this->getEntityManager()->getRepository(Jalon::class)->findOneBy(['id' => $jalonId, 'projet' => $projetId]) ?? throw new NotFoundException('Jalon', $jalonId);
    }

    public function save(Projet $projet): void
    {
        $this->getEntityManager()->persist($projet);
        $this->getEntityManager()->flush();
    }

    private function restreindre(QueryBuilder $qb, VisibiliteProjet $v): QueryBuilder
    {
        if ($v->programme) {
            return $qb;
        }

        return $qb->andWhere('p.createur = :moi OR IDENTITY(p.unite) IN (:unites) OR IDENTITY(p.responsable) = :agent OR EXISTS (SELECT 1 FROM App\\Projet\\Domain\\Entity\\ProjetMembre pm WHERE pm.projet = p AND IDENTITY(pm.agent) = :agent)')
            ->setParameter('moi', $v->utilisateurId)->setParameter('unites', $v->uniteIds ?: [0])->setParameter('agent', $v->agentId ?? 0);
    }
}
