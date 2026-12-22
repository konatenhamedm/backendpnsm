<?php

namespace App\Courrier\Application\DTO;

/**
 * Motif d'une action de circuit (obligatoire pour rejeter ou annuler, vérifié par le circuit).
 */
final readonly class MotifRequest
{
    public function __construct(public ?string $motif = null)
    {
    }
}
