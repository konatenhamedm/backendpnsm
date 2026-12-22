<?php

namespace App\Personnel\Application\UseCase;

use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Personnel\Application\DTO\SaveStageRequest;
use App\Personnel\Application\Service\PersonnelPresenter;
use App\Personnel\Domain\Entity\Stage;
use App\Personnel\Domain\Enum\StatutStage;
use App\Personnel\Domain\Repository\StageRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Suivi des stagiaires : accueil, rapport de stage, clôture. Chacun ne voit que son pôle ; le stagiaire, son propre stage.
 */
class StageUseCase
{
    public function __construct(
        private readonly StageRepositoryInterface $stages,
        private readonly AgentRepositoryInterface $agents,
        private readonly UniteRepositoryInterface $unites,
        private readonly UtilisateurRepositoryInterface $comptes,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly PerimetreService $perimetre,
        private readonly Notifier $notifier,
        private readonly PersonnelPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $page, ?string $terme, ?StatutStage $statut, ?int $uniteId): Page
    {
        $portee = $this->perimetre->portee($acteur);

        return Page::fromPaginator(
            $this->stages->search($terme, $statut, $uniteId, $portee->programme ? null : $portee->uniteIds, $acteur->getId(), $page->offset(), $page->limit),
            $page->page, $page->limit, $this->presenter->stage(...),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(Utilisateur $acteur, int $id): array
    {
        $stage = $this->stages->getById($id);
        $this->controlerAcces($acteur, $stage);

        return $this->presenter->stage($stage);
    }

    /**
     * @return array<string, mixed>
     */
    public function enregistrer(?int $id, SaveStageRequest $d): array
    {
        $champs = [
            $d->nom, $d->prenoms, $d->email ?: null, $d->ecole, $d->theme, $this->unites->getById($d->uniteId), $this->agents->getById($d->encadrantId),
            $d->debut, $d->fin, $d->compteId !== null ? $this->comptes->getById($d->compteId) : null,
        ];
        $stage = $id === null ? new Stage(...$champs) : $this->stages->getById($id)->modifier(...$champs);
        $this->stages->save($stage);
        $this->audit->log($id === null ? 'stage.accueilli' : 'stage.modifie', 'Stage', $stage->getId(), ['stagiaire' => $stage->getNom()]);
        if ($id === null && $stage->getEncadrant()->getCompte() !== null) {
            $this->notifier->envoyer([$stage->getEncadrant()->getCompte()], RubriqueNotification::RH, 'Nouveau stagiaire à encadrer',
                sprintf('%s %s (%s) : %s.', $stage->getPrenoms(), $stage->getNom(), $stage->getEcole(), $stage->getTheme()), '/personnel');
            $this->notifier->flush();
        }

        return $this->presenter->stage($stage);
    }

    /**
     * @return array<string, mixed>
     */
    public function deposerRapport(Utilisateur $acteur, int $id, string $fichierId): array
    {
        $stage = $this->stages->getById($id);
        $this->controlerAcces($acteur, $stage);
        $stage->deposerRapport($this->fichiers->getByUuid($fichierId));
        $this->stages->save($stage);
        $this->audit->log('stage.rapport_depose', 'Stage', $stage->getId(), []);

        return $this->presenter->stage($stage);
    }

    /**
     * @return array<string, mixed>
     */
    public function cloturer(int $id): array
    {
        $stage = $this->stages->getById($id);
        $stage->cloturer();
        $stage->getCompte() === null || $this->comptes->save($stage->getCompte());
        $this->stages->save($stage);
        $this->audit->log('stage.clos', 'Stage', $stage->getId(), []);

        return $this->presenter->stage($stage);
    }

    private function controlerAcces(Utilisateur $acteur, Stage $stage): void
    {
        $portee = $this->perimetre->portee($acteur);
        if (!$portee->couvreUnite($stage->getUnite()->getId()) && $stage->getCompte()?->getId() !== $acteur->getId()) {
            throw new ForbiddenException('Ce stage ne fait pas partie de votre périmètre.');
        }
    }
}
