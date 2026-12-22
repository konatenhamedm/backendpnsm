<?php

namespace App\Security\Application\DTO\Utilisateur;

/**
 * Profil du compte connecté, avec ses droits : l'interface en déduit menus et boutons.
 */
final readonly class MeResponse
{
    /**
     * @param array<string, list<string>> $permissions code module => lettres d'actions permises
     */
    public function __construct(
        public UtilisateurResponse $utilisateur,
        public array $permissions,
        public bool $accesParapheur,
        public bool $enInterim,
    ) {
    }
}
