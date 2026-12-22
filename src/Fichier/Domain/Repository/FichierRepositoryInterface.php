<?php

namespace App\Fichier\Domain\Repository;

use App\Fichier\Domain\Entity\Fichier;

interface FichierRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getByUuid(string $uuid): Fichier;

    public function save(Fichier $fichier): void;
}
