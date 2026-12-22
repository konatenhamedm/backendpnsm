<?php

namespace App\Organisation\Infrastructure\Persistence;

use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Model\FiltreAgent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Agent>
 */
class AgentRepository extends ServiceEntityRepository implements AgentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Agent::class);
    }

    public function getById(int $id): Agent
    {
        return $this->find($id) ?? throw new NotFoundException('Agent', $id);
    }

    public function findOneByMatricule(string $matricule): ?Agent
    {
        return $this->findOneBy(['matricule' => $matricule]);
    }

    public function findOneByCompte(Utilisateur $compte): ?Agent
    {
        return $this->findOneBy(['compte' => $compte]);
    }

    public function search(FiltreAgent $filtre, ?array $uniteIds, ?int $agentId, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('a')
            ->innerJoin('a.unite', 'u')->addSelect('u')
            ->orderBy('a.nom', 'ASC')->addOrderBy('a.prenoms', 'ASC');

        if ($filtre->terme !== null && $filtre->terme !== '') {
            $qb->andWhere('LOWER(a.nom) LIKE :t OR LOWER(a.prenoms) LIKE :t OR LOWER(a.matricule) LIKE :t')
                ->setParameter('t', '%' . mb_strtolower($filtre->terme) . '%');
        }
        foreach (['unite' => $filtre->uniteId, 'statut' => $filtre->statut, 'categorie' => $filtre->categorie, 'site' => $filtre->site] as $champ => $valeur) {
            if ($valeur !== null && $valeur !== '') {
                $qb->andWhere($champ === 'unite' ? 'IDENTITY(a.unite) = :unite' : "a.$champ = :$champ")->setParameter($champ, $valeur);
            }
        }
        if ($uniteIds !== null) {
            $qb->andWhere('IDENTITY(a.unite) IN (:visibles) OR a.id = :moi')
                ->setParameter('visibles', $uniteIds ?: [0])
                ->setParameter('moi', $agentId ?? 0);
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findNesEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return $this->createQueryBuilder('a')->where('a.dateNaissance BETWEEN :d AND :f')
            ->setParameter('d', $debut)->setParameter('f', $fin)->getQuery()->getResult();
    }

    public function findPortee(?array $uniteIds, ?int $agentId): array
    {
        $qb = $this->createQueryBuilder('a')->innerJoin('a.unite', 'u')->addSelect('u')->orderBy('u.nom')->addOrderBy('a.nom');
        if ($uniteIds !== null) {
            $qb->andWhere('IDENTITY(a.unite) IN (:unites) OR a.id = :moi')->setParameter('unites', $uniteIds ?: [0])->setParameter('moi', $agentId ?? 0);
        }

        return $qb->getQuery()->getResult();
    }

    public function save(Agent $agent): void
    {
        $this->getEntityManager()->persist($agent);
        $this->getEntityManager()->flush();
    }
}
