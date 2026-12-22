<?php

namespace App\Parametrage\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Jour férié saisi à la main (fêtes mobiles religieuses, ponts exceptionnels).
 * Les jours fériés fixes sont gérés par CalendrierService.
 */
#[ORM\Entity]
#[ORM\Table(name: 'jour_ferie')]
class JourFerie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'date_immutable', unique: true)]
    private \DateTimeImmutable $date;

    #[ORM\Column(length: 120)]
    private string $libelle;

    public function __construct(\DateTimeImmutable $date, string $libelle)
    {
        $this->date = $date->setTime(0, 0);
        $this->libelle = $libelle;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }
}
