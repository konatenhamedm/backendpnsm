<?php

namespace App\Edition\Application\Service;

use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Fabrique les PDF (HTML → PDF A4) et les QR codes intégrés aux documents.
 */
class PdfService
{
    public function pdf(string $html): string
    {
        $options = (new Options())->set('defaultFont', 'DejaVu Sans')->set('isRemoteEnabled', false)->set('isHtml5ParserEnabled', true);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** QR code en image « data URI », à placer dans un <img>. */
    public function qr(string $contenu, int $taille = 180): string
    {
        return (new Builder(writer: new PngWriter(), data: $contenu, size: $taille, margin: 4))->build()->getDataUri();
    }
}
