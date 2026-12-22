<?php

namespace App\Personnel\Domain\Repository;

use App\Organisation\Domain\Entity\Agent;
use App\Personnel\Domain\Entity\DemandeProfil;
use App\Personnel\Domain\Entity\EvenementDossier;
use App\Personnel\Domain\Enum\StatutDemandeProfil;

/**
 * Pièces du dossier d'un agent : événements et demandes de mise à jour de profil.
 */
interface DossierRepositoryInterface
{
    /**
     * @return list<EvenementDossier>
     */
    public function evenements(Agent $agent): array;

    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getEvenement(int $id): EvenementDossier;

    public function supprimerEvenement(EvenementDossier $evenement): void;

    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getDemande(int $id): DemandeProfil;

    /**
     * @return list<DemandeProfil>
     */
    public function demandes(?StatutDemandeProfil $statut, ?Agent $agent): array;

    public function save(EvenementDossier|DemandeProfil $element): void;
}
