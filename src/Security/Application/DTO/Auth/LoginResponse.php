<?php

namespace App\Security\Application\DTO\Auth;

use App\Security\Application\DTO\Utilisateur\MeResponse;

final readonly class LoginResponse
{
    public function __construct(
        public string $token,
        public int $expiresIn,
        public MeResponse $utilisateur,
    ) {
    }
}
