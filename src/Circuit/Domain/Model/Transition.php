<?php

namespace App\Circuit\Domain\Model;

use App\Security\Domain\Enum\RoleCode;

/**
 * Passage d'une étape à une autre. Rôles vides : le circuit n'impose aucun rôle,
 * la règle propre au dossier (pilote, créateur…) est vérifiée par le module.
 */
final readonly class Transition
{
    /**
     * @param list<string> $depuis étapes de départ
     * @param list<RoleCode> $roles rôles autorisés
     */
    public function __construct(
        public string $action,
        public array $depuis,
        public string $vers,
        public array $roles = [],
        public bool $motifObligatoire = false,
        public bool $separationDesTaches = false,
    ) {
    }
}
