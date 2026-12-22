<?php

namespace App\Rapport\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Organisation\Domain\Entity\Unite;
use App\Rapport\Domain\Circuit\RapportDirectionCircuit;
use App\Rapport\Domain\Circuit\RapportPoleCircuit;
use App\Rapport\Domain\Enum\StatutRapport;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Rapport d'activité. Le canevas (rubriques) et le circuit sont figés à la création d'après le type choisi :
 * modifier le référentiel plus tard ne bouscule pas les rapports déjà ouverts. Il ne se supprime jamais.
 */
#[ORM\Entity]
#[ORM\Table(name: 'rapport')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class Rapport implements CircuitSujet
{
    public const CIRCUIT_POLE = 'POLE';
    public const CIRCUIT_DIRECTION = 'DIRECTION';

    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: StatutRapport::class)]
    private StatutRapport $statut = StatutRapport::BROUILLON;

    /** Code d'une valeur du référentiel « types de rapport ». */
    #[ORM\Column(length: 40)]
    private string $type;

    /** POLE ou DIRECTION : fixe le circuit suivi. */
    #[ORM\Column(length: 10)]
    private string $circuit;

    /** @var list<array{code: string, libelle: string}> */
    #[ORM\Column(type: 'json')]
    private array $rubriques;

    #[ORM\Column(length: 255)]
    private string $titre;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $periodeDebut;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $periodeFin;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $echeance = null;

    /** @var array<string, string> texte par code de rubrique */
    #[ORM\Column(type: 'json')]
    private array $contenu = [];

    /** Code d'une valeur du référentiel « piliers stratégiques ». */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $pilier = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $financement = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $redacteur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    /** Dernier motif de renvoi ou de rejet. */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motifRetour = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $retardSignaleAt = null;

    /** @var Collection<int, self> rapports de pôle repris dans une synthèse */
    #[ORM\ManyToMany(targetEntity: self::class)]
    #[ORM\JoinTable(name: 'rapport_source')]
    private Collection $sources;

    /** @var Collection<int, RapportVersion> */
    #[ORM\OneToMany(mappedBy: 'rapport', targetEntity: RapportVersion::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['numero' => 'ASC'])]
    private Collection $versions;

    /**
     * @param list<array{code: string, libelle: string}> $rubriques
     */
    public function __construct(string $reference, string $type, string $circuit, array $rubriques, Unite $unite, Utilisateur $redacteur)
    {
        $this->reference = $reference;
        $this->type = $type;
        $this->circuit = $circuit;
        $this->rubriques = $rubriques;
        $this->unite = $unite;
        $this->redacteur = $redacteur;
        $this->sources = new ArrayCollection();
        $this->versions = new ArrayCollection();
    }

    /**
     * @param array<string, string> $contenu
     */
    public function rediger(string $titre, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?\DateTimeImmutable $echeance, array $contenu, ?string $pilier, ?string $financement): void
    {
        $this->titre = $titre;
        $this->periodeDebut = $debut;
        $this->periodeFin = $fin;
        $this->echeance = $echeance;
        $this->contenu = $contenu;
        $this->pilier = $pilier;
        $this->financement = $financement;
    }

    /**
     * @param list<self> $sources
     */
    public function reprendre(array $sources): void
    {
        $this->sources->clear();
        foreach ($sources as $source) {
            $this->sources->add($source);
        }
    }

    public function enregistrerVersion(Utilisateur $auteur, string $action, \DateTimeImmutable $maintenant): void
    {
        $this->versions->add(new RapportVersion($this, $this->versions->count() + 1, $this->contenu, $auteur, $action, $maintenant));
    }

    /** Dernier auteur d'une remise (soumission ou consolidation). */
    public function dernierAuteurDeRemise(): ?Utilisateur
    {
        $derniere = $this->versions->last();

        return $derniere ? $derniere->getAuteur() : null;
    }

    public function noterRetour(?string $motif): void
    {
        $this->motifRetour = $motif;
    }

    public function signalerRetard(\DateTimeImmutable $maintenant): void
    {
        $this->retardSignaleAt = $maintenant;
    }

    /**
     * Rubriques dont le texte est vide.
     *
     * @return list<string> libellés
     */
    public function rubriquesVides(): array
    {
        $vides = [];
        foreach ($this->rubriques as $rubrique) {
            if (trim($this->contenu[$rubrique['code']] ?? '') === '') {
                $vides[] = $rubrique['libelle'];
            }
        }

        return $vides;
    }

    public function estDeDirection(): bool
    {
        return $this->circuit === self::CIRCUIT_DIRECTION;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getStatut(): StatutRapport
    {
        return $this->statut;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getCircuit(): string
    {
        return $this->circuit;
    }

    /** @return list<array{code: string, libelle: string}> */
    public function getRubriques(): array
    {
        return $this->rubriques;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getPeriodeDebut(): \DateTimeImmutable
    {
        return $this->periodeDebut;
    }

    public function getPeriodeFin(): \DateTimeImmutable
    {
        return $this->periodeFin;
    }

    public function getEcheance(): ?\DateTimeImmutable
    {
        return $this->echeance;
    }

    /** @return array<string, string> */
    public function getContenu(): array
    {
        return $this->contenu;
    }

    public function getPilier(): ?string
    {
        return $this->pilier;
    }

    public function getFinancement(): ?string
    {
        return $this->financement;
    }

    public function getRedacteur(): Utilisateur
    {
        return $this->redacteur;
    }

    public function getCreateur(): Utilisateur
    {
        return $this->redacteur;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function getMotifRetour(): ?string
    {
        return $this->motifRetour;
    }

    public function getRetardSignaleAt(): ?\DateTimeImmutable
    {
        return $this->retardSignaleAt;
    }

    /** @return Collection<int, self> */
    public function getSources(): Collection
    {
        return $this->sources;
    }

    /** @return Collection<int, RapportVersion> */
    public function getVersions(): Collection
    {
        return $this->versions;
    }

    // --- CircuitSujet ---

    public function codeCircuit(): string
    {
        return $this->estDeDirection() ? RapportDirectionCircuit::CODE : RapportPoleCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutRapport::from($etape);
    }
}
