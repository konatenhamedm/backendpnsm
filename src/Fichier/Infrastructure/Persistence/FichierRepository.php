<?php

namespace App\Fichier\Infrastructure\Persistence;

use App\Fichier\Domain\Entity\Fichier;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Fichier>
 */
class FichierRepository extends ServiceEntityRepository implements FichierRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fichier::class);
    }

    public function getByUuid(string $uuid): Fichier
    {
        $fichier = Uuid::isValid($uuid) ? $this->findOneBy(['uuid' => Uuid::fromString($uuid)]) : null;

        return $fichier ?? throw new NotFoundException('Fichier', $uuid);
    }

    public function save(Fichier $fichier): void
    {
        $this->getEntityManager()->persist($fichier);
        $this->getEntityManager()->flush();
    }
}
