<?php

namespace App\Accueil\Domain\Repository;

use App\Accueil\Domain\Entity\RendezVous;

interface RendezVousRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): RendezVous;

    /**
     * Rendez-vous qui occupent l'agenda entre deux dates ; $agentIds null = tous les agendas.
     *
     * @param list<int>|null $agentIds
     *
     * @return list<RendezVous>
     */
    public function entre(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?array $agentIds): array;

    /**
     * Demandes du guichet public en attente de confirmation.
     *
     * @return list<RendezVous>
     */
    public function demandes(): array;

    public function save(RendezVous $rendezVous): void;
}
