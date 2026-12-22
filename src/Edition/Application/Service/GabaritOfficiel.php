<?php

namespace App\Edition\Application\Service;

use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Modèle officiel commun : en-tête de la République, programme, corps, bloc de signature avec QR de vérification.
 */
class GabaritOfficiel
{
    public function __construct(
        private readonly PdfService $pdf,
        private readonly ParametreService $parametres,
        #[Autowire('%env(APP_PUBLIC_URL)%')]
        private readonly string $urlPublique,
        #[Autowire('%kernel.project_dir%/assets/logo-pnsm360.png')]
        private readonly string $fichierLogo,
    ) {
    }

    public static function e(?string $texte): string
    {
        return htmlspecialchars((string) $texte, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Texte libre → paragraphes HTML sûrs. */
    public static function paragraphes(?string $texte): string
    {
        return nl2br(self::e($texte));
    }

    public function urlVerification(string $code): string
    {
        return rtrim($this->urlPublique, '/') . '/verifier/' . $code;
    }

    public function urlPublique(string $chemin): string
    {
        return rtrim($this->urlPublique, '/') . $chemin;
    }

    /**
     * @param string $reference numéro du document, rappelé en haut à droite
     * @param string $titre intitulé du document
     * @param string $contenu corps HTML (déjà échappé par l'appelant)
     * @param array{signataire: string, date: string, code: string}|null $signature null = document non signé (projet)
     */
    public function document(string $reference, string $titre, string $contenu, ?array $signature = null, ?string $qrContenu = null, ?string $mentionQr = null): string
    {
        $e = self::e(...);
        $logo = is_file($this->fichierLogo) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($this->fichierLogo)) : '';
        $adresse = $e($this->parametres->get(ParametreCle::ADRESSE_PROGRAMME));
        $bloc = '';
        if ($signature !== null) {
            $qr = $this->pdf->qr($qrContenu ?? $this->urlVerification($signature['code']), 160);
            $bloc = sprintf(
                '<table class="signature"><tr><td class="qr"><img src="%s" width="95"><div class="petit">%s</div></td><td class="sig">Fait à Abidjan, le %s<br><br><b>%s</b><br><span class="petit">Signé électroniquement — code %s</span></td></tr></table>',
                $qr, $e($mentionQr ?? 'Scannez pour vérifier l\'authenticité de ce document'), $e($signature['date']), $e($signature['signataire']), $e($signature['code']),
            );
        } elseif ($qrContenu !== null) {
            $bloc = sprintf('<table class="signature"><tr><td class="qr"><img src="%s" width="95"><div class="petit">%s</div></td><td></td></tr></table>', $this->pdf->qr($qrContenu, 160), $e($mentionQr ?? ''));
        }

        return <<<HTML
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><style>
@page { margin: 28px 40px 50px 40px; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111; line-height: 1.45; }
.entete { width: 100%; border-collapse: collapse; }
.entete td { vertical-align: top; font-size: 9.5px; text-transform: uppercase; }
.republique { text-align: right; } .programme { text-align: left; }
.barre { width: 100%; border-collapse: collapse; margin: 8px 0 14px; } .barre td { height: 4px; padding: 0; width: 33.3%; border-bottom: 1px solid #ddd; }
h1 { text-align: center; font-size: 15px; margin: 14px 0 4px; text-transform: uppercase; letter-spacing: .5px; }
.ref { text-align: center; color: #444; margin-bottom: 14px; }
table.lignes { width: 100%; border-collapse: collapse; margin: 8px 0; }
table.lignes th { background: #e8f3ec; text-align: left; } table.lignes th, table.lignes td { border: 1px solid #999; padding: 4px 6px; }
table.cles td { padding: 2px 6px 2px 0; vertical-align: top; } table.cles td:first-child { color: #555; width: 130px; }
.signature { width: 100%; margin-top: 28px; } .signature td { vertical-align: bottom; } .signature .sig { text-align: right; } .qr { width: 130px; }
.petit { font-size: 8px; color: #555; }
.pied { position: fixed; bottom: -30px; left: 0; right: 0; text-align: center; font-size: 8px; color: #666; border-top: 1px solid #ccc; padding-top: 4px; }
.projet { color: #b45309; text-align: center; font-weight: bold; border: 1px dashed #b45309; padding: 4px; margin-bottom: 10px; }
</style></head><body>
<table class="entete"><tr>
<td class="programme"><img src="{$logo}" height="60" style="margin-bottom:4px"><br><b>Ministère de la Santé, de l'Hygiène publique<br>et de la Couverture Maladie Universelle</b><br>Programme National de Santé Mentale</td>
<td class="republique"><b>République de Côte d'Ivoire</b><br>Union – Discipline – Travail</td></tr></table>
<table class="barre"><tr><td style="background:#f77f00"></td><td style="background:#ffffff"></td><td style="background:#009e60"></td></tr></table>
<h1>{$e($titre)}</h1><div class="ref">{$e($reference)}</div>
{$contenu}
{$bloc}
<div class="pied">PNSM 360 — {$adresse}</div>
</body></html>
HTML;
    }

    public function rendre(string $html): string
    {
        return $this->pdf->pdf($html);
    }
}
