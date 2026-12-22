<?php

namespace App\Parametrage\Domain\Repository;

use App\Parametrage\Domain\Entity\ValeurReferentiel;
use App\Parametrage\Domain\Enum\CodeReferentiel;

interface ReferentielRepositoryInterface
{
    /**
     * @return list<ValeurReferentiel> triées par ordre puis libellé
     */
    public function findParReferentiel(CodeReferentiel $referentiel, bool $actifsSeulement): array;

    public function findOneParCode(CodeReferentiel $referentiel, string $code): ?ValeurReferentiel;

    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(CodeReferentiel $referentiel, int $id): ValeurReferentiel;

    public function save(ValeurReferentiel $valeur): void;
}
