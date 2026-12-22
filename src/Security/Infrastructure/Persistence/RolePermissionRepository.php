<?php

namespace App\Security\Infrastructure\Persistence;

use App\Security\Domain\Entity\Module;
use App\Security\Domain\Entity\Role;
use App\Security\Domain\Entity\RolePermission;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Repository\RolePermissionRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RolePermission>
 */
class RolePermissionRepository extends ServiceEntityRepository implements RolePermissionRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RolePermission::class);
    }

    public function findOne(Role $role, Module $module): ?RolePermission
    {
        return $this->findOneBy(['role' => $role, 'module' => $module]);
    }

    public function findForRoles(array $roles, ?ModuleCode $module = null): array
    {
        if ($roles === []) {
            return [];
        }

        $qb = $this->createQueryBuilder('p')
            ->innerJoin('p.module', 'm')->addSelect('m')
            ->where('p.role IN (:roles)')
            ->setParameter('roles', $roles);

        if ($module !== null) {
            $qb->andWhere('m.code = :module')->setParameter('module', $module);
        }

        return $qb->getQuery()->getResult();
    }

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.role', 'r')->addSelect('r')
            ->innerJoin('p.module', 'm')->addSelect('m')
            ->orderBy('m.ordre', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(RolePermission $permission): void
    {
        $this->getEntityManager()->persist($permission);
        $this->getEntityManager()->flush();
    }
}
