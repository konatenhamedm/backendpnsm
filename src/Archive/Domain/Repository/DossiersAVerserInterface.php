<?php

namespace App\Archive\Domain\Repository;

use App\Courrier\Domain\Entity\Courrier;
use App\Rapport\Domain\Entity\Rapport;

/**
 * Dossiers des autres modules arrivés au terme de leur circuit et prêts à être versés.
 */
interface DossiersAVerserInterface
{
    /**
     * @return list<Courrier>
     */
    public function courriersClotures(): array;

    /**
     * @return list<Rapport>
     */
    public function rapportsValides(): array;
}
