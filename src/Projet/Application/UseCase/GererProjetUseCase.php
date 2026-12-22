<?php

namespace App\Projet\Application\UseCase;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Projet\Application\DTO\AvancerJalonRequest;
use App\Projet\Application\DTO\JalonRequest;
use App\Projet\Application\DTO\LienRequest;
use App\Projet\Application\Service\LiensProjetService;
use App\Projet\Application\Service\ProjetActionService;
use App\Projet\Application\Service\ProjetNotifier;
use App\Projet\Application\Service\ProjetPresenter;
use App\Projet\Application\Service\ProjetVisibiliteService;
use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\StatutProjet;
use App\Projet\Domain\Repository\ProjetRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Vie d'un projet : démarrer, suspendre, clôturer ; jalons (ajout, modification, avancement) ; liens vers missions, réunions, rapports.
 */
class GererProjetUseCase
{
    public function __construct(
        private readonly ProjetRepositoryInterface $projets,
        private readonly AgentRepositoryInterface $agents,
        private readonly ProjetVisibiliteService $visibilite,
        private readonly ProjetActionService $actions,
        private readonly LiensProjetService $liens,
        private readonly ProjetNotifier $notifier,
        private readonly ProjetPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function action(int $id, string $action, Utilisateur $acteur, ?string $motif): array
    {
        $projet = $this->charger($id, $acteur);
        $this->actions->executer($projet, $action, $acteur, $motif);

        return $this->enregistrer($projet, 'projet.' . $action, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function ajouterJalon(int $id, JalonRequest $d, Utilisateur $acteur): array
    {
        $projet = $this->chargerModifiable($id, $acteur);
        $this->actions->peutFixerPoids($projet, $acteur) || throw new ForbiddenException('Les poids des jalons sont fixés par la Direction.');
        $this->verifier($projet, $d, $projet->poidsTotal());

        $jalon = new Jalon($projet, $d->libelle, $d->poids, $d->echeance->setTime(0, 0), $this->responsable($d));
        $projet->ajouterJalon($jalon);
        $this->notifier->jalonConfie($projet, $jalon, $acteur);

        return $this->enregistrer($projet, 'projet.jalon_ajoute', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function modifierJalon(int $id, int $jalonId, JalonRequest $d, Utilisateur $acteur): array
    {
        $projet = $this->chargerModifiable($id, $acteur);
        $jalon = $this->projets->getJalon($id, $jalonId);
        $jalon->getPoids() === $d->poids || $this->actions->peutFixerPoids($projet, $acteur) || throw new ForbiddenException('Les poids des jalons sont fixés par la Direction.');
        $this->verifier($projet, $d, $projet->poidsTotal() - $jalon->getPoids());

        $nouveauResponsable = $d->responsableId !== null && $d->responsableId !== $jalon->getResponsable()?->getId();
        $jalon->modifier($d->libelle, $d->poids, $d->echeance->setTime(0, 0), $this->responsable($d));
        $nouveauResponsable && $this->notifier->jalonConfie($projet, $jalon, $acteur);

        return $this->enregistrer($projet, 'projet.jalon_modifie', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function retirerJalon(int $id, int $jalonId, Utilisateur $acteur): array
    {
        $projet = $this->chargerModifiable($id, $acteur);
        $jalon = $this->projets->getJalon($id, $jalonId);
        $jalon->getStatut()->fraction() === 0.0 || throw new DomainException('Un jalon commencé ne se retire pas.', 409);
        $projet->retirerJalon($jalon);

        return $this->enregistrer($projet, 'projet.jalon_retire', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function avancerJalon(int $id, int $jalonId, AvancerJalonRequest $d, Utilisateur $acteur): array
    {
        $projet = $this->charger($id, $acteur);
        $jalon = $this->projets->getJalon($id, $jalonId);
        $this->actions->peutAvancerJalon($projet, $jalon, $acteur) || throw new ForbiddenException('Seuls le responsable du jalon et celui du projet le mettent à jour.');
        $projet->getStatut() === StatutProjet::EN_COURS || throw new DomainException('Les jalons se mettent à jour quand le projet est en cours.', 409);

        $jalon->avancer($d->statut, new \DateTimeImmutable());

        return $this->enregistrer($projet, 'projet.jalon_avance', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function lier(int $id, LienRequest $d, Utilisateur $acteur): array
    {
        $projet = $this->chargerModifiable($id, $acteur);
        $this->liens->resoudre($d->type, $d->objetId, $acteur);
        $projet->lier($d->type, $d->objetId);

        return $this->enregistrer($projet, 'projet.lien_ajoute', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function delier(int $id, int $lienId, Utilisateur $acteur): array
    {
        $projet = $this->chargerModifiable($id, $acteur);
        $projet->delier($lienId);

        return $this->enregistrer($projet, 'projet.lien_retire', $acteur);
    }

    private function charger(int $id, Utilisateur $acteur): Projet
    {
        return $this->projets->getVisible($id, $this->visibilite->pour($acteur));
    }

    private function chargerModifiable(int $id, Utilisateur $acteur): Projet
    {
        $projet = $this->charger($id, $acteur);
        $this->actions->peutModifierFiche($projet, $acteur) || throw new ForbiddenException('Seuls le responsable du projet et son pôle modifient un projet non terminé.');

        return $projet;
    }

    /** Le total des poids ne dépasse pas 100 %, et l'échéance reste dans la durée du projet. */
    private function verifier(Projet $projet, JalonRequest $d, int $autres): void
    {
        $autres + $d->poids <= 100 || throw new DomainException(sprintf('Le total des poids dépasserait 100 %% (déjà %d %%).', $autres), 422);
        $echeance = $d->echeance->setTime(0, 0);
        ($echeance >= $projet->getDateDebut() && $echeance <= $projet->getDateFin()) || throw new DomainException('L\'échéance d\'un jalon doit tomber pendant le projet.', 422);
    }

    private function responsable(JalonRequest $d): ?\App\Organisation\Domain\Entity\Agent
    {
        return $d->responsableId !== null ? $this->agents->getById($d->responsableId) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function enregistrer(Projet $projet, string $action, Utilisateur $acteur): array
    {
        $this->projets->save($projet);
        $this->audit->log($action, 'Projet', $projet->getId(), ['reference' => $projet->getReference(), 'statut' => $projet->getEtape()]);

        return $this->presenter->detail($projet, $acteur);
    }
}
