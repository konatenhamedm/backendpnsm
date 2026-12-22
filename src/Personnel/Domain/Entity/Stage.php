<?php

namespace App\Personnel\Domain\Entity;

use App\Fichier\Domain\Entity\Fichier;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Personnel\Domain\Enum\StatutStage;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Stage d'un stagiaire : école, thème, affectation, encadrant, période et rapport de stage.
 * À la fin du stage, il est clos et le compte du stagiaire est désactivé.
 */
#[ORM\Entity]
#[ORM\Table(name: 'personnel_stage')]
#[ORM\HasLifecycleCallbacks]
class Stage
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $nom;

    #[ORM\Column(length: 160)]
    private string $prenoms;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email;

    #[ORM\Column(length: 200)]
    private string $ecole;

    #[ORM\Column(length: 255)]
    private string $theme;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $encadrant;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $debut;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $fin;

    #[ORM\Column(length: 20, enumType: StatutStage::class)]
    private StatutStage $statut = StatutStage::EN_COURS;

    /** Compte de connexion du stagiaire, désactivé à la clôture. */
    #[ORM\OneToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $compte = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Fichier $rapport = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $rapportDeposeAt = null;

    public function __construct(string $nom, string $prenoms, ?string $email, string $ecole, string $theme, Unite $unite, Agent $encadrant, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?Utilisateur $compte)
    {
        $this->nom = $nom;
        $this->prenoms = $prenoms;
        $this->email = $email;
        $this->ecole = $ecole;
        $this->theme = $theme;
        $this->unite = $unite;
        $this->encadrant = $encadrant;
        $this->debut = $debut;
        $this->fin = $fin;
        $this->compte = $compte;
    }

    public function modifier(string $nom, string $prenoms, ?string $email, string $ecole, string $theme, Unite $unite, Agent $encadrant, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?Utilisateur $compte): static
    {
        $this->estEnCours() || throw new DomainException('Un stage clos ne se modifie plus.', 409);
        [$this->nom, $this->prenoms, $this->email, $this->ecole, $this->theme] = [$nom, $prenoms, $email, $ecole, $theme];
        [$this->unite, $this->encadrant, $this->debut, $this->fin, $this->compte] = [$unite, $encadrant, $debut, $fin, $compte];

        return $this;
    }

    public function deposerRapport(Fichier $fichier): void
    {
        $this->estEnCours() || throw new DomainException('Le stage est clos : le rapport ne peut plus être déposé.', 409);
        $this->rapport = $fichier;
        $this->rapportDeposeAt = new \DateTimeImmutable();
    }

    /** Clôture le stage et désactive le compte du stagiaire. */
    public function cloturer(): void
    {
        $this->statut = StatutStage::CLOS;
        $this->compte?->setIsActive(false);
    }

    public function estEnCours(): bool
    {
        return $this->statut === StatutStage::EN_COURS;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getPrenoms(): string
    {
        return $this->prenoms;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getEcole(): string
    {
        return $this->ecole;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function getEncadrant(): Agent
    {
        return $this->encadrant;
    }

    public function getDebut(): \DateTimeImmutable
    {
        return $this->debut;
    }

    public function getFin(): \DateTimeImmutable
    {
        return $this->fin;
    }

    public function getStatut(): StatutStage
    {
        return $this->statut;
    }

    public function getCompte(): ?Utilisateur
    {
        return $this->compte;
    }

    public function getRapport(): ?Fichier
    {
        return $this->rapport;
    }

    public function getRapportDeposeAt(): ?\DateTimeImmutable
    {
        return $this->rapportDeposeAt;
    }
}
