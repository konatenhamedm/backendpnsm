<?php

namespace App\Rapport\Application\UseCase;

use App\Rapport\Application\Service\RapportActionService;
use App\Rapport\Application\Service\RapportPresenter;
use App\Rapport\Application\Service\RapportVisibiliteService;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Actions de circuit sur un rapport (soumettre, valider, consolider, contrôler, rejeter, archiver…).
 */
class ActionRapportUseCase
{
    public function __construct(
        private readonly RapportRepositoryInterface $rapports,
        private readonly RapportVisibiliteService $visibilite,
        private readonly RapportActionService $actions,
        private readonly RapportPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(int $id, string $action, Utilisateur $acteur, ?string $motif): array
    {
        $rapport = $this->rapports->getVisible($id, $this->visibilite->pour($acteur));
        $this->actions->executer($rapport, $action, $acteur, $motif);

        $this->rapports->save($rapport);
        $this->audit->log('rapport.' . $action, 'Rapport', $rapport->getId(), ['reference' => $rapport->getReference(), 'statut' => $rapport->getEtape()]);

        return $this->presenter->detail($rapport, $acteur);
    }
}
