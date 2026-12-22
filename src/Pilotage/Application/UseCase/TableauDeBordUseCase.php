<?php

namespace App\Pilotage\Application\UseCase;

use App\Accueil\Domain\Repository\RendezVousRepositoryInterface;
use App\Accueil\Domain\Repository\VisiteurRepositoryInterface;
use App\Guichet\Application\UseCase\GestionDemandesUseCase;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Shared\Application\Service\PageRequest;

/**
 * Blocs du tableau de bord qui n'ont pas d'écran de liste propre : parapheur, guichet, accueil, rendez-vous.
 * Les indicateurs courriers, missions, présences, réunions, projets et rapports viennent de leurs propres modules.
 * Un bloc n'est renvoyé que si le compte peut lire le module concerné.
 */
class TableauDeBordUseCase
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly ParapheurUseCase $parapheur,
        private readonly GestionDemandesUseCase $demandes,
        private readonly VisiteurRepositoryInterface $visiteurs,
        private readonly RendezVousRepositoryInterface $rendezVous,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(Utilisateur $acteur): array
    {
        $peutLire = fn (ModuleCode $m) => $this->permissions->peut($acteur, $m, PermissionAction::LIRE);
        $un = new PageRequest(1, 1);
        $blocs = ['parapheur' => $this->parapheur->compter($acteur)];

        if ($peutLire(ModuleCode::GUICHET)) {
            $blocs['guichet'] = [
                'aQualifier' => $this->demandes->lister($un, null, null, null, true, false, null)->total,
                'enRetard' => $this->demandes->lister($un, null, null, null, false, true, null)->total,
            ];
        }
        if ($peutLire(ModuleCode::ACCUEIL)) {
            $jour = $this->visiteurs->duJour(new \DateTimeImmutable());
            $blocs['accueil'] = [
                'visiteursEnAttente' => \count(array_filter($jour, static fn ($v) => $v->estPresent() && $v->getReponse()->value === 'EN_ATTENTE')),
                'demandesRendezVous' => \count($this->rendezVous->demandes()),
            ];
        }

        return $blocs;
    }
}
