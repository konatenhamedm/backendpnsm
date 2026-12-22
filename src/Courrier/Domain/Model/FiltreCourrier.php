<?php

namespace App\Courrier\Domain\Model;

use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\SourceCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;

/**
 * Critères de la liste des courriers. Les onglets : a_traiter, mon_pole, tous, en_retard, depart.
 * Période : date d'enregistrement ; pôle : unité à laquelle le courrier est imputé.
 */
final readonly class FiltreCourrier
{
    /**
     * @param list<string> $etapesArrivee étapes où l'acteur détient une action (circuit arrivée)
     * @param list<string> $etapesDepart idem pour le circuit départ
     */
    public function __construct(
        public string $onglet = 'tous',
        public ?StatutCourrier $statut = null,
        public ?PrioriteCourrier $priorite = null,
        public ?SourceCourrier $source = null,
        public ?string $terme = null,
        public ?\DateTimeImmutable $du = null,
        public ?\DateTimeImmutable $au = null,
        public ?int $uniteId = null,
        public array $etapesArrivee = [],
        public array $etapesDepart = [],
    ) {
    }
}
