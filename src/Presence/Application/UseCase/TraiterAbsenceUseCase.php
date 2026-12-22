<?php

namespace App\Presence\Application\UseCase;

use App\Presence\Application\DTO\AbsenceResponse;
use App\Presence\Application\DTO\AvisRequest;
use App\Presence\Application\Service\AbsenceActionService;
use App\Presence\Domain\Repository\AbsenceRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Avis, vérification, décision et annulation d'une demande d'absence.
 */
class TraiterAbsenceUseCase
{
    public function __construct(
        private readonly AbsenceRepositoryInterface $absences,
        private readonly AbsenceActionService $actions,
        private readonly ConsulterAbsencesUseCase $consulter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, string $action, Utilisateur $acteur, ?string $motif = null, ?AvisRequest $avis = null): AbsenceResponse
    {
        $absence = $this->consulter->visible($id, $acteur);
        if ($avis !== null) {
            $this->actions->autoriser($absence, 'avis', $acteur);
        }
        $this->actions->executer($absence, $action, $acteur, $motif ?? $avis?->commentaire);
        $avis !== null && $absence->donnerAvis($avis->favorable, $avis->commentaire);

        $this->absences->save($absence);
        $this->audit->log('absence.' . $action, 'Absence', $absence->getId(), ['statut' => $absence->getEtape()]);

        return AbsenceResponse::from($absence, $this->actions->disponibles($absence, $acteur));
    }
}
