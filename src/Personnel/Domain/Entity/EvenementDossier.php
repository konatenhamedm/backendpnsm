<?php

namespace App\Personnel\Domain\Entity;

use App\Fichier\Domain\Entity\Fichier;
use App\Organisation\Domain\Entity\Agent;
use App\Personnel\Domain\Enum\TypeEvenement;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne du dossier d'un agent : événement de carrière, acte, formation ou action du plan de développement.
 */
#[ORM\Entity]
#[ORM\Table(name: 'personnel_evenement')]
#[ORM\HasLifecycleCallbacks]
class EvenementDossier
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Agent $agent;

    #[ORM\Column(length: 20, enumType: TypeEvenement::class)]
    private TypeEvenement $type;

    #[ORM\Column(length: 200)]
    private string $libelle;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateEvenement;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $detail;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Fichier $piece;

    public function __construct(Agent $agent, TypeEvenement $type, string $libelle, \DateTimeImmutable $dateEvenement, ?string $detail, ?Fichier $piece)
    {
        $this->agent = $agent;
        $this->type = $type;
        $this->libelle = $libelle;
        $this->dateEvenement = $dateEvenement;
        $this->detail = $detail;
        $this->piece = $piece;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }

    public function getType(): TypeEvenement
    {
        return $this->type;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getDateEvenement(): \DateTimeImmutable
    {
        return $this->dateEvenement;
    }

    public function getDetail(): ?string
    {
        return $this->detail;
    }

    public function getPiece(): ?Fichier
    {
        return $this->piece;
    }
}
