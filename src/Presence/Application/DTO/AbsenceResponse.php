<?php

namespace App\Presence\Application\DTO;

use App\Presence\Domain\Entity\Absence;

/**
 * Demande d'absence ; `actions` = ce que l'utilisateur peut faire maintenant (vide en liste).
 */
final readonly class AbsenceResponse
{
    /**
     * @param list<string> $actions
     */
    public function __construct(
        public int $id,
        public string $type,
        public string $statut,
        public int $agentId,
        public string $agent,
        public string $pole,
        public string $dateDebut,
        public string $dateFin,
        public int $nbJours,
        public ?string $motif,
        public bool $justificatif,
        public ?bool $avisFavorable,
        public ?string $avisCommentaire,
        public ?string $motifFin,
        public array $actions = [],
    ) {
    }

    /**
     * @param list<string> $actions
     */
    public static function from(Absence $a, array $actions = []): self
    {
        $agent = $a->getAgent();

        return new self(
            (int) $a->getId(), $a->getType()->value, $a->getStatut()->value, (int) $agent->getId(), $agent->getPrenoms() . ' ' . $agent->getNom(), $agent->getUnite()->getNom(),
            $a->getDateDebut()->format('Y-m-d'), $a->getDateFin()->format('Y-m-d'), $a->getNbJours(), $a->getMotif(), $a->getJustificatif() !== null,
            $a->getAvisFavorable(), $a->getAvisCommentaire(), $a->getMotifFin(), $actions,
        );
    }
}
