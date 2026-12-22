<?php

namespace App\Courrier\Application\DTO;

use App\Courrier\Domain\Enum\MentionImputation;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un destinataire de l'imputation : un pôle ou un agent, avec ses mentions.
 */
final readonly class DestinataireRequest
{
    /**
     * @param list<MentionImputation> $mentions
     */
    public function __construct(
        public ?int $uniteId = null,
        public ?int $agentId = null,
        public bool $pilote = false,
        #[Assert\Count(min: 1, minMessage: 'Cochez au moins une mention.')]
        public array $mentions = [MentionImputation::ATTRIBUTION],
    ) {
    }

    #[Assert\IsTrue(message: 'Indiquez un pôle ou un agent (un seul des deux).')]
    public function isCibleValide(): bool
    {
        return ($this->uniteId === null) !== ($this->agentId === null);
    }
}
