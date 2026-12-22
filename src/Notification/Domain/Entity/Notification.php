<?php

namespace App\Notification\Domain\Entity;

use App\Notification\Domain\Enum\RubriqueNotification;
use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Mapping as ORM;

/**
 * Message adressé à un compte : visible dans la cloche, et envoyé par e-mail selon sa préférence.
 */
#[ORM\Entity]
#[ORM\Table(name: 'notification')]
#[ORM\Index(columns: ['destinataire_id', 'lue_at'])]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $destinataire;

    #[ORM\Column(length: 20, enumType: RubriqueNotification::class)]
    private RubriqueNotification $rubrique;

    #[ORM\Column(length: 160)]
    private string $titre;

    #[ORM\Column(type: 'text')]
    private string $message;

    /** Chemin du dossier concerné dans l'interface (ex. /courriers/12). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lien;

    #[ORM\Column]
    private bool $urgente;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lueAt = null;

    /** Date d'envoi par e-mail ; vide tant que le récapitulatif n'est pas parti. */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $envoyeeAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $creeAt;

    public function __construct(Utilisateur $destinataire, RubriqueNotification $rubrique, string $titre, string $message, ?string $lien, bool $urgente)
    {
        $this->destinataire = $destinataire;
        $this->rubrique = $rubrique;
        $this->titre = $titre;
        $this->message = $message;
        $this->lien = $lien;
        $this->urgente = $urgente;
        $this->creeAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestinataire(): Utilisateur
    {
        return $this->destinataire;
    }

    public function getRubrique(): RubriqueNotification
    {
        return $this->rubrique;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getLien(): ?string
    {
        return $this->lien;
    }

    public function isUrgente(): bool
    {
        return $this->urgente;
    }

    public function isLue(): bool
    {
        return $this->lueAt !== null;
    }

    public function getCreeAt(): \DateTimeImmutable
    {
        return $this->creeAt;
    }

    public function marquerLue(): void
    {
        $this->lueAt ??= new \DateTimeImmutable();
    }

    public function marquerEnvoyee(): void
    {
        $this->envoyeeAt ??= new \DateTimeImmutable();
    }
}
