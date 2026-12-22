<?php

namespace App\Document\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Document\Domain\Circuit\AttestationCircuit;
use App\Document\Domain\Enum\StatutApprobation;
use App\Organisation\Domain\Entity\Agent;
use App\Personnel\Domain\Entity\Stage;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Attestation de fin de stage ou de travail. Elle ne se supprime pas : signée, elle est opposable (QR de vérification).
 */
#[ORM\Entity]
#[ORM\Table(name: 'attestation')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class Attestation implements CircuitSujet
{
    use ApprobationTrait;
    use CommonFieldsTrait;

    public const STAGE = 'STAGE';
    public const TRAVAIL = 'TRAVAIL';

    #[ORM\Column(length: 10)]
    private string $type;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Stage $stage;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Agent $agent;

    public function __construct(string $reference, string $type, ?Stage $stage, ?Agent $agent, Utilisateur $createur)
    {
        ($type === self::STAGE && $stage !== null) || ($type === self::TRAVAIL && $agent !== null) || throw new DomainException('Une attestation de stage vise un stage, une attestation de travail vise un agent.', 422);
        [$this->reference, $this->type, $this->stage, $this->agent, $this->createur] = [$reference, $type, $stage, $agent, $createur];
    }

    public function codeCircuit(): string
    {
        return AttestationCircuit::CODE;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getStage(): ?Stage
    {
        return $this->stage;
    }

    public function getAgent(): ?Agent
    {
        return $this->agent;
    }

    /** Intitulé lisible : « Attestation de stage — Prénom NOM ». */
    public function getIntitule(): string
    {
        return $this->type === self::STAGE
            ? 'Attestation de stage — ' . $this->stage?->getPrenoms() . ' ' . mb_strtoupper((string) $this->stage?->getNom())
            : 'Attestation de travail — ' . $this->agent?->getPrenoms() . ' ' . mb_strtoupper((string) $this->agent?->getNom());
    }

    public function estBrouillon(): bool
    {
        return $this->statut === StatutApprobation::BROUILLON;
    }
}
