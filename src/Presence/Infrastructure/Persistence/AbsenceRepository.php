<?php

namespace App\Presence\Infrastructure\Persistence;

use App\Organisation\Domain\Entity\Agent;
use App\Presence\Domain\Entity\Absence;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Presence\Domain\Enum\TypeAbsence;
use App\Presence\Domain\Model\FiltreAbsence;
use App\Presence\Domain\Repository\AbsenceRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Absence>
 */
class AbsenceRepository extends ServiceEntityRepository implements AbsenceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Absence::class);
    }

    public function getById(int $id): Absence
    {
        return $this->find($id) ?? throw new NotFoundException('Demande d\'absence', $id);
    }

    public function search(FiltreAbsence $f, int $utilisateurId, ?int $agentId, ?array $uniteIds, array $statutsActionnables, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('a')->innerJoin('a.agent', 'ag')->orderBy('a.id', 'DESC');

        if ($uniteIds !== null) {
            $qb->andWhere('a.createur = :moi OR ag.id = :agent OR IDENTITY(ag.unite) IN (:unites)')
                ->setParameter('moi', $utilisateurId)->setParameter('agent', $agentId ?? 0)->setParameter('unites', $uniteIds ?: [0]);
        }
        match ($f->onglet) {
            'mes_demandes' => $qb->andWhere('a.createur = :demandeur')->setParameter('demandeur', $utilisateurId),
            'a_traiter' => $qb->andWhere('a.statut IN (:actionnables)')->setParameter('actionnables', $statutsActionnables ?: ['']),
            default => null,
        };
        if ($f->statut !== null) {
            $qb->andWhere('a.statut = :statut')->setParameter('statut', $f->statut);
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function agentsAbsentsLe(\DateTimeImmutable $jour): array
    {
        $resultat = [];
        $absences = $this->createQueryBuilder('a')->where('a.statut = :s AND a.dateDebut <= :j AND a.dateFin >= :j')
            ->setParameter('s', StatutAbsence::ACCORDEE)->setParameter('j', $jour->setTime(0, 0))->getQuery()->getResult();
        foreach ($absences as $absence) {
            $resultat[(int) $absence->getAgent()->getId()] = $absence->getType();
        }

        return $resultat;
    }

    public function existeChevauchement(Agent $agent, \DateTimeImmutable $debut, \DateTimeImmutable $fin): bool
    {
        $actives = array_map(static fn (StatutAbsence $s) => $s->value, array_filter(StatutAbsence::cases(), static fn ($s) => $s->estActive()));

        return (int) $this->createQueryBuilder('a')->select('COUNT(a.id)')
            ->where('a.agent = :agent AND a.statut IN (:actives) AND a.dateDebut <= :fin AND a.dateFin >= :debut')
            ->setParameter('agent', $agent)->setParameter('actives', $actives)->setParameter('debut', $debut)->setParameter('fin', $fin)
            ->getQuery()->getSingleScalarResult() > 0;
    }

    public function joursDeCongeAnnee(Agent $agent, int $annee, bool $accordeesSeulement): int
    {
        $statuts = $accordeesSeulement
            ? [StatutAbsence::ACCORDEE->value]
            : array_map(static fn (StatutAbsence $s) => $s->value, array_filter(StatutAbsence::cases(), static fn ($s) => $s->estActive()));

        return (int) $this->createQueryBuilder('a')->select('COALESCE(SUM(a.nbJours), 0)')
            ->where('a.agent = :agent AND a.type = :type AND a.statut IN (:statuts) AND a.dateDebut BETWEEN :d AND :f')
            ->setParameter('agent', $agent)->setParameter('type', TypeAbsence::CONGE)->setParameter('statuts', $statuts)
            ->setParameter('d', new \DateTimeImmutable("$annee-01-01"))->setParameter('f', new \DateTimeImmutable("$annee-12-31"))
            ->getQuery()->getSingleScalarResult();
    }

    public function save(Absence $absence): void
    {
        $this->getEntityManager()->persist($absence);
        $this->getEntityManager()->flush();
    }
}
