<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * DINEMANAGER — SERVICE DE GÉNÉRATION PDF (DOMPDF)
 */
class PdfService
{
    /**
     * Génère et envoie un document PDF au navigateur à partir d'un contenu HTML
     */
    public static function streamHtml(string $html, string $filename, bool $attachment = true): void
    {
        if (!class_exists(Dompdf::class)) {
            throw new RuntimeException('Dompdf est introuvable : lancez « composer require dompdf/dompdf » ou envoyez le dossier vendor/.');
        }

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans'); // accents et caractères spéciaux
        $options->set('isRemoteEnabled', false);     // aucune ressource externe

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // On vide tout tampon de sortie pour ne pas corrompre le PDF
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $dompdf->stream($filename, ['Attachment' => $attachment]);
        exit;
    }
}
