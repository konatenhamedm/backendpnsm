<?php

namespace App\Security\Infrastructure\Persistence;

use App\Security\Domain\Entity\Module;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Repository\ModuleRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Module>
 */
class ModuleRepository extends ServiceEntityRepository implements ModuleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Module::class);
    }

    public function findOneByCode(ModuleCode $code): ?Module
    {
        return $this->findOneBy(['code' => $code]);
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['ordre' => 'ASC']);
    }

    public function save(Module $module): void
    {
        $this->getEntityManager()->persist($module);
        $this->getEntityManager()->flush();
    }
}
