<?php

namespace App\Presence\Application\UseCase;

use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\CalendrierService;
use App\Circuit\Application\Service\CircuitEngine;
use App\Presence\Application\DTO\AbsenceResponse;
use App\Presence\Application\DTO\DemanderAbsenceRequest;
use App\Presence\Application\Service\AbsenceNotifier;
use App\Presence\Domain\Entity\Absence;
use App\Presence\Domain\Enum\TypeAbsence;
use App\Presence\Domain\Repository\AbsenceRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;

/**
 * Demande de l'agent pour lui-même. Un arrêt de travail, justifié, est accordé dès son dépôt.
 */
class DemanderAbsenceUseCase
{
    public function __construct(
        private readonly AbsenceRepositoryInterface $absences,
        private readonly AgentRepositoryInterface $agents,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly CalendrierService $calendrier,
        private readonly CircuitEngine $engine,
        private readonly AbsenceNotifier $notifier,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(DemanderAbsenceRequest $d, Utilisateur $acteur): AbsenceResponse
    {
        $agent = $this->agents->findOneByCompte($acteur)
            ?? throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent.', 422);
        $debut = $d->dateDebut->setTime(0, 0);
        $fin = $d->dateFin->setTime(0, 0);

        $nbJours = $this->calendrier->joursOuvresEntre($debut->modify('-1 day'), $fin);
        $nbJours > 0 || throw new DomainException('La période ne couvre aucun jour ouvré.', 422);
        $arret = $d->type === TypeAbsence::ARRET_TRAVAIL;
        !$arret || $d->justificatifId !== null || throw new DomainException('Un arrêt de travail se dépose avec son justificatif.', 422);
        !$this->absences->existeChevauchement($agent, $debut, $fin) || throw new DomainException('Une demande existe déjà sur cette période.', 409);

        $justificatif = $d->justificatifId !== null ? $this->fichiers->getByUuid($d->justificatifId) : null;
        $absence = new Absence($agent, $acteur, $d->type, $debut, $fin, $nbJours, $d->motif, $justificatif);
        $this->absences->save($absence);

        if ($arret) {
            $this->engine->appliquerSysteme($absence, 'accorder_arret');
        } else {
            $this->notifier->pourSoumission($absence, $acteur);
        }
        $this->absences->save($absence);
        $this->audit->log('absence.demandee', 'Absence', $absence->getId(), ['type' => $d->type->value, 'jours' => $nbJours]);

        return AbsenceResponse::from($absence);
    }
}
