<?php

namespace App\Mission\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RapportRequest
{
    public function __construct(#[Assert\NotBlank] public string $corps = '')
    {
    }
}
