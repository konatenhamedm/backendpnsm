<?php

namespace App\Courrier\Application\DTO;

/**
 * Fiche complète d'un courrier : informations, imputations, historique et boutons disponibles.
 */
final readonly class CourrierDetailResponse
{
    /**
     * @param list<array<string, mixed>> $imputations
     * @param list<array<string, mixed>> $historique
     * @param list<string> $destinataires
     * @param list<string> $actions actions que le compte connecté peut lancer maintenant
     * @param array{id: string, nom: string, mime: string, taille: int}|null $scan
     * @param array{par: string, le: string, code: string}|null $signature
     */
    public function __construct(
        public CourrierResponse $courrier,
        public ?string $referenceExterne,
        public ?string $dateOrigine,
        public array $destinataires,
        public int $nombrePieces,
        public ?string $corps,
        public ?string $courrierOrigine,
        public ?string $motifFin,
        public ?array $scan,
        public ?array $signature,
        public array $imputations,
        public array $historique,
        public array $actions,
        public bool $peutRediger,
    ) {
    }
}
