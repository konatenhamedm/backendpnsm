<?php

namespace App\Presence\Application\DTO;

/**
 * Avis du responsable de pôle sur une demande d'absence.
 */
final readonly class AvisRequest
{
    public function __construct(public bool $favorable = true, public ?string $commentaire = null)
    {
    }
}
