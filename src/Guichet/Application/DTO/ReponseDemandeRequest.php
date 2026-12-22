<?php

namespace App\Guichet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReponseDemandeRequest
{
    public function __construct(#[Assert\NotBlank, Assert\Length(max: 5000)] public string $reponse = '')
    {
    }
}
