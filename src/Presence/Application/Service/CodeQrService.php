<?php

namespace App\Presence\Application\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Code du QR affiché à l'entrée : il change chaque jour et ne se devine pas.
 */
class CodeQrService
{
    public function __construct(#[Autowire('%kernel.secret%')] private readonly string $secret)
    {
    }

    public function pour(\DateTimeImmutable $jour): string
    {
        return strtoupper(substr(hash_hmac('sha256', 'pointage:' . $jour->format('Y-m-d'), $this->secret), 0, 12));
    }

    public function estValide(string $code, \DateTimeImmutable $jour): bool
    {
        return hash_equals($this->pour($jour), strtoupper(trim($code)));
    }
}
