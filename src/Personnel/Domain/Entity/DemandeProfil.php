<?php

namespace App\Personnel\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use App\Personnel\Domain\Enum\StatutDemandeProfil;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Mise à jour de profil demandée par un agent : appliquée seulement après validation des ressources humaines.
 */
#[ORM\Entity]
#[ORM\Table(name: 'personnel_demande_profil')]
#[ORM\HasLifecycleCallbacks]
class DemandeProfil
{
    use CommonFieldsTrait;

    /** Informations qu'un agent peut demander à modifier lui-même (à faire valider par le programme). */
    public const CHAMPS = ['email', 'telephone'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Agent $agent;

    /** @var array<string, string|null> */
    #[ORM\Column(type: Types::JSON)]
    private array $changements;

    #[ORM\Column(length: 20, enumType: StatutDemandeProfil::class)]
    private StatutDemandeProfil $statut = StatutDemandeProfil::EN_ATTENTE;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motif = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $traitePar = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $traiteAt = null;

    /**
     * @param array<string, string|null> $changements
     */
    public function __construct(Agent $agent, array $changements)
    {
        $this->agent = $agent;
        $this->changements = $changements;
    }

    public function traiter(StatutDemandeProfil $decision, Utilisateur $acteur, ?string $motif): void
    {
        if ($this->statut !== StatutDemandeProfil::EN_ATTENTE) {
            throw new DomainException('Cette demande a déjà été traitée.', 409);
        }
        $this->statut = $decision;
        $this->traitePar = $acteur;
        $this->traiteAt = new \DateTimeImmutable();
        $this->motif = $motif;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }

    /**
     * @return array<string, string|null>
     */
    public function getChangements(): array
    {
        return $this->changements;
    }

    public function getStatut(): StatutDemandeProfil
    {
        return $this->statut;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function getTraitePar(): ?Utilisateur
    {
        return $this->traitePar;
    }

    public function getTraiteAt(): ?\DateTimeImmutable
    {
        return $this->traiteAt;
    }
}
