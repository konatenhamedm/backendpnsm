<?php

namespace App\Organisation\Application\DTO\Agent;

use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\StatutAgent;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveAgentRequest
{
    /**
     * @param list<\App\Security\Application\DTO\Utilisateur\RoleAttributionRequest> $compteRoles rôles du compte créé (Agent par défaut)
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 30)]
        public string $matricule = '',
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $nom = '',
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $prenoms = '',
        #[Assert\Positive]
        public int $uniteId = 0,
        public StatutAgent $statut = StatutAgent::FONCTIONNAIRE,
        public Site $site = Site::SIEGE,
        #[Assert\NotNull, Assert\LessThan('today', message: 'La date de naissance doit être passée.')]
        public ?\DateTimeImmutable $dateNaissance = null,
        public ?string $fonction = null,
        #[Assert\Length(max: 5)]
        public ?string $categorie = null,
        #[Assert\Length(max: 10)]
        public ?string $grade = null,
        #[Assert\Length(max: 120)]
        public ?string $corps = null,
        public ?\DateTimeImmutable $dateEntreeProgramme = null,
        #[Assert\Email]
        public ?string $email = null,
        public ?string $telephone = null,
        public ?int $compteId = null,
        /** Crée en même temps le compte de connexion de l'agent (réservé à l'administration). */
        public bool $creerCompte = false,
        #[Assert\Email]
        public ?string $compteEmail = null,
        #[Assert\Length(min: 8, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.')]
        public ?string $comptePassword = null,
        #[Assert\Valid]
        public array $compteRoles = [],
    ) {
    }
}
