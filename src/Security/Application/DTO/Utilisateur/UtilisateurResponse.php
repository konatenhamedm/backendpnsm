<?php

namespace App\Security\Application\DTO\Utilisateur;

use App\Security\Domain\Entity\Utilisateur;

final readonly class UtilisateurResponse
{
    /**
     * @param list<RoleAttributionResponse> $roles
     */
    public function __construct(
        public int $id,
        public string $email,
        public string $nom,
        public string $prenoms,
        public bool $isActive,
        public ?string $derniereConnexionAt,
        public array $roles,
        public ?string $photo = null,
    ) {
    }

    public static function from(Utilisateur $utilisateur): self
    {
        return new self(
            (int) $utilisateur->getId(),
            $utilisateur->getEmail(),
            $utilisateur->getNom(),
            $utilisateur->getPrenoms(),
            $utilisateur->isActive(),
            $utilisateur->getDerniereConnexionAt()?->format(\DATE_ATOM),
            array_values($utilisateur->getAttributions()->map(RoleAttributionResponse::from(...))->toArray()),
            $utilisateur->getPhoto()?->toRfc4122(),
        );
    }
}
