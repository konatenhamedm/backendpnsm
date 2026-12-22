<?php

namespace App\Security\Domain\Entity;

use App\Security\Domain\Enum\Perimetre;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Compte de connexion. Un compte se désactive, il ne se supprime jamais :
 * on garde ainsi la trace de ses actions.
 */
#[ORM\Entity]
#[ORM\Table(name: 'utilisateur')]
#[ORM\HasLifecycleCallbacks]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 120)]
    private string $nom;

    #[ORM\Column(length: 160)]
    private string $prenoms;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $derniereConnexionAt = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $echecsConnexion = 0;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $verrouilleJusqua = null;

    /** Identifiant de la photo de profil (pièce du module Fichier). */
    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?\Symfony\Component\Uid\Uuid $photo = null;

    /** @var Collection<int, UtilisateurRole> */
    #[ORM\OneToMany(mappedBy: 'utilisateur', targetEntity: UtilisateurRole::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $attributions;

    public function __construct(string $email, string $nom, string $prenoms)
    {
        $this->email = mb_strtolower($email);
        $this->nom = $nom;
        $this->prenoms = $prenoms;
        $this->attributions = new ArrayCollection();
    }

    /** Compte un échec de connexion ; verrouille le compte au-delà du seuil. */
    public function enregistrerEchec(int $maximum, int $minutes): void
    {
        if (++$this->echecsConnexion >= $maximum) {
            $this->verrouilleJusqua = new \DateTimeImmutable("+{$minutes} minutes");
            $this->echecsConnexion = 0;
        }
    }

    public function reinitialiserEchecs(): void
    {
        $this->echecsConnexion = 0;
        $this->verrouilleJusqua = null;
    }

    public function estVerrouille(): bool
    {
        return $this->verrouilleJusqua !== null && $this->verrouilleJusqua > new \DateTimeImmutable();
    }

    public function getVerrouilleJusqua(): ?\DateTimeImmutable
    {
        return $this->verrouilleJusqua;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getPrenoms(): string
    {
        return $this->prenoms;
    }

    public function getPhoto(): ?\Symfony\Component\Uid\Uuid
    {
        return $this->photo;
    }

    public function definirPhoto(?\Symfony\Component\Uid\Uuid $photo): void
    {
        $this->photo = $photo;
    }

    public function getNomComplet(): string
    {
        return trim($this->nom . ' ' . $this->prenoms);
    }

    public function renommer(string $nom, string $prenoms): static
    {
        $this->nom = $nom;
        $this->prenoms = $prenoms;

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $passwordHash): static
    {
        $this->password = $passwordHash;

        return $this;
    }

    public function getDerniereConnexionAt(): ?\DateTimeImmutable
    {
        return $this->derniereConnexionAt;
    }

    public function enregistrerConnexion(): void
    {
        $this->derniereConnexionAt = new \DateTimeImmutable();
    }

    /**
     * @return Collection<int, UtilisateurRole>
     */
    public function getAttributions(): Collection
    {
        return $this->attributions;
    }

    /**
     * Remplace l'ensemble des attributions du compte.
     *
     * @param list<UtilisateurRole> $nouvelles
     */
    public function remplacerAttributions(array $nouvelles): void
    {
        $this->attributions->clear();
        foreach ($nouvelles as $attribution) {
            $this->attributions->add($attribution);
        }
    }

    /**
     * Rôles effectifs à une date donnée.
     *
     * @return list<Role>
     */
    public function getRolesEffectifs(?\DateTimeImmutable $date = null): array
    {
        $date ??= new \DateTimeImmutable();

        return array_values($this->attributions
            ->filter(static fn (UtilisateurRole $a) => $a->estEffectifLe($date))
            ->map(static fn (UtilisateurRole $a) => $a->getRole())
            ->toArray());
    }

    public function aLeRole(RoleCode $code): bool
    {
        foreach ($this->getRolesEffectifs() as $role) {
            if ($role->getCode() === $code) {
                return true;
            }
        }

        return false;
    }

    /**
     * Périmètre le plus large parmi les rôles effectifs : programme > pôle > dossiers propres.
     */
    public function getPerimetre(): Perimetre
    {
        $perimetres = array_map(static fn (Role $r) => $r->getPerimetre(), $this->getRolesEffectifs());

        return match (true) {
            \in_array(Perimetre::PROGRAMME, $perimetres, true) => Perimetre::PROGRAMME,
            \in_array(Perimetre::POLE, $perimetres, true) => Perimetre::POLE,
            default => Perimetre::DOSSIERS_PROPRES,
        };
    }

    public function getRoles(): array
    {
        return array_values(array_unique([
            'ROLE_USER',
            ...array_map(static fn (Role $r) => 'ROLE_' . $r->getCode()->value, $this->getRolesEffectifs()),
        ]));
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function eraseCredentials(): void
    {
    }
}
