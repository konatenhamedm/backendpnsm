<?php

namespace App\Courrier\Infrastructure\Persistence;

use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Courrier\Domain\Model\FiltreCourrier;
use App\Courrier\Domain\Model\VisibiliteCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Courrier>
 */
class CourrierRepository extends ServiceEntityRepository implements CourrierRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Courrier::class);
    }

    public function getVisible(int $id, VisibiliteCourrier $visibilite): Courrier
    {
        $qb = $this->createQueryBuilder('c')->where('c.id = :id')->setParameter('id', $id);

        return $this->restreindre($qb, $visibilite)->getQuery()->getOneOrNullResult()
            ?? throw new NotFoundException('Courrier', $id);
    }

    public function search(FiltreCourrier $filtre, VisibiliteCourrier $visibilite, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('c')->orderBy('c.id', 'DESC');
        $this->restreindre($qb, $visibilite);
        $this->filtrer($qb, $filtre);

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findAvecEcheanceEnCours(): array
    {
        $termines = array_map(static fn (StatutCourrier $s) => $s->value, array_filter(StatutCourrier::cases(), static fn ($s) => $s->estTermine()));

        return $this->createQueryBuilder('c')->where('c.echeance IS NOT NULL AND c.statut NOT IN (:termines)')
            ->setParameter('termines', $termines)->getQuery()->getResult();
    }

    public function save(Courrier $courrier): void
    {
        $this->getEntityManager()->persist($courrier);
        $this->getEntityManager()->flush();
    }

    private function restreindre(QueryBuilder $qb, VisibiliteCourrier $v): QueryBuilder
    {
        // Programme : tout le non-confidentiel ; Direction et secrétariat central : tout le confidentiel ;
        // chacun, ses propres dossiers (rédacteur ou imputé) quelle que soit la confidentialité.
        $large = match (true) {
            $v->programme && $v->direction => '1 = 1',
            $v->programme => 'c.confidentiel = false',
            $v->direction => 'c.confidentiel = true',
            default => '1 = 0',
        };

        return $qb->andWhere("$large OR c.createur = :moi OR " . $this->imputeAMoi('imp'))
            ->setParameter('moi', $v->utilisateurId)
            ->setParameter('agent', $v->agentId ?? 0)
            ->setParameter('unites', $v->uniteIds ?: [0]);
    }

    /** Courrier imputé au compte : directement, ou à une unité qu'il couvre. */
    private function imputeAMoi(string $alias): string
    {
        return sprintf('EXISTS (SELECT 1 FROM App\Courrier\Domain\Entity\Imputation %1$s LEFT JOIN %1$s.agent %1$sAgent
            WHERE %1$s.courrier = c AND (IDENTITY(%1$s.agent) = :agent OR IDENTITY(%1$s.unite) IN (:unites) OR IDENTITY(%1$sAgent.unite) IN (:unites)))', $alias);
    }

    private function filtrer(QueryBuilder $qb, FiltreCourrier $f): void
    {
        $termines = array_map(static fn (StatutCourrier $s) => $s->value, array_filter(StatutCourrier::cases(), static fn ($s) => $s->estTermine()));

        match ($f->onglet) {
            'a_traiter' => $qb->andWhere('(c.sens = :arrivee AND c.statut IN (:etapesArrivee))
                    OR (c.sens = :depart AND c.statut IN (:etapesDepart))
                    OR (c.statut = :brouillon AND c.createur = :moi)
                    OR (c.statut IN (:enCours) AND EXISTS (SELECT 1 FROM App\Courrier\Domain\Entity\Imputation pil LEFT JOIN pil.agent pilAgent
                        WHERE pil.courrier = c AND pil.pilote = true AND (IDENTITY(pil.agent) = :agent OR IDENTITY(pil.unite) IN (:unites))))')
                ->setParameter('arrivee', SensCourrier::ARRIVEE)
                ->setParameter('depart', SensCourrier::DEPART)
                ->setParameter('etapesArrivee', $f->etapesArrivee ?: [''])
                ->setParameter('etapesDepart', $f->etapesDepart ?: [''])
                ->setParameter('brouillon', StatutCourrier::BROUILLON)
                ->setParameter('enCours', [StatutCourrier::IMPUTE->value, StatutCourrier::EN_TRAITEMENT->value]),
            'mon_pole' => $qb->andWhere('c.sens = :arrivee AND ' . $this->imputeAMoi('mp'))->setParameter('arrivee', SensCourrier::ARRIVEE),
            'en_retard' => $qb->andWhere('c.echeance < :aujourdhui AND c.statut NOT IN (:termines)')
                ->setParameter('aujourdhui', new \DateTimeImmutable('today'))
                ->setParameter('termines', $termines),
            'depart' => $qb->andWhere('c.sens = :depart')->setParameter('depart', SensCourrier::DEPART),
            default => null,
        };

        foreach (['statut', 'priorite', 'source'] as $champ) {
            if ($f->$champ !== null) {
                $qb->andWhere("c.$champ = :$champ")->setParameter($champ, $f->$champ);
            }
        }
        if ($f->du !== null) {
            $qb->andWhere('c.createdAt >= :du')->setParameter('du', $f->du);
        }
        if ($f->au !== null) {
            $qb->andWhere('c.createdAt < :au')->setParameter('au', $f->au->modify('+1 day'));
        }
        if ($f->uniteId !== null) {
            $qb->andWhere('EXISTS (SELECT 1 FROM App\Courrier\Domain\Entity\Imputation iu LEFT JOIN iu.agent iuAgent WHERE iu.courrier = c AND (IDENTITY(iu.unite) = :uniteFiltre OR IDENTITY(iuAgent.unite) = :uniteFiltre))')->setParameter('uniteFiltre', $f->uniteId);
        }
        if ($f->terme !== null && $f->terme !== '') {
            $qb->andWhere('LOWER(c.reference) LIKE :t OR LOWER(c.objet) LIKE :t OR LOWER(c.correspondant) LIKE :t')
                ->setParameter('t', '%' . mb_strtolower($f->terme) . '%');
        }
    }
}
