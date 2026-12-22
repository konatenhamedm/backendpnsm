<?php

namespace App\Courrier\Domain\Model;

/**
 * Ce qu'un compte a le droit de voir : tout (programme), certaines unités, ses propres dossiers.
 * Les courriers confidentiels restent réservés à la Direction, au secrétariat central et aux personnes imputées.
 */
final readonly class VisibiliteCourrier
{
    /**
     * @param list<int> $uniteIds
     */
    public function __construct(
        public int $utilisateurId,
        public ?int $agentId,
        public array $uniteIds,
        public bool $programme,
        public bool $direction,
    ) {
    }
}
