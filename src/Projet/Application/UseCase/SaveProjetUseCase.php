<?php

namespace App\Projet\Application\UseCase;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Projet\Application\DTO\SaveProjetRequest;
use App\Projet\Application\Service\ProjetActionService;
use App\Projet\Application\Service\ProjetPresenter;
use App\Projet\Application\Service\ProjetVisibiliteService;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Repository\ProjetRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Crée un projet (id null) dans le pôle du créateur, ou modifie sa fiche tant qu'il n'est pas terminé.
 */
class SaveProjetUseCase
{
    public function __construct(
        private readonly ProjetRepositoryInterface $projets,
        private readonly AgentRepositoryInterface $agents,
        private readonly ReferentielService $referentiels,
        private readonly NumerotationService $numerotation,
        private readonly ProjetVisibiliteService $visibilite,
        private readonly ProjetActionService $actions,
        private readonly ProjetPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(?int $id, SaveProjetRequest $d, Utilisateur $acteur): array
    {
        $moi = $this->agents->findOneByCompte($acteur);
        $actuel = $id !== null ? $this->projets->getVisible($id, $this->visibilite->pour($acteur)) : null;
        // Tout est contrôlé avant de consommer un numéro de référence.
        $d->pilier === null || $d->pilier === $actuel?->getPilier() || $this->referentiels->exiger(CodeReferentiel::PILIER_STRATEGIQUE, $d->pilier);
        if ($id === null) {
            $moi !== null || throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent : impossible de créer un projet.', 422);
            $responsable = $d->responsableId !== null ? $this->agents->getById($d->responsableId) : $moi;
            $projet = new Projet($this->numerotation->prochaine(TypeReference::PROJET), $moi->getUnite(), $responsable, $acteur);
        } else {
            $projet = $actuel;
            $this->actions->peutModifierFiche($projet, $acteur) || throw new ForbiddenException('Seuls le responsable du projet et son pôle modifient la fiche d\'un projet non terminé.');
        }

        $responsable = $d->responsableId !== null ? $this->agents->getById($d->responsableId) : $projet->getResponsable();
        $projet->decrire($d->titre, $d->description, $d->financeur, $d->budget, $d->dateDebut->setTime(0, 0), $d->dateFin->setTime(0, 0), $d->pilier, $responsable);
        $projet->composerMembres(array_map($this->agents->getById(...), array_values(array_unique($d->membreIds))));

        $this->projets->save($projet);
        $this->audit->log($id === null ? 'projet.cree' : 'projet.modifie', 'Projet', $projet->getId(), ['reference' => $projet->getReference()]);

        return $this->presenter->detail($projet, $acteur);
    }
}
