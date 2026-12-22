<?php

namespace App\Personnel\Application\UseCase;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Personnel\Application\DTO\DemandeProfilRequest;
use App\Personnel\Application\Service\PersonnelPresenter;
use App\Personnel\Domain\Entity\DemandeProfil;
use App\Personnel\Domain\Enum\StatutDemandeProfil;
use App\Personnel\Domain\Repository\DossierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Mise à jour de profil : l'agent la demande, les ressources humaines la valident (alors seulement elle s'applique) ou la refusent.
 */
class DemandeProfilUseCase
{
    public function __construct(
        private readonly DossierRepositoryInterface $dossiers,
        private readonly AgentRepositoryInterface $agents,
        private readonly DestinatairesService $roles,
        private readonly Notifier $notifier,
        private readonly PersonnelPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function soumettre(Utilisateur $acteur, DemandeProfilRequest $d): array
    {
        $agent = $this->agents->findOneByCompte($acteur) ?? throw new NotFoundException('Dossier agent du compte', (int) $acteur->getId());
        $changements = array_filter(['email' => $d->email, 'telephone' => $d->telephone], static fn (?string $v) => $v !== null && $v !== '');
        $changements !== [] || throw new DomainException('Indiquez au moins une information à modifier.', 422);
        $this->dossiers->demandes(StatutDemandeProfil::EN_ATTENTE, $agent) === [] || throw new DomainException('Une demande est déjà en attente de validation.', 409);

        $demande = new DemandeProfil($agent, $changements);
        $this->dossiers->save($demande);
        $this->notifier->envoyer($this->roles->pourRoles([RoleCode::RH]), RubriqueNotification::RH, 'Mise à jour de profil à valider',
            sprintf('%s %s demande la mise à jour de son profil.', $agent->getPrenoms(), $agent->getNom()), '/personnel');
        $this->notifier->flush();

        return $this->presenter->demande($demande);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(?StatutDemandeProfil $statut): array
    {
        return array_map($this->presenter->demande(...), $this->dossiers->demandes($statut, null));
    }

    /**
     * @return array<string, mixed>
     */
    public function valider(int $id, Utilisateur $acteur): array
    {
        $demande = $this->dossiers->getDemande($id);
        $demande->traiter(StatutDemandeProfil::VALIDEE, $acteur, null);

        $agent = $demande->getAgent();
        $c = $demande->getChangements();
        $agent->modifier($agent->getNom(), $agent->getPrenoms(), $agent->getUnite(), $agent->getStatut(), $agent->getSite(), $agent->getDateNaissance(), $agent->getFonction(), $agent->getCategorie(), $agent->getGrade(), $agent->getCorps(),
            $agent->getDateEntreeProgramme(), $c['email'] ?? $agent->getEmail(), $c['telephone'] ?? $agent->getTelephone());
        $this->agents->save($agent);
        $this->dossiers->save($demande);
        $this->prevenir($demande, 'Votre mise à jour de profil est validée', 'Vos informations ont été mises à jour.');
        $this->audit->log('personnel.profil_valide', 'Agent', $agent->getId(), $c);

        return $this->presenter->demande($demande);
    }

    /**
     * @return array<string, mixed>
     */
    public function refuser(int $id, string $motif, Utilisateur $acteur): array
    {
        $demande = $this->dossiers->getDemande($id);
        $demande->traiter(StatutDemandeProfil::REFUSEE, $acteur, $motif);
        $this->dossiers->save($demande);
        $this->prevenir($demande, 'Votre mise à jour de profil est refusée', $motif);
        $this->audit->log('personnel.profil_refuse', 'Agent', $demande->getAgent()->getId(), ['motif' => $motif]);

        return $this->presenter->demande($demande);
    }

    private function prevenir(DemandeProfil $demande, string $titre, string $message): void
    {
        $compte = $demande->getAgent()->getCompte();
        if ($compte !== null) {
            $this->notifier->envoyer([$compte], RubriqueNotification::RH, $titre, $message, '/mon-dossier');
            $this->notifier->flush();
        }
    }
}
