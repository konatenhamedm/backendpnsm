<?php

namespace App\Security\Application\UseCase\Auth;

use App\Security\Application\Service\AuditLogger;
use App\Security\Infrastructure\Security\JwtService;

class LogoutUseCase
{
    public function __construct(private readonly JwtService $jwt, private readonly AuditLogger $audit)
    {
    }

    public function execute(string $token): void
    {
        $this->jwt->revoke($token);
        $this->audit->log('auth.deconnexion');
    }
}
