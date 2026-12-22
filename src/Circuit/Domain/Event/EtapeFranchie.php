<?php

namespace App\Circuit\Domain\Event;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Circuit\Domain\Model\Transition;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Publié à chaque passage d'étape : point d'accroche des notifications et des archives.
 */
final readonly class EtapeFranchie
{
    public function __construct(public CircuitSujet $sujet, public Transition $transition, public ?Utilisateur $acteur, public ?string $motif = null)
    {
    }
}
