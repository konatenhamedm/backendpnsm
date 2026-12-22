<?php

namespace App\Organisation\Infrastructure\Persistence;

use App\Organisation\Domain\Entity\Unite;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Unite>
 */
class UniteRepository extends ServiceEntityRepository implements UniteRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Unite::class);
    }

    public function getById(int $id): Unite
    {
        return $this->find($id) ?? throw new NotFoundException('Unité', $id);
    }

    public function findOneByCode(string $code): ?Unite
    {
        return $this->findOneBy(['code' => mb_strtoupper($code)]);
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['id' => 'ASC']);
    }

    public function save(Unite $unite): void
    {
        $this->getEntityManager()->persist($unite);
        $this->getEntityManager()->flush();
    }
}
