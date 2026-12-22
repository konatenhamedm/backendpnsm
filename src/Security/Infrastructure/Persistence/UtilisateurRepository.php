<?php

namespace App\Security\Infrastructure\Persistence;

use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements UtilisateurRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    public function getById(int $id): Utilisateur
    {
        return $this->find($id) ?? throw new NotFoundException('Compte', $id);
    }

    public function findOneByEmail(string $email): ?Utilisateur
    {
        return $this->findOneBy(['email' => mb_strtolower($email)]);
    }

    public function search(?string $terme, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('u')->orderBy('u.nom', 'ASC')->addOrderBy('u.prenoms', 'ASC');

        if ($terme !== null && $terme !== '') {
            $qb->andWhere('LOWER(u.nom) LIKE :t OR LOWER(u.prenoms) LIKE :t OR u.email LIKE :t')
                ->setParameter('t', '%' . mb_strtolower($terme) . '%');
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function findActifsParRoles(array $codes): array
    {
        $comptes = $this->createQueryBuilder('u')
            ->innerJoin('u.attributions', 'a')->innerJoin('a.role', 'r')
            ->where('u.isActive = true AND r.code IN (:codes)')->setParameter('codes', $codes)
            ->getQuery()->getResult();

        return array_values(array_filter(
            $comptes,
            static fn (Utilisateur $u) => array_filter($u->getRolesEffectifs(), static fn ($r) => \in_array($r->getCode(), $codes, true)) !== [],
        ));
    }

    public function save(Utilisateur $utilisateur): void
    {
        $this->getEntityManager()->persist($utilisateur);
        $this->getEntityManager()->flush();
    }
}
