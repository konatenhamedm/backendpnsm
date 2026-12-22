<?php

namespace App\Presence\Domain\Repository;

use App\Organisation\Domain\Entity\Agent;
use App\Presence\Domain\Entity\Absence;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Presence\Domain\Model\FiltreAbsence;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface AbsenceRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Absence;

    /**
     * Demandes visibles : celles du compte, des unités couvertes, ou toutes ($uniteIds null).
     *
     * @param list<int>|null $uniteIds
     * @param list<string> $statutsActionnables étapes où le compte détient une action (onglet « à traiter »)
     */
    public function search(FiltreAbsence $filtre, int $utilisateurId, ?int $agentId, ?array $uniteIds, array $statutsActionnables, int $offset, int $limit): Paginator;

    /**
     * @return array<int, \App\Presence\Domain\Enum\TypeAbsence> agents en absence accordée ce jour-là
     */
    public function agentsAbsentsLe(\DateTimeImmutable $jour): array;

    public function existeChevauchement(Agent $agent, \DateTimeImmutable $debut, \DateTimeImmutable $fin): bool;

    /** Jours ouvrés de congé déjà accordés ou en cours d'instruction sur l'année civile. */
    public function joursDeCongeAnnee(Agent $agent, int $annee, bool $accordeesSeulement): int;

    public function save(Absence $absence): void;
}
