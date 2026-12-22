<?php

namespace App\Tests\Guichet;

use App\Courrier\Domain\Entity\Courrier;
use App\Guichet\Domain\Entity\Demande;
use App\Guichet\Domain\Enum\StatutDemande;
use App\Shared\Domain\Exception\DomainException;
use PHPUnit\Framework\TestCase;

final class EchangesDemandeTest extends TestCase
{
    private function demande(): Demande
    {
        return new Demande('PNSM/GU/2026/00001', 'AUTRE', 'Awa', null, 'Awa@Mail.ci', null, 'Objet', [], [], (new \ReflectionClass(Courrier::class))->newInstanceWithoutConstructor());
    }

    public function testUnMessageDuPublicRouvreUneDemandeRepondue(): void
    {
        $d = $this->demande();
        $d->repondre('Voici la réponse.');
        self::assertSame(StatutDemande::REPONDUE, $d->getStatut());
        $d->recevoirMessage();
        self::assertSame(StatutDemande::EN_COURS, $d->getStatut());
    }

    public function testUneDemandeClotureeNeRecoitPlusDeMessage(): void
    {
        $d = $this->demande();
        $d->cloturer();
        self::assertFalse($d->peutEchanger());
        $this->expectException(DomainException::class);
        $d->recevoirMessage();
    }

    public function testLEmailSeComparePeuImporteLaCasse(): void
    {
        self::assertTrue($this->demande()->correspond(' awa@mail.CI '));
    }
}
