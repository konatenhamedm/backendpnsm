<?php

namespace App\Organisation\Domain\Repository;

use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Model\FiltreAgent;
use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface AgentRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Agent;

    public function findOneByMatricule(string $matricule): ?Agent;

    public function findOneByCompte(Utilisateur $compte): ?Agent;

    /**
     * Recherche paginée. Visibilité : $uniteIds et $agentId (null = pas de restriction) ;
     * un agent est visible s'il appartient à l'une des unités ou s'il est l'agent indiqué.
     *
     * @param list<int>|null $uniteIds
     */
    public function search(FiltreAgent $filtre, ?array $uniteIds, ?int $agentId, int $offset, int $limit): Paginator;

    /**
     * Agents nés entre deux dates (pour repérer les départs à la retraite à venir).
     *
     * @return list<Agent>
     */
    public function findNesEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array;

    /**
     * Tous les agents d'une portée : unités couvertes et/ou agent précis ($uniteIds null : tous).
     *
     * @param list<int>|null $uniteIds
     *
     * @return list<Agent>
     */
    public function findPortee(?array $uniteIds, ?int $agentId): array;

    public function save(Agent $agent): void;
}
