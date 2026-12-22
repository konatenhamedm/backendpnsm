<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\SaveModeleCourrierRequest;
use App\Courrier\Domain\Entity\ModeleCourrier;
use App\Courrier\Domain\Enum\TypeCourrier;
use App\Courrier\Domain\Repository\ModeleCourrierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Modèles de courrier : chacun gère les siens ; un modèle partagé est proposé à tous, modifiable par son auteur et l'administration.
 */
class ModeleCourrierUseCase
{
    public function __construct(
        private readonly ModeleCourrierRepositoryInterface $modeles,
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(Utilisateur $acteur, ?string $usage): array
    {
        return array_map(fn (ModeleCourrier $m) => $this->reponse($m, $acteur), $this->modeles->visiblesPour($acteur, $usage));
    }

    /**
     * @return array<string, mixed>
     */
    public function enregistrer(?int $id, SaveModeleCourrierRequest $d, Utilisateur $acteur): array
    {
        TypeCourrier::tryFrom($d->type) !== null || throw new DomainException('Type de courrier inconnu.', 422);
        $champs = [$d->nom, $d->usage, $d->type, $d->priorite, $d->confidentiel, $d->objet ?: null, $d->correspondant ?: null, $d->destinataires, $d->corps ?: null, $d->partage];
        if ($id === null) {
            $modele = new ModeleCourrier(...$champs, auteur: $acteur);
        } else {
            $modele = $this->modeles->getById($id);
            $this->autoriser($modele, $acteur);
            $modele->modifier(...$champs);
        }
        $this->modeles->save($modele);
        $this->audit->log($id === null ? 'courrier.modele_cree' : 'courrier.modele_modifie', 'ModeleCourrier', $modele->getId(), ['nom' => $modele->getNom()]);

        return $this->reponse($modele, $acteur);
    }

    public function supprimer(int $id, Utilisateur $acteur): void
    {
        $modele = $this->modeles->getById($id);
        $this->autoriser($modele, $acteur);
        $this->modeles->remove($modele);
        $this->audit->log('courrier.modele_supprime', 'ModeleCourrier', $id, ['nom' => $modele->getNom()]);
    }

    private function autoriser(ModeleCourrier $m, Utilisateur $acteur): void
    {
        $m->getAuteur() === $acteur || $this->permissions->peut($acteur, ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)
            || throw new ForbiddenException('Seul l\'auteur du modèle (ou l\'administration) le modifie.');
    }

    /**
     * @return array<string, mixed>
     */
    private function reponse(ModeleCourrier $m, Utilisateur $acteur): array
    {
        return [
            'id' => $m->getId(), 'nom' => $m->getNom(), 'usage' => $m->getUsage(), 'type' => $m->getType(), 'priorite' => $m->getPriorite(), 'confidentiel' => $m->isConfidentiel(),
            'objet' => $m->getObjet(), 'correspondant' => $m->getCorrespondant(), 'destinataires' => $m->getDestinataires(), 'corps' => $m->getCorps(), 'partage' => $m->isPartage(),
            'auteur' => $m->getAuteur()->getNomComplet(), 'estAuteur' => $m->getAuteur() === $acteur,
            'modifiable' => $m->getAuteur() === $acteur || $this->permissions->peut($acteur, ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER),
        ];
    }
}
