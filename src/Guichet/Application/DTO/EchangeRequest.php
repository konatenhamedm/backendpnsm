<?php

namespace App\Guichet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EchangeRequest
{
    public function __construct(#[Assert\NotBlank, Assert\Length(max: 2000)] public string $message = '')
    {
    }
}
