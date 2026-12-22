<?php

namespace App\Reunion\Infrastructure\Persistence;

use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Enum\StatutDecision;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Reunion\Domain\Model\FiltreReunion;
use App\Reunion\Domain\Model\VisibiliteReunion;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reunion>
 */
class ReunionRepository extends ServiceEntityRepository implements ReunionRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reunion::class);
    }

    public function getVisible(int $id, VisibiliteReunion $visibilite): Reunion
    {
        $qb = $this->createQueryBuilder('r')->where('r.id = :id')->setParameter('id', $id);

        return $this->restreindre($qb, $visibilite)->getQuery()->getOneOrNullResult() ?? throw new NotFoundException('Réunion', $id);
    }

    public function getParCode(string $code): Reunion
    {
        return $this->findOneBy(['codePresence' => $code]) ?? throw new NotFoundException('Réunion', 0);
    }

    public function search(FiltreReunion $f, VisibiliteReunion $visibilite, int $offset, int $limit): Paginator
    {
        $qb = $this->restreindre($this->createQueryBuilder('r')->orderBy('r.debutAt', 'DESC'), $visibilite);

        match ($f->onglet) {
            'mes_reunions' => $qb->andWhere('r.organisateur = :moi OR ' . $this->convie('mes'))->setParameter('moi', $visibilite->utilisateurId)->setParameter('agent', $visibilite->agentId ?? 0),
            'a_venir' => $qb->andWhere('r.debutAt >= :maintenant AND r.statut IN (:actives)')->setParameter('maintenant', new \DateTimeImmutable('today'))
                ->setParameter('actives', [StatutReunion::PLANIFIEE->value, StatutReunion::CONVOQUEE->value, StatutReunion::EN_COURS->value]),
            default => null,
        };
        foreach (['statut' => 'statut', 'type' => 'type'] as $champ => $colonne) {
            if ($f->$champ !== null) {
                $qb->andWhere("r.$colonne = :$champ")->setParameter($champ, $f->$champ);
            }
        }
        if ($f->du !== null) {
            $qb->andWhere('r.finAt >= :du')->setParameter('du', $f->du);
        }
        if ($f->au !== null) {
            $qb->andWhere('r.debutAt < :au')->setParameter('au', $f->au->modify('+1 day'));
        }
        if ($f->terme !== null && $f->terme !== '') {
            $qb->andWhere('LOWER(r.reference) LIKE :t OR LOWER(r.titre) LIKE :t OR LOWER(r.lieu) LIKE :t')->setParameter('t', '%' . mb_strtolower($f->terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function searchDecisions(string $onglet, VisibiliteReunion $v, \DateTimeImmutable $aujourdhui, int $offset, int $limit): Paginator
    {
        $qb = $this->getEntityManager()->createQueryBuilder()->select('d', 'r')->from(Decision::class, 'd')->join('d.reunion', 'r')
            ->orderBy('d.echeance', 'ASC')->addOrderBy('d.id', 'ASC');
        if (!$v->programme) {
            $qb->andWhere('r.organisateur = :moi OR IDENTITY(r.unite) IN (:unites) OR IDENTITY(d.responsable) = :agent OR ' . $this->convie('vis'))
                ->setParameter('moi', $v->utilisateurId)->setParameter('unites', $v->uniteIds ?: [0])->setParameter('agent', $v->agentId ?? 0);
        }
        match ($onglet) {
            'en_retard' => $qb->andWhere('d.statut <> :realisee AND d.echeance < :jour')->setParameter('realisee', StatutDecision::REALISEE)->setParameter('jour', $aujourdhui->setTime(0, 0)),
            'mes_decisions' => $qb->andWhere('IDENTITY(d.responsable) = :resp')->setParameter('resp', $v->agentId ?? 0),
            default => null,
        };

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function decisionsAsignaler(\DateTimeImmutable $aujourdhui): array
    {
        return $this->getEntityManager()->createQueryBuilder()->select('d')->from(Decision::class, 'd')
            ->where('d.statut <> :realisee AND d.echeance < :jour AND d.retardSignaleAt IS NULL')
            ->setParameter('realisee', StatutDecision::REALISEE)->setParameter('jour', $aujourdhui->setTime(0, 0))->getQuery()->getResult();
    }

    public function getDecision(int $reunionId, int $decisionId): Decision
    {
        return $this->getEntityManager()->getRepository(Decision::class)->findOneBy(['id' => $decisionId, 'reunion' => $reunionId])
            ?? throw new NotFoundException('Décision', $decisionId);
    }

    public function findConvoqueesEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return $this->createQueryBuilder('r')->where('r.debutAt < :fin AND r.finAt >= :debut AND r.statut IN (:s)')
            ->setParameter('debut', $debut)->setParameter('fin', $fin)
            ->setParameter('s', [StatutReunion::CONVOQUEE->value, StatutReunion::EN_COURS->value])->orderBy('r.debutAt')->getQuery()->getResult();
    }

    public function findBySerie(string $serie): array
    {
        return $this->findBy(['serie' => $serie], ['serieRang' => 'ASC']);
    }

    public function save(Reunion $reunion): void
    {
        $this->getEntityManager()->persist($reunion);
        $this->getEntityManager()->flush();
    }

    private function restreindre(QueryBuilder $qb, VisibiliteReunion $v): QueryBuilder
    {
        if ($v->programme) {
            return $qb;
        }

        return $qb->andWhere('r.organisateur = :organisateur OR IDENTITY(r.unite) IN (:unites) OR ' . $this->convie('vis'))
            ->setParameter('organisateur', $v->utilisateurId)->setParameter('unites', $v->uniteIds ?: [0])->setParameter('agent', $v->agentId ?? 0);
    }

    /** Le compte est convoqué à la réunion (alias `r`). */
    private function convie(string $alias): string
    {
        return sprintf('EXISTS (SELECT 1 FROM App\\Reunion\\Domain\\Entity\\ReunionParticipant %1$s WHERE %1$s.reunion = r AND IDENTITY(%1$s.agent) = :agent)', $alias);
    }
}
