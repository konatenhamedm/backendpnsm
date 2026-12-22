<?php

namespace App\Document\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Document\Domain\Circuit\NoteServiceCircuit;
use App\Document\Domain\Enum\StatutNote;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Note de service : rédigée, signée par le Directeur, publiée et diffusée avec accusés de lecture.
 */
#[ORM\Entity]
#[ORM\Table(name: 'note_service')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class NoteService implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference;

    #[ORM\Column(length: 200)]
    private string $titre;

    #[ORM\Column(type: Types::TEXT)]
    private string $corps;

    #[ORM\Column(length: 20, enumType: StatutNote::class)]
    private StatutNote $statut = StatutNote::BROUILLON;

    /** Pôles destinataires ; vide = tout le personnel. @var list<int> */
    #[ORM\Column(type: Types::JSON)]
    private array $uniteIds;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $createur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $signePar = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $signeAt = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $codeVerification = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $publieAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motifAbrogation = null;

    /** @var Collection<int, AccuseNote> */
    #[ORM\OneToMany(targetEntity: AccuseNote::class, mappedBy: 'note', cascade: ['persist'], orphanRemoval: true)]
    private Collection $accuses;

    /**
     * @param list<int> $uniteIds
     */
    public function __construct(string $reference, string $titre, string $corps, array $uniteIds, Utilisateur $createur)
    {
        $this->reference = $reference;
        $this->titre = $titre;
        $this->corps = $corps;
        $this->uniteIds = $uniteIds;
        $this->createur = $createur;
        $this->accuses = new ArrayCollection();
    }

    /**
     * @param list<int> $uniteIds
     */
    public function rediger(string $titre, string $corps, array $uniteIds): void
    {
        $this->statut === StatutNote::BROUILLON || throw new DomainException('Seul un brouillon se modifie.', 409);
        [$this->titre, $this->corps, $this->uniteIds] = [$titre, $corps, $uniteIds];
    }

    public function signer(Utilisateur $signataire): void
    {
        $this->signePar = $signataire;
        $this->signeAt = new \DateTimeImmutable();
        $this->codeVerification = strtoupper(bin2hex(random_bytes(6)));
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     */
    public function publier(iterable $destinataires): void
    {
        $this->publieAt = new \DateTimeImmutable();
        foreach ($destinataires as $destinataire) {
            $this->accuses->add(new AccuseNote($this, $destinataire));
        }
    }

    public function noterAbrogation(?string $motif): void
    {
        $this->motifAbrogation = $motif;
    }

    public function accuserLecture(Utilisateur $lecteur): void
    {
        foreach ($this->accuses as $accuse) {
            if ($accuse->getUtilisateur() === $lecteur) {
                $accuse->lire();
            }
        }
    }

    public function estDestinataire(Utilisateur $utilisateur): bool
    {
        foreach ($this->accuses as $accuse) {
            if ($accuse->getUtilisateur() === $utilisateur) {
                return true;
            }
        }

        return false;
    }

    // --- CircuitSujet ---
    public function codeCircuit(): string
    {
        return NoteServiceCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutNote::from($etape);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getCorps(): string
    {
        return $this->corps;
    }

    public function getStatut(): StatutNote
    {
        return $this->statut;
    }

    /**
     * @return list<int>
     */
    public function getUniteIds(): array
    {
        return $this->uniteIds;
    }

    public function getCreateur(): ?Utilisateur
    {
        return $this->createur;
    }

    public function getSignePar(): ?Utilisateur
    {
        return $this->signePar;
    }

    public function getSigneAt(): ?\DateTimeImmutable
    {
        return $this->signeAt;
    }

    public function getCodeVerification(): ?string
    {
        return $this->codeVerification;
    }

    public function getPublieAt(): ?\DateTimeImmutable
    {
        return $this->publieAt;
    }

    public function getMotifAbrogation(): ?string
    {
        return $this->motifAbrogation;
    }

    /**
     * @return Collection<int, AccuseNote>
     */
    public function getAccuses(): Collection
    {
        return $this->accuses;
    }
}
