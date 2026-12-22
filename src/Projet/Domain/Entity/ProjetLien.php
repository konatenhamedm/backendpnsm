<?php

namespace App\Projet\Domain\Entity;

use App\Projet\Domain\Enum\TypeLien;
use Doctrine\ORM\Mapping as ORM;

/**
 * Mission, réunion ou rapport rattaché à un projet. Le lien est une référence : chaque module garde son objet.
 */
#[ORM\Entity]
#[ORM\Table(name: 'projet_lien')]
#[ORM\UniqueConstraint(columns: ['projet_id', 'type', 'objet_id'])]
class ProjetLien
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'liens')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Projet $projet;

    #[ORM\Column(length: 20, enumType: TypeLien::class)]
    private TypeLien $type;

    #[ORM\Column]
    private int $objetId;

    public function __construct(Projet $projet, TypeLien $type, int $objetId)
    {
        $this->projet = $projet;
        $this->type = $type;
        $this->objetId = $objetId;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): TypeLien
    {
        return $this->type;
    }

    public function getObjetId(): int
    {
        return $this->objetId;
    }
}
