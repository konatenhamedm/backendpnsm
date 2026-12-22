<?php

namespace App\Courrier\Domain\Entity;

use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Modèle de courrier créé par un agent : à la saisie, il préremplit les champs pour gagner du temps.
 * Personnel par défaut ; partagé, il est proposé à tous les agents qui saisissent des courriers.
 */
#[ORM\Entity]
#[ORM\Table(name: 'courrier_modele')]
#[ORM\HasLifecycleCallbacks]
class ModeleCourrier
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $nom;

    /** DEPART ou ARRIVEE (un courrier interne est un courrier arrivé de source « interne »). */
    #[ORM\Column(length: 10, name: 'usage_modele')]
    private string $usage;

    #[ORM\Column(length: 30)]
    private string $type;

    #[ORM\Column(length: 20)]
    private string $priorite;

    #[ORM\Column]
    private bool $confidentiel;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $objet;

    /** Expéditeur habituel (courrier arrivé). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $correspondant;

    /** @var list<string> destinataires habituels (courrier départ) */
    #[ORM\Column(type: Types::JSON)]
    private array $destinataires;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $corps;

    #[ORM\Column]
    private bool $partage;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $auteur;

    /**
     * @param list<string> $destinataires
     */
    public function __construct(string $nom, string $usage, string $type, string $priorite, bool $confidentiel, ?string $objet, ?string $correspondant, array $destinataires, ?string $corps, bool $partage, Utilisateur $auteur)
    {
        $this->auteur = $auteur;
        $this->modifier($nom, $usage, $type, $priorite, $confidentiel, $objet, $correspondant, $destinataires, $corps, $partage);
    }

    /**
     * @param list<string> $destinataires
     */
    public function modifier(string $nom, string $usage, string $type, string $priorite, bool $confidentiel, ?string $objet, ?string $correspondant, array $destinataires, ?string $corps, bool $partage): static
    {
        $this->nom = $nom;
        $this->usage = $usage;
        $this->type = $type;
        $this->priorite = $priorite;
        $this->confidentiel = $confidentiel;
        $this->objet = $objet;
        $this->correspondant = $correspondant;
        $this->destinataires = array_values($destinataires);
        $this->corps = $corps;
        $this->partage = $partage;

        return $this;
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getUsage(): string { return $this->usage; }
    public function getType(): string { return $this->type; }
    public function getPriorite(): string { return $this->priorite; }
    public function isConfidentiel(): bool { return $this->confidentiel; }
    public function getObjet(): ?string { return $this->objet; }
    public function getCorrespondant(): ?string { return $this->correspondant; }
    /** @return list<string> */
    public function getDestinataires(): array { return $this->destinataires; }
    public function getCorps(): ?string { return $this->corps; }
    public function isPartage(): bool { return $this->partage; }
    public function getAuteur(): Utilisateur { return $this->auteur; }
}
