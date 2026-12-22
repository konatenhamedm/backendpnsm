<?php

namespace App\Planification\Infrastructure\Persistence;

use App\Planification\Domain\Entity\ExecutionTache;
use App\Planification\Domain\Entity\Tache;
use App\Planification\Domain\Repository\TacheRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Tache>
 */
class TacheRepository extends ServiceEntityRepository implements TacheRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tache::class);
    }

    public function findOrCreate(string $code): Tache
    {
        $tache = $this->find($code);
        if ($tache === null) {
            $tache = new Tache($code);
            $this->getEntityManager()->persist($tache);
        }

        return $tache;
    }

    public function derniereExecution(string $code): ?ExecutionTache
    {
        return $this->executions($code, 1)[0] ?? null;
    }

    public function executions(string $code, int $limite): array
    {
        return $this->getEntityManager()->getRepository(ExecutionTache::class)->findBy(['code' => $code], ['id' => 'DESC'], $limite);
    }

    public function add(object $entite): void
    {
        $this->getEntityManager()->persist($entite);
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
