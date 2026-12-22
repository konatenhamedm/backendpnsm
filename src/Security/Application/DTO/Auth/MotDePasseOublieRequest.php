<?php

namespace App\Security\Application\DTO\Auth;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MotDePasseOublieRequest
{
    public function __construct(#[Assert\NotBlank, Assert\Email] public string $email = '')
    {
    }
}
