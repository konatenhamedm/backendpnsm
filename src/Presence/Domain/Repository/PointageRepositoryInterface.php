<?php

namespace App\Presence\Domain\Repository;

use App\Organisation\Domain\Entity\Agent;
use App\Presence\Domain\Entity\Pointage;

interface PointageRepositoryInterface
{
    public function findOneDuJour(Agent $agent, \DateTimeImmutable $jour): ?Pointage;

    /**
     * @return array<int, Pointage> pointages du jour, par identifiant d'agent
     */
    public function parAgentLe(\DateTimeImmutable $jour): array;

    /** Premier jour pointé (début du relevé), ou null. */
    public function premierJour(): ?\DateTimeImmutable;

    public function save(Pointage $pointage): void;
}
