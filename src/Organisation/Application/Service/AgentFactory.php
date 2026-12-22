<?php

namespace App\Organisation\Application\Service;

use App\Organisation\Application\DTO\Agent\SaveAgentRequest;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;

/**
 * Applique une demande de création ou de modification sur un agent, avec ses rattachements.
 */
class AgentFactory
{
    public function __construct(
        private readonly UniteRepositoryInterface $unites,
        private readonly AgentRepositoryInterface $agents,
        private readonly UtilisateurRepositoryInterface $utilisateurs,
    ) {
    }

    public function appliquer(?Agent $agent, SaveAgentRequest $demande): Agent
    {
        $existant = $this->agents->findOneByMatricule($demande->matricule);
        if ($existant !== null && $existant !== $agent) {
            throw new DomainException('Un agent existe déjà avec ce matricule.', 409);
        }

        $unite = $this->unites->getById($demande->uniteId);
        $compte = $demande->compteId !== null ? $this->utilisateurs->getById($demande->compteId) : null;
        $dateNaissance = $demande->dateNaissance ?? throw new DomainException('La date de naissance est obligatoire.');

        $agent ??= new Agent($demande->matricule, $demande->nom, $demande->prenoms, $unite, $demande->statut, $demande->site, $dateNaissance);

        return $agent
            ->modifier(
                $demande->nom,
                $demande->prenoms,
                $unite,
                $demande->statut,
                $demande->site,
                $dateNaissance,
                $demande->fonction,
                $demande->categorie,
                $demande->grade,
                $demande->corps,
                $demande->dateEntreeProgramme,
                $demande->email,
                $demande->telephone,
            )
            ->rattacherCompte($compte);
    }
}
