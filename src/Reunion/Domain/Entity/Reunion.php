<?php

namespace App\Reunion\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Reunion\Domain\Circuit\ReunionCircuit;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Réunion : convocation, liste de présence, compte rendu, décisions. Elle ne se supprime jamais : elle s'annule.
 */
#[ORM\Entity]
#[ORM\Table(name: 'reunion')]
#[ORM\Index(columns: ['statut'])]
#[ORM\Index(columns: ['serie'])]
#[ORM\HasLifecycleCallbacks]
class Reunion implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: StatutReunion::class)]
    private StatutReunion $statut = StatutReunion::PLANIFIEE;

    /** Code d'une valeur du référentiel « types de réunion ». */
    #[ORM\Column(length: 40)]
    private string $type;

    #[ORM\Column(length: 255)]
    private string $titre;

    #[ORM\Column(length: 255)]
    private string $lieu;

    /** Identifiant commun aux occurrences d'une réunion récurrente (réunion de direction, point hebdomadaire…). */
    #[ORM\Column(length: 36, nullable: true)]
    private ?string $serie = null;

    #[ORM\Column(nullable: true)]
    private ?int $serieRang = null;

    /** Code d'une valeur du référentiel « piliers stratégiques ». */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $pilier = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $debutAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $finAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $ordreDuJour = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $organisateur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    /** Code du QR affiché dans la salle : donne accès, sans compte, à la signature de présence. */
    #[ORM\Column(length: 32, unique: true)]
    private string $codePresence;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $compteRendu = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $crDeposeAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motifFin = null;

    /** @var Collection<int, ReunionParticipant> */
    #[ORM\OneToMany(mappedBy: 'reunion', targetEntity: ReunionParticipant::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $participants;

    /** @var Collection<int, Emargement> */
    #[ORM\OneToMany(mappedBy: 'reunion', targetEntity: Emargement::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['signeAt' => 'ASC'])]
    private Collection $emargements;

    /** @var Collection<int, Decision> */
    #[ORM\OneToMany(mappedBy: 'reunion', targetEntity: Decision::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['echeance' => 'ASC'])]
    private Collection $decisions;

    public function __construct(string $reference, Unite $unite, Utilisateur $organisateur)
    {
        $this->reference = $reference;
        $this->unite = $unite;
        $this->organisateur = $organisateur;
        $this->codePresence = bin2hex(random_bytes(8));
        $this->participants = new ArrayCollection();
        $this->emargements = new ArrayCollection();
        $this->decisions = new ArrayCollection();
    }

    public function decrire(string $type, string $titre, string $lieu, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $ordreDuJour, ?string $pilier = null): void
    {
        $this->type = $type;
        $this->titre = $titre;
        $this->lieu = $lieu;
        $this->pilier = $pilier;
        $this->debutAt = $debut;
        $this->finAt = $fin;
        $this->ordreDuJour = $ordreDuJour;
    }

    /**
     * @param list<Agent> $agents
     */
    public function convier(array $agents): void
    {
        // On compare avec l'existant : vider puis recréer insère avant de supprimer et heurte l'unicité (réunion, agent).
        $voulus = array_map(static fn ($a) => $a->getId(), $agents);
        foreach ($this->participants->toArray() as $p) {
            \in_array($p->getAgent()->getId(), $voulus, true) || $this->participants->removeElement($p);
        }
        $presents = array_map(static fn (ReunionParticipant $p) => $p->getAgent()->getId(), $this->participants->toArray());
        foreach ($agents as $agent) {
            \in_array($agent->getId(), $presents, true) || $this->participants->add(new ReunionParticipant($this, $agent));
        }
    }

    public function rediger(string $compteRendu, \DateTimeImmutable $maintenant): void
    {
        $this->compteRendu = $compteRendu;
        $this->crDeposeAt = $maintenant;
    }

    public function noterMotif(?string $motif): void
    {
        $this->motifFin = $motif;
    }

    public function emarger(Emargement $emargement): void
    {
        $this->emargements->add($emargement);
    }

    public function ajouterDecision(Decision $decision): void
    {
        $this->decisions->add($decision);
    }

    public function aEmargeAgent(Agent $agent): bool
    {
        foreach ($this->emargements as $e) {
            if ($e->getAgent()?->getId() === $agent->getId()) {
                return true;
            }
        }

        return false;
    }

    public function aPourParticipant(?int $agentId): bool
    {
        foreach ($this->participants as $p) {
            if ($agentId !== null && $p->getAgent()->getId() === $agentId) {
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

    public function getStatut(): StatutReunion
    {
        return $this->statut;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function rattacherSerie(string $serie, int $rang): void
    {
        $this->serie = $serie;
        $this->serieRang = $rang;
    }

    public function getSerie(): ?string
    {
        return $this->serie;
    }

    public function getSerieRang(): ?int
    {
        return $this->serieRang;
    }

    public function getPilier(): ?string
    {
        return $this->pilier;
    }

    public function getLieu(): string
    {
        return $this->lieu;
    }

    public function getDebutAt(): \DateTimeImmutable
    {
        return $this->debutAt;
    }

    public function getFinAt(): \DateTimeImmutable
    {
        return $this->finAt;
    }

    public function getOrdreDuJour(): ?string
    {
        return $this->ordreDuJour;
    }

    public function getOrganisateur(): Utilisateur
    {
        return $this->organisateur;
    }

    public function getCreateur(): Utilisateur
    {
        return $this->organisateur;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function getCodePresence(): string
    {
        return $this->codePresence;
    }

    public function getCompteRendu(): ?string
    {
        return $this->compteRendu;
    }

    public function getCrDeposeAt(): ?\DateTimeImmutable
    {
        return $this->crDeposeAt;
    }

    public function getMotifFin(): ?string
    {
        return $this->motifFin;
    }

    /** @return Collection<int, ReunionParticipant> */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    /** @return Collection<int, Emargement> */
    public function getEmargements(): Collection
    {
        return $this->emargements;
    }

    /** @return Collection<int, Decision> */
    public function getDecisions(): Collection
    {
        return $this->decisions;
    }

    // --- CircuitSujet ---

    public function codeCircuit(): string
    {
        return ReunionCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutReunion::from($etape);
    }
}
