<?php

namespace App\Mission\Application\Service;

use App\Mission\Domain\Model\VisibiliteMission;
use App\Planification\Domain\Model\IndicateurBarometre;

final class MissionBarometre implements IndicateurBarometre
{
    public function __construct(private readonly BarometreMissionService $barometre)
    {
    }

    public function ligne(): string
    {
        $t = $this->barometre->calculer(new VisibiliteMission(0, null, [], true))['total'];

        return sprintf('Rapports de mission : %d validés, %d rendus, %d à rendre, %d en retard.', $t['valides'], $t['rendus'], $t['aRendre'], $t['enRetard']);
    }
}
