<?php

namespace App\Security\Application\UseCase\Auth;

use App\Notification\Application\Service\Notifier;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Application\DTO\Auth\LoginRequest;
use App\Security\Application\DTO\Auth\LoginResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Security\Infrastructure\Security\JwtService;
use App\Shared\Domain\Exception\DomainException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Connexion : verrouillage après plusieurs échecs, puis double authentification par e-mail
 * pour les rôles sensibles quand elle est activée dans les paramètres.
 */
class LoginUseCase
{
    private const ROLES_DOUBLE_FACTEUR = [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::ADMIN, RoleCode::SECR_CENTRAL];
    private const DEFI_VALIDITE = 600;
    private const ESSAIS_MAX = 5;

    public function __construct(
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly JwtService $jwt,
        private readonly GetCurrentUserUseCase $profil,
        private readonly AuditLogger $audit,
        private readonly ParametreService $parametres,
        private readonly Notifier $notifier,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%kernel.environment%')]
        private readonly string $environnement,
    ) {
    }

    /**
     * @return LoginResponse|array{etape: string, defi: string, codeDemo?: string}
     */
    public function execute(LoginRequest $demande): LoginResponse|array
    {
        $utilisateur = $this->utilisateurs->findOneByEmail($demande->email);

        if ($utilisateur !== null && $utilisateur->estVerrouille()) {
            throw new DomainException(sprintf('Compte verrouillé après trop d\'échecs. Réessayez après %s ou réinitialisez votre mot de passe.', $utilisateur->getVerrouilleJusqua()->format('H:i')), 423);
        }
        if ($utilisateur === null || !$this->hasher->isPasswordValid($utilisateur, $demande->password)) {
            if ($utilisateur !== null) {
                $utilisateur->enregistrerEchec($this->parametres->getInt(ParametreCle::AUTH_MAX_ECHECS), $this->parametres->getInt(ParametreCle::AUTH_VERROUILLAGE_MINUTES));
                $this->utilisateurs->save($utilisateur);
            }
            $this->audit->log('auth.echec', 'Utilisateur', null, ['email' => $demande->email], $demande->email);
            throw new DomainException('Identifiants invalides.', 401);
        }
        if (!$utilisateur->isActive()) {
            throw new DomainException('Votre compte a été désactivé.', 403);
        }

        if ($this->parametres->getBool(ParametreCle::AUTH_DOUBLE_FACTEUR) && $this->exigeDoubleFacteur($utilisateur)) {
            return $this->lancerDefi($utilisateur);
        }

        return $this->ouvrirSession($utilisateur);
    }

    public function verifierCode(string $defi, string $code): LoginResponse
    {
        $entree = $this->cache->getItem('defi_' . hash('sha256', $defi));
        $donnees = $entree->isHit() ? $entree->get() : throw new DomainException('Code expiré : reconnectez-vous.', 401);

        if (!hash_equals($donnees['code'], hash('sha256', trim($code)))) {
            if (++$donnees['essais'] >= self::ESSAIS_MAX) {
                $this->cache->deleteItem($entree->getKey());
                throw new DomainException('Trop d\'essais : reconnectez-vous.', 401);
            }
            $this->cache->save($entree->set($donnees));
            throw new DomainException('Code incorrect.', 401);
        }
        $this->cache->deleteItem($entree->getKey());

        return $this->ouvrirSession($this->utilisateurs->getById($donnees['utilisateur']));
    }

    private function exigeDoubleFacteur(Utilisateur $utilisateur): bool
    {
        foreach (self::ROLES_DOUBLE_FACTEUR as $role) {
            if ($utilisateur->aLeRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{etape: string, defi: string, codeDemo?: string}
     */
    private function lancerDefi(Utilisateur $utilisateur): array
    {
        $defi = bin2hex(random_bytes(16));
        $code = (string) random_int(100000, 999999);
        $this->cache->save($this->cache->getItem('defi_' . hash('sha256', $defi))->set(['utilisateur' => $utilisateur->getId(), 'code' => hash('sha256', $code), 'essais' => 0])->expiresAfter(self::DEFI_VALIDITE));
        $this->notifier->envoyerEmail($utilisateur, 'Votre code de connexion PNSM 360', sprintf("Votre code de connexion est : %s\nIl est valable 10 minutes. Si vous n'êtes pas à l'origine de cette connexion, changez votre mot de passe.", $code));

        return ['etape' => 'DOUBLE_FACTEUR', 'defi' => $defi] + ($this->environnement === 'prod' ? [] : ['codeDemo' => $code]);
    }

    private function ouvrirSession(Utilisateur $utilisateur): LoginResponse
    {
        $utilisateur->reinitialiserEchecs();
        $utilisateur->enregistrerConnexion();
        $this->utilisateurs->save($utilisateur);
        $this->audit->log('auth.connexion', 'Utilisateur', $utilisateur->getId(), [], $utilisateur->getEmail());

        return new LoginResponse(
            $this->jwt->generate(['sub' => $utilisateur->getId(), 'email' => $utilisateur->getEmail()]),
            $this->jwt->getTtl(),
            $this->profil->execute($utilisateur),
        );
    }
}
