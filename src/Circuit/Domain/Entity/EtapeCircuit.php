<?php

namespace App\Circuit\Domain\Entity;

use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Mapping as ORM;

/**
 * Historique d'un dossier : qui a fait quoi, quand, et au nom de qui. Jamais modifié ni supprimé.
 */
#[ORM\Entity]
#[ORM\Table(name: 'etape_circuit')]
#[ORM\Index(columns: ['circuit', 'sujet_id'])]
class EtapeCircuit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40)]
    private string $circuit;

    #[ORM\Column]
    private int $sujetId;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $de;

    #[ORM\Column(length: 40)]
    private string $vers;

    #[ORM\Column(length: 40)]
    private string $action;

    /** Vide quand le passage d'étape est automatique (tâche planifiée). */
    #[ORM\ManyToOne]
    private ?Utilisateur $acteur;

    #[ORM\ManyToOne]
    private ?Utilisateur $parDelegationDe;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $commentaire;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $survenuAt;

    public function __construct(string $circuit, int $sujetId, ?string $de, string $vers, string $action, ?Utilisateur $acteur, ?Utilisateur $parDelegationDe = null, ?string $commentaire = null)
    {
        $this->circuit = $circuit;
        $this->sujetId = $sujetId;
        $this->de = $de;
        $this->vers = $vers;
        $this->action = $action;
        $this->acteur = $acteur;
        $this->parDelegationDe = $parDelegationDe;
        $this->commentaire = $commentaire;
        $this->survenuAt = new \DateTimeImmutable();
    }

    public function getDe(): ?string
    {
        return $this->de;
    }

    public function getVers(): string
    {
        return $this->vers;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getActeur(): ?Utilisateur
    {
        return $this->acteur;
    }

    public function getParDelegationDe(): ?Utilisateur
    {
        return $this->parDelegationDe;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function getSurvenuAt(): \DateTimeImmutable
    {
        return $this->survenuAt;
    }
}
