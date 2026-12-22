<?php

namespace App\Document\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveAttestationRequest
{
    public function __construct(
        #[Assert\Choice(['STAGE', 'TRAVAIL'], message: 'Type : STAGE ou TRAVAIL.')]
        public string $type = 'STAGE',
        public ?int $stageId = null,
        public ?int $agentId = null,
    ) {
    }
}
