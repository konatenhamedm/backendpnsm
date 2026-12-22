<?php

namespace App\Planification\Domain\Model;

/**
 * Une ligne du baromètre hebdomadaire de la Direction. Chaque module apporte la sienne.
 */
interface IndicateurBarometre
{
    public function ligne(): string;
}
