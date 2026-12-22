<?php

namespace App\Organisation\Domain\Entity;

use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\StatutAgent;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Agent du programme : situation administrative et rattachement. Aucune donnée médicale.
 */
#[ORM\Entity]
#[ORM\Table(name: 'agent')]
#[ORM\HasLifecycleCallbacks]
class Agent
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $matricule;

    #[ORM\Column(length: 120)]
    private string $nom;

    #[ORM\Column(length: 160)]
    private string $prenoms;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $fonction = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    #[ORM\Column(length: 30, enumType: StatutAgent::class)]
    private StatutAgent $statut;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $categorie = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $grade = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $corps = null;

    #[ORM\Column(length: 10, enumType: Site::class)]
    private Site $site;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateNaissance;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateEntreeProgramme = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $telephone = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $compte = null;

    public function __construct(string $matricule, string $nom, string $prenoms, Unite $unite, StatutAgent $statut, Site $site, \DateTimeImmutable $dateNaissance)
    {
        $this->matricule = $matricule;
        $this->nom = $nom;
        $this->prenoms = $prenoms;
        $this->unite = $unite;
        $this->statut = $statut;
        $this->site = $site;
        $this->dateNaissance = $dateNaissance;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMatricule(): string
    {
        return $this->matricule;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getPrenoms(): string
    {
        return $this->prenoms;
    }

    public function getFonction(): ?string
    {
        return $this->fonction;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function getStatut(): StatutAgent
    {
        return $this->statut;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function getGrade(): ?string
    {
        return $this->grade;
    }

    public function getCorps(): ?string
    {
        return $this->corps;
    }

    public function getSite(): Site
    {
        return $this->site;
    }

    public function getDateNaissance(): \DateTimeImmutable
    {
        return $this->dateNaissance;
    }

    public function getDateEntreeProgramme(): ?\DateTimeImmutable
    {
        return $this->dateEntreeProgramme;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function getCompte(): ?Utilisateur
    {
        return $this->compte;
    }

    public function modifier(
        string $nom,
        string $prenoms,
        Unite $unite,
        StatutAgent $statut,
        Site $site,
        \DateTimeImmutable $dateNaissance,
        ?string $fonction,
        ?string $categorie,
        ?string $grade,
        ?string $corps,
        ?\DateTimeImmutable $dateEntreeProgramme,
        ?string $email,
        ?string $telephone,
    ): static {
        $this->nom = $nom;
        $this->prenoms = $prenoms;
        $this->unite = $unite;
        $this->statut = $statut;
        $this->site = $site;
        $this->dateNaissance = $dateNaissance;
        $this->fonction = $fonction;
        $this->categorie = $categorie;
        $this->grade = $grade;
        $this->corps = $corps;
        $this->dateEntreeProgramme = $dateEntreeProgramme;
        $this->email = $email;
        $this->telephone = $telephone;

        return $this;
    }

    public function rattacherCompte(?Utilisateur $compte): static
    {
        $this->compte = $compte;

        return $this;
    }

    /**
     * Date prévisionnelle de départ à la retraite : date de naissance + âge légal.
     */
    public function dateRetraite(int $ageLegal): \DateTimeImmutable
    {
        return $this->dateNaissance->modify(sprintf('+%d years', $ageLegal));
    }
}
