<?php

namespace App\Notification\Domain\Entity;

use App\Notification\Domain\Enum\ModeNotification;
use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'preference_notification')]
class PreferenceNotification
{
    #[ORM\Id]
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Column(length: 20, enumType: ModeNotification::class)]
    private ModeNotification $mode;

    public function __construct(Utilisateur $utilisateur, ModeNotification $mode)
    {
        $this->utilisateur = $utilisateur;
        $this->mode = $mode;
    }

    public function getMode(): ModeNotification
    {
        return $this->mode;
    }

    public function changer(ModeNotification $mode): void
    {
        $this->mode = $mode;
    }
}
