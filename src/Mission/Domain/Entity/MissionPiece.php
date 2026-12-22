<?php

namespace App\Mission\Domain\Entity;

use App\Fichier\Domain\Entity\Fichier;
use App\Mission\Domain\Enum\CategoriePiece;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'mission_piece')]
#[ORM\HasLifecycleCallbacks]
class MissionPiece
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'pieces')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Mission $mission;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Fichier $fichier;

    #[ORM\Column(length: 20, enumType: CategoriePiece::class)]
    private CategoriePiece $categorie;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $legende;

    public function __construct(Mission $mission, Fichier $fichier, CategoriePiece $categorie, ?string $legende)
    {
        $this->mission = $mission;
        $this->fichier = $fichier;
        $this->categorie = $categorie;
        $this->legende = $legende;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFichier(): Fichier
    {
        return $this->fichier;
    }

    public function getCategorie(): CategoriePiece
    {
        return $this->categorie;
    }

    public function getLegende(): ?string
    {
        return $this->legende;
    }
}
