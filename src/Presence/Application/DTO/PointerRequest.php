<?php

namespace App\Presence\Application\DTO;

use App\Presence\Domain\Enum\SensPointage;

/**
 * Pointage depuis le réseau du siège ou de l'annexe, par le QR code de l'entrée (« code »), ou en télétravail.
 */
final readonly class PointerRequest
{
    public function __construct(
        public SensPointage $sens = SensPointage::ARRIVEE,
        public bool $teletravail = false,
        public ?string $code = null,
    ) {
    }
}
