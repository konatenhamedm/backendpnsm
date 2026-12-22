<?php

namespace App\Guichet\Domain\Entity;

use App\Accueil\Domain\Entity\RendezVous;
use App\Courrier\Domain\Entity\Courrier;
use App\Guichet\Domain\Enum\StatutDemande;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Demande déposée par le public sur le guichet : elle donne un courrier arrivé (source « guichet »)
 * que le secrétariat qualifie, traite et auquel il répond. Le public ne voit que la réponse publiée.
 */
#[ORM\Entity]
#[ORM\Table(name: 'guichet_demande')]
#[ORM\Index(columns: ['statut'])]
#[ORM\Index(columns: ['email'])]
#[ORM\HasLifecycleCallbacks]
class Demande
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\Column(length: 50)]
    private string $type;

    #[ORM\Column(length: 160)]
    private string $nom;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $organisation;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $telephone;

    #[ORM\Column(type: Types::TEXT)]
    private string $objet;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $message;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $typeOrganisation;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $pays;

    /** Réponses aux champs propres au type de demande. @var array<string, string> */
    #[ORM\Column(type: Types::JSON)]
    private array $champs;

    /** Identifiants de toutes les pièces jointes (la première est le scan du courrier). @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $pieces;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Courrier $courrier;

    #[ORM\Column(length: 20, enumType: StatutDemande::class)]
    private StatutDemande $statut = StatutDemande::RECUE;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $qualification = null;

    /** Réponse visible du public une fois publiée. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reponse = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $reponduAt = null;

    /** Un message du demandeur que le secrétariat n'a pas encore ouvert. */
    #[ORM\Column(options: ['default' => false])]
    private bool $messageNonLu = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?RendezVous $rendezVous = null;

    /**
     * @param array<string, string> $champs
     * @param list<string> $pieces
     */
    public function __construct(string $reference, string $type, string $nom, ?string $organisation, string $email, ?string $telephone, string $objet, array $champs, array $pieces, Courrier $courrier, ?string $message = null, ?string $typeOrganisation = null, ?string $pays = null)
    {
        $this->reference = $reference;
        $this->type = $type;
        $this->nom = $nom;
        $this->organisation = $organisation;
        $this->email = mb_strtolower($email);
        $this->telephone = $telephone;
        $this->objet = $objet;
        $this->message = $message;
        $this->typeOrganisation = $typeOrganisation;
        $this->pays = $pays;
        $this->champs = $champs;
        $this->pieces = $pieces;
        $this->courrier = $courrier;
    }

    public function qualifier(string $qualification): void
    {
        $this->actif();
        $this->qualification = $qualification;
        $this->statut === StatutDemande::RECUE && $this->statut = StatutDemande::EN_COURS;
    }

    public function proposerRendezVous(RendezVous $rendezVous): void
    {
        $this->actif();
        $this->rendezVous = $rendezVous;
        $this->statut = StatutDemande::RDV_PROPOSE;
    }

    public function repondre(string $reponse): void
    {
        $this->actif();
        $this->reponse = $reponse;
        $this->reponduAt = new \DateTimeImmutable();
        $this->statut = StatutDemande::REPONDUE;
    }

    /** Un message du demandeur rouvre une demande déjà répondue. */
    public function recevoirMessage(): void
    {
        $this->actif();
        $this->statut === StatutDemande::REPONDUE && $this->statut = StatutDemande::EN_COURS;
        $this->messageNonLu = true;
    }

    public function marquerLu(): void
    {
        $this->messageNonLu = false;
    }

    public function aMessageNonLu(): bool
    {
        return $this->messageNonLu;
    }

    public function peutEchanger(): bool
    {
        return !$this->statut->estClose();
    }

    public function cloturer(): void
    {
        $this->actif();
        $this->statut = StatutDemande::CLOTUREE;
    }

    public function correspond(string $email): bool
    {
        return $this->email === mb_strtolower(trim($email));
    }

    private function actif(): void
    {
        !$this->statut->estClose() || throw new DomainException('Cette demande est clôturée.', 409);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getOrganisation(): ?string
    {
        return $this->organisation;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function getObjet(): string
    {
        return $this->objet;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getTypeOrganisation(): ?string
    {
        return $this->typeOrganisation;
    }

    public function getPays(): ?string
    {
        return $this->pays;
    }

    /**
     * @return array<string, string>
     */
    public function getChamps(): array
    {
        return $this->champs;
    }

    /**
     * @return list<string>
     */
    public function getPieces(): array
    {
        return $this->pieces;
    }

    public function getCourrier(): Courrier
    {
        return $this->courrier;
    }

    public function getStatut(): StatutDemande
    {
        return $this->statut;
    }

    public function getQualification(): ?string
    {
        return $this->qualification;
    }

    public function getReponse(): ?string
    {
        return $this->reponse;
    }

    public function getReponduAt(): ?\DateTimeImmutable
    {
        return $this->reponduAt;
    }

    public function getRendezVous(): ?RendezVous
    {
        return $this->rendezVous;
    }
}
