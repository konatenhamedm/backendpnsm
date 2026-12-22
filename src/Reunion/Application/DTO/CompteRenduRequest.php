<?php

namespace App\Reunion\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CompteRenduRequest
{
    public function __construct(#[Assert\NotBlank] public string $corps = '')
    {
    }
}
