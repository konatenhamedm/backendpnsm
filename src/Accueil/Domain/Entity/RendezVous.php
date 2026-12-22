<?php

namespace App\Accueil\Domain\Entity;

use App\Accueil\Domain\Enum\StatutRendezVous;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Rendez-vous de l'agenda d'un agent (celui du Directeur est tenu par le secrétariat central).
 * Une demande du guichet public reste « demandée » tant que le secrétariat ne l'a pas confirmée.
 */
#[ORM\Entity]
#[ORM\Table(name: 'agenda_rendez_vous')]
#[ORM\Index(columns: ['debut_at'])]
#[ORM\HasLifecycleCallbacks]
class RendezVous
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private string $titre;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motif;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $lieu;

    /** Agent dont l'agenda porte ce rendez-vous. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Agent $agent;

    /** Pôle visé par une demande du guichet, tant qu'aucun agent n'est désigné. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Unite $unite;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $debutAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $finAt;

    #[ORM\Column(length: 20, enumType: StatutRendezVous::class)]
    private StatutRendezVous $statut;

    /** Identité du demandeur pour un rendez-vous venu du guichet public. @var array{nom: string, organisation: ?string, email: ?string, telephone: ?string}|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $demandeur;

    public function __construct(string $titre, ?string $motif, ?string $lieu, ?Agent $agent, ?Unite $unite, \DateTimeImmutable $debutAt, \DateTimeImmutable $finAt, StatutRendezVous $statut, ?array $demandeur = null)
    {
        $this->titre = $titre;
        $this->motif = $motif;
        $this->lieu = $lieu;
        $this->agent = $agent;
        $this->unite = $unite;
        $this->debutAt = $debutAt;
        $this->finAt = $finAt;
        $this->statut = $statut;
        $this->demandeur = $demandeur;
    }

    public function modifier(string $titre, ?string $motif, ?string $lieu, \DateTimeImmutable $debutAt, \DateTimeImmutable $finAt): void
    {
        [$this->titre, $this->motif, $this->lieu, $this->debutAt, $this->finAt] = [$titre, $motif, $lieu, $debutAt, $finAt];
    }

    public function confirmer(): void
    {
        $this->statut->occupe() || throw new DomainException('Ce rendez-vous est annulé.', 409);
        $this->statut = StatutRendezVous::CONFIRME;
    }

    public function reporter(\DateTimeImmutable $debutAt, \DateTimeImmutable $finAt): void
    {
        $this->statut->occupe() || throw new DomainException('Ce rendez-vous est annulé.', 409);
        [$this->debutAt, $this->finAt, $this->statut] = [$debutAt, $finAt, StatutRendezVous::REPORTE];
    }

    /** Après le rendez-vous : tenu ou non. */
    public function cloturer(bool $honore): void
    {
        $this->statut === StatutRendezVous::CONFIRME || $this->statut === StatutRendezVous::REPORTE || throw new DomainException('Seul un rendez-vous confirmé peut être marqué honoré ou non honoré.', 409);
        $this->statut = $honore ? StatutRendezVous::HONORE : StatutRendezVous::NON_HONORE;
    }

    public function annuler(): void
    {
        $this->statut = StatutRendezVous::ANNULE;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function getAgent(): ?Agent
    {
        return $this->agent;
    }

    public function getUnite(): ?Unite
    {
        return $this->unite;
    }

    public function getDebutAt(): \DateTimeImmutable
    {
        return $this->debutAt;
    }

    public function getFinAt(): \DateTimeImmutable
    {
        return $this->finAt;
    }

    public function getStatut(): StatutRendezVous
    {
        return $this->statut;
    }

    /**
     * @return array{nom: string, organisation: ?string, email: ?string, telephone: ?string}|null
     */
    public function getDemandeur(): ?array
    {
        return $this->demandeur;
    }
}
