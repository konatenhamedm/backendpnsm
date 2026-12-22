<?php

namespace App\Parametrage\Domain\Repository;

use App\Parametrage\Domain\Entity\Parametre;

interface ParametreRepositoryInterface
{
    public function findOneByCle(string $cle): ?Parametre;

    /**
     * @return list<Parametre>
     */
    public function findAllOrdered(): array;

    public function save(Parametre $parametre): void;
}
