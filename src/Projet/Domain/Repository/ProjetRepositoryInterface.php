<?php

namespace App\Projet\Domain\Repository;

use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\StatutProjet;
use App\Projet\Domain\Model\VisibiliteProjet;

interface ProjetRepositoryInterface
{
    /**
     * Un projet hors de la visibilité du compte est traité comme inexistant.
     *
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getVisible(int $id, VisibiliteProjet $visibilite): Projet;

    /**
     * Le portefeuille est de taille modeste : on le charge en entier, la météo se calcule ensuite.
     *
     * @return list<Projet>
     */
    public function findVisibles(VisibiliteProjet $visibilite, ?StatutProjet $statut, ?int $uniteId, ?string $terme): array;

    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getJalon(int $projetId, int $jalonId): Jalon;

    public function save(Projet $projet): void;
}
