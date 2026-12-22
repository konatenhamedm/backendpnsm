<?php

namespace App\Mission\Application\DTO;

use App\Mission\Domain\Enum\TypeMission;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Demande de mission (brouillon). Les montants sont en FCFA.
 */
final readonly class SaveMissionRequest
{
    /**
     * @param list<MembreRequest> $equipe
     */
    public function __construct(
        public TypeMission $type = TypeMission::MISSION_TERRAIN,
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $objet = '',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $lieu = '',
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateDebut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateFin = null,
        #[Assert\Length(max: 160)]
        public ?string $organisateur = null,
        #[Assert\Length(max: 160)]
        public ?string $financeur = null,
        #[Assert\Length(max: 160)]
        public ?string $vehicule = null,
        #[Assert\PositiveOrZero]
        public ?int $budget = null,
        #[Assert\Length(max: 60)]
        public ?string $pilier = null,
        #[Assert\Valid]
        public array $equipe = [],
    ) {
    }

    #[Assert\IsTrue(message: 'La date de fin doit suivre la date de début.')]
    public function isPeriodeValide(): bool
    {
        return $this->dateDebut === null || $this->dateFin === null || $this->dateFin >= $this->dateDebut;
    }

    #[Assert\IsTrue(message: 'Un seul membre de l\'équipe doit être chef de mission.')]
    public function isChefUnique(): bool
    {
        return $this->equipe === [] || \count(array_filter($this->equipe, static fn (MembreRequest $m) => $m->chef)) === 1;
    }
}
