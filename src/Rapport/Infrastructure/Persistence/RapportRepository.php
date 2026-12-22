<?php

namespace App\Rapport\Infrastructure\Persistence;

use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Enum\StatutRapport;
use App\Rapport\Domain\Model\FiltreRapport;
use App\Rapport\Domain\Model\VisibiliteRapport;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Rapport>
 */
class RapportRepository extends ServiceEntityRepository implements RapportRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Rapport::class);
    }

    public function getVisible(int $id, VisibiliteRapport $visibilite): Rapport
    {
        $qb = $this->createQueryBuilder('r')->where('r.id = :id')->setParameter('id', $id);

        return $this->restreindre($qb, $visibilite)->getQuery()->getOneOrNullResult() ?? throw new NotFoundException('Rapport', $id);
    }

    public function search(FiltreRapport $f, VisibiliteRapport $visibilite, array $statutsActionnables, int $offset, int $limit): Paginator
    {
        $qb = $this->restreindre($this->createQueryBuilder('r')->orderBy('r.echeance', 'ASC')->addOrderBy('r.id', 'DESC'), $visibilite);

        match ($f->onglet) {
            'mes_rapports' => $qb->andWhere('r.redacteur = :auteur')->setParameter('auteur', $visibilite->utilisateurId),
            'a_traiter' => $qb->andWhere('r.statut IN (:actionnables)')->setParameter('actionnables', $statutsActionnables ?: ['-']),
            default => null,
        };
        foreach (['statut' => 'statut', 'type' => 'type', 'uniteId' => 'unite'] as $champ => $colonne) {
            if ($f->$champ !== null) {
                $qb->andWhere("r.$colonne = :$champ")->setParameter($champ, $f->$champ);
            }
        }
        if ($f->terme !== null && $f->terme !== '') {
            $qb->andWhere('LOWER(r.reference) LIKE :t OR LOWER(r.titre) LIKE :t')->setParameter('t', '%' . mb_strtolower($f->terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findSourcesPossibles(\DateTimeImmutable $debut, \DateTimeImmutable $fin, VisibiliteRapport $visibilite): array
    {
        $qb = $this->createQueryBuilder('r')->where('r.circuit = :pole AND r.statut IN (:valides) AND r.periodeFin >= :debut AND r.periodeDebut <= :fin')
            ->setParameter('pole', Rapport::CIRCUIT_POLE)->setParameter('debut', $debut)->setParameter('fin', $fin)
            ->setParameter('valides', array_map(static fn (StatutRapport $s) => $s->value, array_filter(StatutRapport::cases(), static fn ($s) => $s->estValideParLePole())))
            ->orderBy('r.periodeFin', 'DESC');

        return $this->restreindre($qb, $visibilite)->getQuery()->getResult();
    }

    public function findPourEcheancier(VisibiliteRapport $visibilite): array
    {
        $qb = $this->createQueryBuilder('r')->where('r.statut <> :archive AND r.echeance IS NOT NULL')->setParameter('archive', StatutRapport::ARCHIVE)->orderBy('r.echeance', 'ASC');

        return $this->restreindre($qb, $visibilite)->getQuery()->getResult();
    }

    public function findNonRendus(): array
    {
        return $this->findBy(['statut' => StatutRapport::BROUILLON]);
    }

    public function existePourPeriode(string $type, \App\Organisation\Domain\Entity\Unite $unite, \DateTimeImmutable $periodeDebut): bool
    {
        return $this->count(['type' => $type, 'unite' => $unite, 'periodeDebut' => $periodeDebut]) > 0;
    }

    public function compterParStatut(): array
    {
        $lignes = $this->createQueryBuilder('r')->select('r.statut AS statut, COUNT(r.id) AS n')->groupBy('r.statut')->getQuery()->getResult();

        return array_combine(array_map(static fn (array $l) => $l['statut']->value, $lignes), array_map(static fn (array $l) => (int) $l['n'], $lignes));
    }

    public function save(Rapport $rapport): void
    {
        $this->getEntityManager()->persist($rapport);
        $this->getEntityManager()->flush();
    }

    private function restreindre(QueryBuilder $qb, VisibiliteRapport $v): QueryBuilder
    {
        if ($v->programme) {
            return $qb;
        }

        return $qb->andWhere('r.redacteur = :moi OR IDENTITY(r.unite) IN (:unites)')->setParameter('moi', $v->utilisateurId)->setParameter('unites', $v->uniteIds ?: [0]);
    }
}
