<?php

namespace App\Mission\Application\Service;

use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Model\VisibiliteMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;

/**
 * Baromètre des rapports de mission, par pôle puis par chef de mission :
 * validé (mission clôturée), rendu, à rendre, en retard (échéance dépassée sans dépôt).
 */
class BarometreMissionService
{
    private const VIDE = ['valides' => 0, 'rendus' => 0, 'aRendre' => 0, 'enRetard' => 0];

    public function __construct(private readonly MissionRepositoryInterface $missions)
    {
    }

    /**
     * @return array{total: array<string, int>, poles: list<array<string, mixed>>}
     */
    public function calculer(VisibiliteMission $visibilite, ?\DateTimeImmutable $maintenant = null): array
    {
        $jour = ($maintenant ?? new \DateTimeImmutable())->setTime(0, 0);
        $total = self::VIDE;
        $poles = [];

        foreach ($this->missions->findOrdresSignes($visibilite) as $mission) {
            $categorie = $this->categorie($mission, $jour);
            $pole = $mission->getUnite()->getNom();
            $agent = $mission->getChef() ? $mission->getChef()->getAgent()->getPrenoms() . ' ' . $mission->getChef()->getAgent()->getNom() : 'Sans chef';

            ++$total[$categorie];
            $poles[$pole] ??= ['pole' => $pole] + self::VIDE + ['agents' => []];
            ++$poles[$pole][$categorie];
            $poles[$pole]['agents'][$agent] ??= ['agent' => $agent] + self::VIDE;
            ++$poles[$pole]['agents'][$agent][$categorie];
        }

        return ['total' => $total, 'poles' => array_values(array_map(static fn (array $p) => [...$p, 'agents' => array_values($p['agents'])], $poles))];
    }

    private function categorie(Mission $mission, \DateTimeImmutable $jour): string
    {
        return match (true) {
            $mission->getStatut() === StatutMission::CLOTUREE => 'valides',
            $mission->getRapportDeposeAt() !== null => 'rendus',
            $mission->getStatut() === StatutMission::TERMINEE && $mission->getRapportEcheance() !== null && $jour > $mission->getRapportEcheance() => 'enRetard',
            default => 'aRendre',
        };
    }
}
