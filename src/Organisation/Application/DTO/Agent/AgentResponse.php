<?php

namespace App\Organisation\Application\DTO\Agent;

use App\Organisation\Domain\Entity\Agent;

final readonly class AgentResponse
{
    public function __construct(
        public int $id,
        public string $matricule,
        public string $nom,
        public string $prenoms,
        public ?string $fonction,
        public int $uniteId,
        public string $uniteNom,
        public string $statut,
        public ?string $categorie,
        public ?string $grade,
        public ?string $corps,
        public string $site,
        public string $dateNaissance,
        public ?string $dateEntreeProgramme,
        public ?string $email,
        public ?string $telephone,
        public ?int $compteId,
        public string $dateRetraite,
        public bool $isActive,
        public ?string $photo = null,
        /** Présent seulement à la création du compte : identifiant et mot de passe provisoire, montrés une seule fois. @var array{email: string, motDePasseProvisoire: string}|null */
        public ?array $compteCree = null,
    ) {
    }

    /**
     * @param array{email: string, motDePasseProvisoire: string}|null $compteCree
     */
    public static function from(Agent $agent, int $ageRetraite, ?array $compteCree = null): self
    {
        return new self(
            (int) $agent->getId(),
            $agent->getMatricule(),
            $agent->getNom(),
            $agent->getPrenoms(),
            $agent->getFonction(),
            (int) $agent->getUnite()->getId(),
            $agent->getUnite()->getNom(),
            $agent->getStatut()->value,
            $agent->getCategorie(),
            $agent->getGrade(),
            $agent->getCorps(),
            $agent->getSite()->value,
            $agent->getDateNaissance()->format('Y-m-d'),
            $agent->getDateEntreeProgramme()?->format('Y-m-d'),
            $agent->getEmail(),
            $agent->getTelephone(),
            $agent->getCompte()?->getId(),
            $agent->dateRetraite($ageRetraite)->format('Y-m-d'),
            $agent->isActive(),
            $agent->getCompte()?->getPhoto()?->toRfc4122(),
            $compteCree,
        );
    }
}
