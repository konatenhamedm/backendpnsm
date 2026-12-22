<?php

namespace App\Accueil\Domain\Entity;

use App\Accueil\Domain\Enum\ReponseVisiteur;
use App\Organisation\Domain\Entity\Agent;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Passage d'un visiteur au registre : annoncé à la personne visée, qui répond depuis son poste.
 */
#[ORM\Entity]
#[ORM\Table(name: 'accueil_visiteur')]
#[ORM\Index(columns: ['arrivee_at'])]
#[ORM\HasLifecycleCallbacks]
class Visiteur
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    private string $nom;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $organisation;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $telephone;

    /** Pièce d'identité présentée, si le programme décide de la relever. */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $pieceIdentite;

    #[ORM\Column(type: Types::TEXT)]
    private string $motif;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $personneVisee;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $annoncePar;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $arriveeAt;

    #[ORM\Column(length: 20, enumType: ReponseVisiteur::class)]
    private ReponseVisiteur $reponse = ReponseVisiteur::EN_ATTENTE;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $repondueAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $departAt = null;

    public function __construct(string $nom, ?string $organisation, ?string $telephone, ?string $pieceIdentite, string $motif, Agent $personneVisee, Utilisateur $annoncePar)
    {
        $this->nom = $nom;
        $this->organisation = $organisation;
        $this->telephone = $telephone;
        $this->pieceIdentite = $pieceIdentite;
        $this->motif = $motif;
        $this->personneVisee = $personneVisee;
        $this->annoncePar = $annoncePar;
        $this->arriveeAt = new \DateTimeImmutable();
    }

    public function repondre(ReponseVisiteur $reponse): void
    {
        $this->departAt === null || throw new DomainException('Ce visiteur est déjà parti.', 409);
        $reponse !== ReponseVisiteur::EN_ATTENTE || throw new DomainException('Choisissez une réponse : faire monter ou faire patienter.', 422);
        $this->reponse = $reponse;
        $this->repondueAt = new \DateTimeImmutable();
    }

    public function noterDepart(): void
    {
        $this->departAt === null || throw new DomainException('Le départ est déjà noté.', 409);
        $this->departAt = new \DateTimeImmutable();
    }

    public function estPresent(): bool
    {
        return $this->departAt === null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getOrganisation(): ?string
    {
        return $this->organisation;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function getPieceIdentite(): ?string
    {
        return $this->pieceIdentite;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function getPersonneVisee(): Agent
    {
        return $this->personneVisee;
    }

    public function getAnnoncePar(): Utilisateur
    {
        return $this->annoncePar;
    }

    public function getArriveeAt(): \DateTimeImmutable
    {
        return $this->arriveeAt;
    }

    public function getReponse(): ReponseVisiteur
    {
        return $this->reponse;
    }

    public function getRepondueAt(): ?\DateTimeImmutable
    {
        return $this->repondueAt;
    }

    public function getDepartAt(): ?\DateTimeImmutable
    {
        return $this->departAt;
    }
}
