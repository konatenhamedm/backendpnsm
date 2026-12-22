<?php

namespace App\Document\Domain\Entity;

use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un destinataire d'une note de service publiée et la date à laquelle il l'a lue.
 */
#[ORM\Entity]
#[ORM\Table(name: 'note_service_accuse')]
#[ORM\UniqueConstraint(columns: ['note_id', 'utilisateur_id'])]
#[ORM\HasLifecycleCallbacks]
class AccuseNote
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'accuses')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private NoteService $note;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $luLe = null;

    public function __construct(NoteService $note, Utilisateur $utilisateur)
    {
        $this->note = $note;
        $this->utilisateur = $utilisateur;
    }

    public function lire(): void
    {
        $this->luLe ??= new \DateTimeImmutable();
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getLuLe(): ?\DateTimeImmutable
    {
        return $this->luLe;
    }
}
