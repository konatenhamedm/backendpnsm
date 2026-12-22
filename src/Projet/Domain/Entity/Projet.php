<?php

namespace App\Projet\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Projet\Domain\Circuit\ProjetCircuit;
use App\Projet\Domain\Enum\StatutProjet;
use App\Projet\Domain\Enum\TypeLien;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Projet suivi par ses jalons pondérés. L'avancement et la météo se calculent, ils ne se saisissent pas.
 * Il ne se supprime jamais : il se clôture.
 */
#[ORM\Entity]
#[ORM\Table(name: 'projet')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class Projet implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: StatutProjet::class)]
    private StatutProjet $statut = StatutProjet::EN_PREPARATION;

    #[ORM\Column(length: 255)]
    private string $titre;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    /** Partenaire financeur. */
    #[ORM\Column(length: 160, nullable: true)]
    private ?string $financeur = null;

    /** Budget en FCFA. */
    #[ORM\Column(nullable: true)]
    private ?int $budget = null;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateDebut;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateFin;

    /** Code d'une valeur du référentiel « piliers stratégiques ». */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $pilier = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $responsable;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $createur;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motifFin = null;

    /** @var Collection<int, ProjetMembre> */
    #[ORM\OneToMany(mappedBy: 'projet', targetEntity: ProjetMembre::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $membres;

    /** @var Collection<int, Jalon> */
    #[ORM\OneToMany(mappedBy: 'projet', targetEntity: Jalon::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['echeance' => 'ASC', 'id' => 'ASC'])]
    private Collection $jalons;

    /** @var Collection<int, ProjetLien> */
    #[ORM\OneToMany(mappedBy: 'projet', targetEntity: ProjetLien::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $liens;

    public function __construct(string $reference, Unite $unite, Agent $responsable, Utilisateur $createur)
    {
        $this->reference = $reference;
        $this->unite = $unite;
        $this->responsable = $responsable;
        $this->createur = $createur;
        $this->membres = new ArrayCollection();
        $this->jalons = new ArrayCollection();
        $this->liens = new ArrayCollection();
    }

    public function decrire(string $titre, ?string $description, ?string $financeur, ?int $budget, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $pilier, Agent $responsable): void
    {
        $this->titre = $titre;
        $this->description = $description;
        $this->financeur = $financeur;
        $this->budget = $budget;
        $this->dateDebut = $debut;
        $this->dateFin = $fin;
        $this->pilier = $pilier;
        $this->responsable = $responsable;
    }

    /**
     * @param list<Agent> $agents
     */
    public function composerMembres(array $agents): void
    {
        $this->membres->clear();
        foreach ($agents as $agent) {
            $this->membres->add(new ProjetMembre($this, $agent));
        }
    }

    public function ajouterJalon(Jalon $jalon): void
    {
        $this->jalons->add($jalon);
    }

    public function retirerJalon(Jalon $jalon): void
    {
        $this->jalons->removeElement($jalon);
    }

    public function lier(TypeLien $type, int $objetId): void
    {
        foreach ($this->liens as $lien) {
            if ($lien->getType() === $type && $lien->getObjetId() === $objetId) {
                return;
            }
        }
        $this->liens->add(new ProjetLien($this, $type, $objetId));
    }

    public function delier(int $lienId): void
    {
        foreach ($this->liens as $lien) {
            if ($lien->getId() === $lienId) {
                $this->liens->removeElement($lien);
            }
        }
    }

    public function noterMotif(?string $motif): void
    {
        $this->motifFin = $motif;
    }

    public function poidsTotal(): int
    {
        return array_sum($this->jalons->map(static fn (Jalon $j) => $j->getPoids())->toArray());
    }

    public function aPourMembre(?int $agentId): bool
    {
        foreach ($this->membres as $membre) {
            if ($agentId !== null && $membre->getAgent()->getId() === $agentId) {
                return true;
            }
        }

        return false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getStatut(): StatutProjet
    {
        return $this->statut;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getFinanceur(): ?string
    {
        return $this->financeur;
    }

    public function getBudget(): ?int
    {
        return $this->budget;
    }

    public function getDateDebut(): \DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function getDateFin(): \DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function getPilier(): ?string
    {
        return $this->pilier;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function getResponsable(): Agent
    {
        return $this->responsable;
    }

    public function getCreateur(): Utilisateur
    {
        return $this->createur;
    }

    public function getMotifFin(): ?string
    {
        return $this->motifFin;
    }

    /** @return Collection<int, ProjetMembre> */
    public function getMembres(): Collection
    {
        return $this->membres;
    }

    /** @return Collection<int, Jalon> */
    public function getJalons(): Collection
    {
        return $this->jalons;
    }

    /** @return Collection<int, ProjetLien> */
    public function getLiens(): Collection
    {
        return $this->liens;
    }

    // --- CircuitSujet ---

    public function codeCircuit(): string
    {
        return ProjetCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutProjet::from($etape);
    }
}
