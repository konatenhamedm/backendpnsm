<?php

namespace App\Mission\Infrastructure\Persistence;

use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Model\FiltreMission;
use App\Mission\Domain\Model\VisibiliteMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Mission>
 */
class MissionRepository extends ServiceEntityRepository implements MissionRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Mission::class);
    }

    public function getVisible(int $id, VisibiliteMission $visibilite): Mission
    {
        $qb = $this->createQueryBuilder('m')->where('m.id = :id')->setParameter('id', $id);

        return $this->restreindre($qb, $visibilite)->getQuery()->getOneOrNullResult() ?? throw new NotFoundException('Mission', $id);
    }

    public function search(FiltreMission $f, VisibiliteMission $visibilite, int $offset, int $limit): Paginator
    {
        $qb = $this->restreindre($this->createQueryBuilder('m')->orderBy('m.dateDebut', 'DESC')->addOrderBy('m.id', 'DESC'), $visibilite);

        match ($f->onglet) {
            'mes_missions' => $qb->andWhere($this->membre('mem'))->setParameter('agent', $visibilite->agentId ?? 0),
            'a_valider' => $qb->andWhere('m.statut = :aValider')->setParameter('aValider', StatutMission::A_VALIDER),
            default => null,
        };
        foreach (['statut' => 'statut', 'type' => 'type', 'uniteId' => 'unite'] as $champ => $colonne) {
            if ($f->$champ !== null) {
                $qb->andWhere("m.$colonne = :$champ")->setParameter($champ, $f->$champ);
            }
        }
        if ($f->du !== null) {
            $qb->andWhere('m.dateFin >= :du')->setParameter('du', $f->du);
        }
        if ($f->au !== null) {
            $qb->andWhere('m.dateDebut <= :au')->setParameter('au', $f->au);
        }
        if ($f->terme !== null && $f->terme !== '') {
            $qb->andWhere('LOWER(m.reference) LIKE :t OR LOWER(m.objet) LIKE :t OR LOWER(m.lieu) LIKE :t')->setParameter('t', '%' . mb_strtolower($f->terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findOrdresSignes(VisibiliteMission $visibilite): array
    {
        $qb = $this->createQueryBuilder('m')->where('m.statut IN (:s)')
            ->setParameter('s', array_map(static fn (StatutMission $s) => $s->value, array_filter(StatutMission::cases(), static fn ($s) => $s->ordreSigne())));

        return $this->restreindre($qb, $visibilite)->getQuery()->getResult();
    }

    public function findParStatuts(array $statuts): array
    {
        return $this->findBy(['statut' => $statuts]);
    }

    public function agentsEnMissionLe(\DateTimeImmutable $jour): array
    {
        $signes = array_map(static fn (StatutMission $s) => $s->value, array_filter(StatutMission::cases(), static fn ($s) => $s->ordreSigne()));
        $missions = $this->createQueryBuilder('m')->where('m.statut IN (:s) AND m.dateDebut <= :j AND m.dateFin >= :j')
            ->setParameter('s', $signes)->setParameter('j', $jour->setTime(0, 0))->getQuery()->getResult();

        $resultat = [];
        foreach ($missions as $mission) {
            foreach ($mission->getMembres() as $membre) {
                $resultat[(int) $membre->getAgent()->getId()] ??= $mission->getType();
            }
        }

        return $resultat;
    }

    public function save(Mission $mission): void
    {
        $this->getEntityManager()->persist($mission);
        $this->getEntityManager()->flush();
    }

    private function restreindre(QueryBuilder $qb, VisibiliteMission $v): QueryBuilder
    {
        if ($v->programme) {
            return $qb;
        }

        return $qb->andWhere('m.createur = :moi OR IDENTITY(m.unite) IN (:unites) OR ' . $this->membre('vis'))
            ->setParameter('moi', $v->utilisateurId)
            ->setParameter('unites', $v->uniteIds ?: [0])
            ->setParameter('agent', $v->agentId ?? 0);
    }

    /** Le compte fait partie de l'équipe de la mission. */
    private function membre(string $alias): string
    {
        return sprintf('EXISTS (SELECT 1 FROM App\\Mission\\Domain\\Entity\\MissionMembre %1$s WHERE %1$s.mission = m AND IDENTITY(%1$s.agent) = :agent)', $alias);
    }
}
