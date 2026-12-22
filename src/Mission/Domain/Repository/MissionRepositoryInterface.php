<?php

namespace App\Mission\Domain\Repository;

use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Model\FiltreMission;
use App\Mission\Domain\Model\VisibiliteMission;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface MissionRepositoryInterface
{
    /**
     * Une mission hors de la visibilité du compte est traitée comme inexistante.
     *
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getVisible(int $id, VisibiliteMission $visibilite): Mission;

    public function search(FiltreMission $filtre, VisibiliteMission $visibilite, int $offset, int $limit): Paginator;

    /**
     * Missions à ordre signé visibles du compte, pour le baromètre des rapports.
     *
     * @return list<Mission>
     */
    public function findOrdresSignes(VisibiliteMission $visibilite): array;

    /**
     * @param list<StatutMission> $statuts
     *
     * @return list<Mission>
     */
    public function findParStatuts(array $statuts): array;

    /**
     * Agents dont l'équipe a un ordre de mission signé couvrant ce jour.
     *
     * @return array<int, \App\Mission\Domain\Enum\TypeMission> type de mission, par identifiant d'agent
     */
    public function agentsEnMissionLe(\DateTimeImmutable $jour): array;

    public function save(Mission $mission): void;
}
