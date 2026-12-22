<?php

namespace App\Security\Infrastructure\Persistence;

use App\Security\Domain\Entity\Role;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\RoleRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Role>
 */
class RoleRepository extends ServiceEntityRepository implements RoleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Role::class);
    }

    public function findOneByCode(RoleCode $code): ?Role
    {
        return $this->findOneBy(['code' => $code]);
    }

    public function findAllActive(): array
    {
        return $this->findBy(['isActive' => true], ['id' => 'ASC']);
    }

    public function save(Role $role): void
    {
        $this->getEntityManager()->persist($role);
        $this->getEntityManager()->flush();
    }
}
