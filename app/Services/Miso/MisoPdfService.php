<?php

namespace App\Services\Miso;

use Dompdf\Dompdf;
use Dompdf\Options;

class MisoPdfService
{
    public function renderMaintenanceSlipPdf(array $ticketData, string $qrDataUri = '', array $settings = []): string
    {
        $html = view('miso/pdf/maintenance_slip', [
            'ticket' => $ticketData,
            'qrDataUri' => $qrDataUri,
            'settings' => $settings,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
