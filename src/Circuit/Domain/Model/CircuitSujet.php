<?php

namespace App\Circuit\Domain\Model;

use App\Security\Domain\Entity\Utilisateur;

/**
 * Dossier qui suit un circuit (courrier, mission, rapport…).
 */
interface CircuitSujet
{
    public function getId(): ?int;

    public function codeCircuit(): string;

    public function getEtape(): string;

    public function changerEtape(string $etape): void;

    public function getCreateur(): ?Utilisateur;
}
