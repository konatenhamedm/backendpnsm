<?php

namespace App\Security\Application\UseCase\Auth;

use App\Notification\Application\Service\Notifier;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Mot de passe oublié : lien à usage unique, valable une heure. La réponse est la même que l'adresse existe ou non,
 * pour ne pas révéler qui a un compte.
 */
class MotDePasseOublieUseCase
{
    private const VALIDITE = 3600;

    public function __construct(
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%env(APP_PUBLIC_URL)%')]
        private readonly string $urlPublique,
        #[Autowire('%kernel.environment%')]
        private readonly string $environnement,
    ) {
    }

    /**
     * @return array{envoye: true, jetonDemo?: string}
     */
    public function demander(string $email): array
    {
        $utilisateur = $this->utilisateurs->findOneByEmail($email);
        $jeton = null;
        if ($utilisateur !== null && $utilisateur->isActive()) {
            $jeton = $this->envoyerLien($utilisateur);
        }

        return ['envoye' => true] + ($jeton !== null && $this->environnement !== 'prod' ? ['jetonDemo' => $jeton] : []);
    }

    /** Réinitialisation lancée par un administrateur : même lien, envoyé à l'agent. */
    public function lancerPour(int $utilisateurId): void
    {
        $this->envoyerLien($this->utilisateurs->getById($utilisateurId));
    }

    public function reinitialiser(string $jeton, string $motDePasse): void
    {
        $entree = $this->cache->getItem($this->cle($jeton));
        $id = $entree->isHit() ? $entree->get() : throw new DomainException('Ce lien est invalide ou a expiré. Refaites une demande.', 410);

        $utilisateur = $this->utilisateurs->getById($id);
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));
        $utilisateur->reinitialiserEchecs();
        $this->utilisateurs->save($utilisateur);
        $this->cache->deleteItem($entree->getKey());
        $this->audit->log('auth.mot_de_passe_reinitialise', 'Utilisateur', $id, [], $utilisateur->getEmail());
    }

    private function envoyerLien(Utilisateur $utilisateur): string
    {
        $jeton = bin2hex(random_bytes(24));
        $this->cache->save($this->cache->getItem($this->cle($jeton))->set($utilisateur->getId())->expiresAfter(self::VALIDITE));
        $lien = rtrim($this->urlPublique, '/') . '/reinitialiser?jeton=' . $jeton;
        $this->notifier->envoyerEmail($utilisateur, 'Réinitialisation de votre mot de passe — PNSM 360', sprintf("Bonjour %s,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n%s\n\nSi vous n'avez rien demandé, ignorez ce message.", $utilisateur->getNomComplet(), $lien));
        $this->audit->log('auth.mot_de_passe_demande', 'Utilisateur', $utilisateur->getId(), [], $utilisateur->getEmail());

        return $jeton;
    }

    private function cle(string $jeton): string
    {
        return 'reset_' . hash('sha256', $jeton);
    }
}
