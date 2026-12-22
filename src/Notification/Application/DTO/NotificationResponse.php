<?php

namespace App\Notification\Application\DTO;

use App\Notification\Domain\Entity\Notification;

final readonly class NotificationResponse
{
    public function __construct(
        public int $id,
        public string $rubrique,
        public string $titre,
        public string $message,
        public ?string $lien,
        public bool $urgente,
        public bool $lue,
        public string $creeLe,
    ) {
    }

    public static function from(Notification $n): self
    {
        return new self((int) $n->getId(), $n->getRubrique()->value, $n->getTitre(), $n->getMessage(), $n->getLien(), $n->isUrgente(), $n->isLue(), $n->getCreeAt()->format(\DATE_ATOM));
    }
}
