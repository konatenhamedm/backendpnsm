<?php

namespace App\Presence\Application\Service;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Presence\Application\DTO\PointerRequest;
use App\Presence\Domain\Entity\Pointage;
use App\Presence\Domain\Enum\ModePointage;
use App\Presence\Domain\Enum\SensPointage;
use App\Presence\Domain\Enum\SourcePointage;
use App\Presence\Domain\Repository\PointageRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Pointage d'arrivée et de départ : depuis le réseau du siège ou de l'annexe, par le QR code de l'entrée,
 * ou en télétravail si ce statut est admis. Un seul pointage par agent et par jour ouvré.
 */
class PointageService
{
    public function __construct(
        private readonly PointageRepositoryInterface $pointages,
        private readonly AgentRepositoryInterface $agents,
        private readonly CalendrierService $calendrier,
        private readonly ParametreService $parametres,
        private readonly CodeQrService $qr,
    ) {
    }

    public function pointer(Utilisateur $acteur, PointerRequest $d, ?string $ip, ?\DateTimeImmutable $maintenant = null): Pointage
    {
        $maintenant ??= new \DateTimeImmutable();
        $agent = $this->agents->findOneByCompte($acteur)
            ?? throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent : pointage impossible.', 422);
        if (!$this->calendrier->estJourOuvre($maintenant)) {
            throw new DomainException('Pas de pointage un jour non ouvré.', 409);
        }

        $source = $this->source($d, $ip, $maintenant);
        $existant = $this->pointages->findOneDuJour($agent, $maintenant);

        if ($d->sens === SensPointage::ARRIVEE) {
            $existant === null || throw new DomainException('Vous avez déjà pointé votre arrivée aujourd\'hui.', 409);
            $pointage = new Pointage($agent, $maintenant, $d->teletravail ? ModePointage::TELETRAVAIL : ModePointage::BUREAU, $source);
        } else {
            $existant !== null || throw new DomainException('Pointez d\'abord votre arrivée.', 409);
            $existant->getDepartAt() === null || throw new DomainException('Vous avez déjà pointé votre départ aujourd\'hui.', 409);
            $existant->partir($maintenant);
            $pointage = $existant;
        }
        $this->pointages->save($pointage);

        return $pointage;
    }

    public function enRetard(Pointage $pointage): bool
    {
        [$h, $m] = array_map('intval', explode(':', $this->parametres->get(ParametreCle::HORAIRE_ARRIVEE)));

        return $pointage->getArriveeAt() > $pointage->getJour()->setTime($h, $m, 59);
    }

    private function source(PointerRequest $d, ?string $ip, \DateTimeImmutable $maintenant): SourcePointage
    {
        if ($d->teletravail) {
            $this->parametres->getBool(ParametreCle::TELETRAVAIL_ADMIS) || throw new DomainException('Le télétravail n\'est pas un statut admis.', 422);

            return SourcePointage::DECLARATION;
        }
        if ($d->code !== null && $d->code !== '') {
            return $this->qr->estValide($d->code, $maintenant) ? SourcePointage::QR : throw new ForbiddenException('Code de pointage invalide ou périmé.');
        }

        $reseaux = array_filter(array_map('trim', explode(',', $this->parametres->get(ParametreCle::RESEAUX_POINTAGE))));
        if ($reseaux !== [] && ($ip === null || !IpUtils::checkIp($ip, array_values($reseaux)))) {
            throw new ForbiddenException('Pointez depuis le réseau du siège ou de l\'annexe, ou scannez le QR code de l\'entrée.');
        }

        return SourcePointage::RESEAU;
    }
}
