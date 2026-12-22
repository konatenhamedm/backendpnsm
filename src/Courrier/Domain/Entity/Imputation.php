<?php

namespace App\Courrier\Domain\Entity;

use App\Courrier\Domain\Enum\MentionImputation;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Destinataire d'un courrier (un pôle ou un agent) avec ses mentions. Un seul est « pilote » :
 * il traite et rédige la réponse, les autres sont en copie.
 */
#[ORM\Entity]
#[ORM\Table(name: 'imputation')]
#[ORM\HasLifecycleCallbacks]
class Imputation
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'imputations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Courrier $courrier;

    #[ORM\ManyToOne]
    private ?Unite $unite;

    #[ORM\ManyToOne]
    private ?Agent $agent;

    #[ORM\Column]
    private bool $pilote;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $mentions;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $instructions;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $imputePar;

    /** Imputation faite par le secrétariat central au nom du Directeur : la mention figure sur la fiche. */
    #[ORM\Column]
    private bool $parDelegationDuDirecteur;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $accuseReceptionAt = null;

    /**
     * @param list<MentionImputation> $mentions
     */
    public function __construct(Courrier $courrier, ?Unite $unite, ?Agent $agent, bool $pilote, array $mentions, ?string $instructions, Utilisateur $imputePar, bool $parDelegationDuDirecteur)
    {
        $this->courrier = $courrier;
        $this->unite = $unite;
        $this->agent = $agent;
        $this->pilote = $pilote;
        $this->mentions = array_map(static fn (MentionImputation $m) => $m->value, $mentions);
        $this->instructions = $instructions;
        $this->imputePar = $imputePar;
        $this->parDelegationDuDirecteur = $parDelegationDuDirecteur;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUnite(): ?Unite
    {
        return $this->unite;
    }

    public function getAgent(): ?Agent
    {
        return $this->agent;
    }

    public function isPilote(): bool
    {
        return $this->pilote;
    }

    public function retirerPilotage(): void
    {
        $this->pilote = false;
    }

    /**
     * @return list<MentionImputation>
     */
    public function getMentions(): array
    {
        return array_map(MentionImputation::from(...), $this->mentions);
    }

    public function aLaMention(MentionImputation $mention): bool
    {
        return \in_array($mention->value, $this->mentions, true);
    }

    public function getInstructions(): ?string
    {
        return $this->instructions;
    }

    public function getImputePar(): Utilisateur
    {
        return $this->imputePar;
    }

    public function isParDelegationDuDirecteur(): bool
    {
        return $this->parDelegationDuDirecteur;
    }

    public function getAccuseReceptionAt(): ?\DateTimeImmutable
    {
        return $this->accuseReceptionAt;
    }

    public function accuserReception(): void
    {
        $this->accuseReceptionAt ??= new \DateTimeImmutable();
    }

    /** Libellé du destinataire : le pôle, ou l'agent. */
    public function libelleDestinataire(): string
    {
        return $this->agent !== null ? $this->agent->getPrenoms() . ' ' . $this->agent->getNom() : (string) $this->unite?->getNom();
    }
}
