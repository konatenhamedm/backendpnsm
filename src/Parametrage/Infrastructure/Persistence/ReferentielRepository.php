<?php

namespace App\Parametrage\Infrastructure\Persistence;

use App\Parametrage\Domain\Entity\ValeurReferentiel;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Parametrage\Domain\Repository\ReferentielRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ValeurReferentiel>
 */
class ReferentielRepository extends ServiceEntityRepository implements ReferentielRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ValeurReferentiel::class);
    }

    public function findParReferentiel(CodeReferentiel $referentiel, bool $actifsSeulement): array
    {
        $criteres = ['referentiel' => $referentiel] + ($actifsSeulement ? ['actif' => true] : []);

        return $this->findBy($criteres, ['ordre' => 'ASC', 'libelle' => 'ASC']);
    }

    public function findOneParCode(CodeReferentiel $referentiel, string $code): ?ValeurReferentiel
    {
        return $this->findOneBy(['referentiel' => $referentiel, 'code' => $code]);
    }

    public function getById(CodeReferentiel $referentiel, int $id): ValeurReferentiel
    {
        return $this->findOneBy(['referentiel' => $referentiel, 'id' => $id]) ?? throw new NotFoundException('Valeur de référentiel', $id);
    }

    public function save(ValeurReferentiel $valeur): void
    {
        $this->getEntityManager()->persist($valeur);
        $this->getEntityManager()->flush();
    }
}
