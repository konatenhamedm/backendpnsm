<?php

namespace App\Organisation\Application\UseCase\Agent;

use App\Organisation\Application\DTO\Agent\AgentResponse;
use App\Organisation\Application\DTO\Agent\SaveAgentRequest;
use App\Organisation\Application\Service\AgentFactory;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Application\DTO\Utilisateur\CreateUtilisateurRequest;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Application\UseCase\Utilisateur\CreateUtilisateurUseCase;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crée un agent (id null) ou modifie un agent existant. Sur demande, crée en même temps son compte de connexion
 * (administration seulement) : tout ou rien, et le mot de passe provisoire n'est montré qu'une fois.
 */
class SaveAgentUseCase
{
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly AgentFactory $factory,
        private readonly ParametreService $parametres,
        private readonly AuditLogger $audit,
        private readonly CreateUtilisateurUseCase $creerCompte,
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly PermissionChecker $permissions,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function execute(?int $id, SaveAgentRequest $demande, Utilisateur $acteur): AgentResponse
    {
        return $this->em->wrapInTransaction(function () use ($id, $demande, $acteur): AgentResponse {
            $agent = $this->factory->appliquer($id !== null ? $this->agents->getById($id) : null, $demande);
            $compteCree = null;
            if ($demande->creerCompte) {
                $this->permissions->peut($acteur, ModuleCode::ADMINISTRATION, PermissionAction::CREER) || throw new ForbiddenException('Seule l\'administration crée un compte.');
                $agent->getCompte() === null || throw new DomainException('Cet agent a déjà un compte.', 409);
                $email = $demande->compteEmail ?: $demande->email ?: throw new DomainException('Indiquez l\'e-mail de connexion du compte.', 422);
                $motDePasse = $demande->comptePassword ?: $this->motDePasseProvisoire();
                $compte = $this->creerCompte->execute(new CreateUtilisateurRequest($email, $demande->nom, $demande->prenoms, $motDePasse, $demande->compteRoles), $acteur);
                $agent->rattacherCompte($this->utilisateurs->getById($compte->id));
                $compteCree = ['email' => $compte->email, 'motDePasseProvisoire' => $motDePasse];
            }

            $this->agents->save($agent);
            $this->audit->log($id === null ? 'agent.cree' : 'agent.modifie', 'Agent', $agent->getId(), ['matricule' => $agent->getMatricule(), 'compteCree' => $compteCree !== null]);

            return AgentResponse::from($agent, $this->parametres->getInt(ParametreCle::AGE_RETRAITE), $compteCree);
        });
    }

    private function motDePasseProvisoire(): string
    {
        return implode('', array_map(static fn () => self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)], range(1, 12)));
    }
}
