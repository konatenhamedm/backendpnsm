<?php

namespace App\Personnel\Application\UseCase;

use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Personnel\Application\DTO\EvenementRequest;
use App\Personnel\Application\Service\PersonnelPresenter;
use App\Personnel\Domain\Entity\EvenementDossier;
use App\Personnel\Domain\Enum\StatutDemandeProfil;
use App\Personnel\Domain\Enum\TypeEvenement;
use App\Personnel\Domain\Repository\DossierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\ForbiddenException;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Dossier d'un agent : identité, retraite prévisionnelle, carrière, actes, formations et plan de développement.
 */
class DossierUseCase
{
    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly DossierRepositoryInterface $dossiers,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly PerimetreService $perimetre,
        private readonly ParametreService $parametres,
        private readonly PersonnelPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(Utilisateur $acteur, int $agentId): array
    {
        $agent = $this->agents->getById($agentId);
        $portee = $this->perimetre->portee($acteur);
        if (!$portee->couvreUnite($agent->getUnite()->getId()) && $portee->agentId !== $agent->getId()) {
            throw new ForbiddenException('Ce dossier ne fait pas partie de votre périmètre.');
        }

        return $this->dossier($agent);
    }

    /**
     * @return array<string, mixed>
     */
    public function monDossier(Utilisateur $acteur): array
    {
        return $this->dossier($this->agents->findOneByCompte($acteur) ?? throw new NotFoundException('Dossier agent du compte', (int) $acteur->getId()));
    }

    public function ajouter(int $agentId, EvenementRequest $d): array
    {
        $agent = $this->agents->getById($agentId);
        $piece = $d->fichierId ? $this->fichiers->getByUuid($d->fichierId) : null;
        $evenement = new EvenementDossier($agent, $d->type, $d->libelle, $d->dateEvenement, $d->detail ?: null, $piece);
        $this->dossiers->save($evenement);
        $this->audit->log('personnel.evenement_ajoute', 'Agent', $agentId, ['type' => $d->type->value, 'libelle' => $d->libelle]);

        return $this->presenter->evenement($evenement);
    }

    public function retirer(int $evenementId): void
    {
        $evenement = $this->dossiers->getEvenement($evenementId);
        $this->dossiers->supprimerEvenement($evenement);
        $this->audit->log('personnel.evenement_retire', 'Agent', $evenement->getAgent()->getId(), ['libelle' => $evenement->getLibelle()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dossier(Agent $agent): array
    {
        $parType = array_fill_keys(array_map(static fn (TypeEvenement $t) => $t->value, TypeEvenement::cases()), []);
        foreach ($this->dossiers->evenements($agent) as $e) {
            $parType[$e->getType()->value][] = $this->presenter->evenement($e);
        }
        $age = $this->parametres->getInt(ParametreCle::AGE_RETRAITE);
        $retraite = $agent->dateRetraite($age);
        $attente = $this->dossiers->demandes(StatutDemandeProfil::EN_ATTENTE, $agent)[0] ?? null;

        return [
            'agent' => $this->presenter->agent($agent),
            'retraite' => ['date' => $retraite->format('Y-m-d'), 'ageLegal' => $age, 'moisRestants' => max(0, (int) floor(((int) $retraite->format('U') - time()) / (30.44 * 86400)))],
            'evenements' => $parType,
            'demandeEnAttente' => $attente ? $this->presenter->demande($attente) : null,
        ];
    }
}
