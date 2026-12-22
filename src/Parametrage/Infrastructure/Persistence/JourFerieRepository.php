<?php

namespace App\Parametrage\Infrastructure\Persistence;

use App\Parametrage\Domain\Entity\JourFerie;
use App\Parametrage\Domain\Repository\JourFerieRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JourFerie>
 */
class JourFerieRepository extends ServiceEntityRepository implements JourFerieRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JourFerie::class);
    }

    public function getById(int $id): JourFerie
    {
        return $this->find($id) ?? throw new NotFoundException('Jour férié', $id);
    }

    public function existsOn(\DateTimeImmutable $date): bool
    {
        return $this->findOneBy(['date' => $date->setTime(0, 0)]) !== null;
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['date' => 'ASC']);
    }

    public function save(JourFerie $jourFerie): void
    {
        $this->getEntityManager()->persist($jourFerie);
        $this->getEntityManager()->flush();
    }

    public function remove(JourFerie $jourFerie): void
    {
        $this->getEntityManager()->remove($jourFerie);
        $this->getEntityManager()->flush();
    }
}
