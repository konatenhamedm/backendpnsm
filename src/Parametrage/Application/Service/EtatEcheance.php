<?php

namespace App\Parametrage\Application\Service;

/**
 * Situation d'un dossier par rapport à son échéance : couleur, libellé et escalade éventuelle.
 */
final readonly class EtatEcheance
{
    public const VERT = 'VERT';
    public const ORANGE = 'ORANGE';
    public const ROUGE = 'ROUGE';
    public const GRIS = 'GRIS';

    public function __construct(
        public string $couleur,
        public string $libelle,
        public ?int $joursRestants = null,
        public bool $escalade = false,
    ) {
    }
}
