<?php

namespace App\Document\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Document\Domain\Circuit\BonCommandeCircuit;
use App\Document\Domain\Enum\StatutApprobation;
use App\Organisation\Domain\Entity\Unite;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Bon de commande : fournisseur, lignes chiffrées (FCFA), imputation budgétaire. Le total est calculé, jamais saisi.
 */
#[ORM\Entity]
#[ORM\Table(name: 'bon_commande')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class BonCommande implements CircuitSujet
{
    use ApprobationTrait;
    use CommonFieldsTrait;

    #[ORM\Column(length: 200)]
    private string $fournisseur;

    #[ORM\Column(length: 255)]
    private string $objet;

    /** @var list<array{designation: string, quantite: int, prixUnitaire: int}> */
    #[ORM\Column(type: Types::JSON)]
    private array $lignes = [];

    #[ORM\Column(type: Types::BIGINT)]
    private int $montant = 0;

    /** Projet, ligne budgétaire ou financement imputé. */
    #[ORM\Column(length: 200, nullable: true)]
    private ?string $imputation = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $livraisonAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    public function __construct(string $reference, Unite $unite, Utilisateur $createur)
    {
        [$this->reference, $this->unite, $this->createur] = [$reference, $unite, $createur];
    }

    /**
     * @param list<array{designation: string, quantite: int, prixUnitaire: int}> $lignes
     */
    public function rediger(string $fournisseur, string $objet, array $lignes, ?string $imputation, ?\DateTimeImmutable $livraisonAt): void
    {
        $this->statut === StatutApprobation::BROUILLON || throw new DomainException('Seul un brouillon se modifie.', 409);
        $lignes !== [] || throw new DomainException('Un bon de commande comporte au moins une ligne.', 422);
        [$this->fournisseur, $this->objet, $this->lignes, $this->imputation, $this->livraisonAt] = [$fournisseur, $objet, $lignes, $imputation, $livraisonAt];
        $this->montant = array_sum(array_map(static fn (array $l) => $l['quantite'] * $l['prixUnitaire'], $lignes));
    }

    public function codeCircuit(): string
    {
        return BonCommandeCircuit::CODE;
    }

    public function getFournisseur(): string
    {
        return $this->fournisseur;
    }

    public function getObjet(): string
    {
        return $this->objet;
    }

    /**
     * @return list<array{designation: string, quantite: int, prixUnitaire: int}>
     */
    public function getLignes(): array
    {
        return $this->lignes;
    }

    public function getMontant(): int
    {
        return $this->montant;
    }

    public function getImputation(): ?string
    {
        return $this->imputation;
    }

    public function getLivraisonAt(): ?\DateTimeImmutable
    {
        return $this->livraisonAt;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }
}
