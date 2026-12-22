<?php

namespace App\Security\Infrastructure\Persistence;

use App\Security\Domain\Entity\Delegation;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\DelegationRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Delegation>
 */
class DelegationRepository extends ServiceEntityRepository implements DelegationRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Delegation::class);
    }

    public function getById(int $id): Delegation
    {
        return $this->find($id) ?? throw new NotFoundException('Délégation', $id);
    }

    public function findOuvertesPour(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('d')
            ->where('(d.delegant = :u OR d.delegue = :u) AND d.revoqueeAt IS NULL AND d.dateFin >= :jour')
            ->setParameter('u', $utilisateur)
            ->setParameter('jour', new \DateTimeImmutable('today'))
            ->orderBy('d.dateDebut', 'ASC')
            ->getQuery()->getResult();
    }

    public function findPourDelegue(Utilisateur $delegue): array
    {
        return $this->findBy(['delegue' => $delegue, 'revoqueeAt' => null]);
    }

    public function findParDelegants(array $delegants): array
    {
        return $delegants === [] ? [] : $this->createQueryBuilder('d')
            ->where('d.delegant IN (:d) AND d.revoqueeAt IS NULL')->setParameter('d', $delegants)
            ->getQuery()->getResult();
    }

    public function save(Delegation $delegation): void
    {
        $this->getEntityManager()->persist($delegation);
        $this->getEntityManager()->flush();
    }
}
