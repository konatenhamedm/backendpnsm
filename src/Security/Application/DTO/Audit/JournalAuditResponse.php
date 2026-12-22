<?php

namespace App\Security\Application\DTO\Audit;

use App\Security\Domain\Entity\JournalAudit;

final readonly class JournalAuditResponse
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public int $id,
        public string $horodatage,
        public ?string $utilisateur,
        public string $action,
        public ?string $objetType,
        public ?string $objetRef,
        public ?string $adresseIp,
        public array $details,
    ) {
    }

    public static function from(JournalAudit $ligne): self
    {
        return new self(
            (int) $ligne->getId(),
            $ligne->getSurvenuAt()->format(\DATE_ATOM),
            $ligne->getUtilisateur(),
            $ligne->getAction(),
            $ligne->getObjetType(),
            $ligne->getObjetRef(),
            $ligne->getAdresseIp(),
            $ligne->getDetails(),
        );
    }
}
