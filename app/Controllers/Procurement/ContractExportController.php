<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Models\Procurement\NoticeOfAwardModel;
use App\Models\Procurement\NoticeToProceedModel;
use App\Models\Procurement\ProcurementSettingsModel;
use App\Models\Procurement\PurchaseOrderModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class ContractExportController extends BaseController
{
    public function exportNoaPdf(int $id)
    {
        $noa = (new NoticeOfAwardModel())->findWithDetails($id);
        if ($noa === null) {
            return $this->response->setStatusCode(404)->setBody('Notice of Award not found.');
        }

        return $this->renderPdf(
            'procurement/awards/print_noa',
            ['noa' => $noa],
            (string) $noa['noa_no']
        );
    }

    public function exportPoPdf(int $id)
    {
        $po = (new PurchaseOrderModel())->findWithDetails($id);
        if ($po === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Order not found.');
        }

        return $this->renderPdf(
            'procurement/po/print_po',
            ['po' => $po],
            (string) $po['po_no']
        );
    }

    public function exportNtpPdf(int $id)
    {
        $ntp = (new NoticeToProceedModel())->findWithDetails($id);
        if ($ntp === null) {
            return $this->response->setStatusCode(404)->setBody('Notice to Proceed not found.');
        }

        return $this->renderPdf(
            'procurement/ntp/print_ntp',
            ['ntp' => $ntp],
            (string) $ntp['ntp_no']
        );
    }

    /**
     * @param array<string, mixed> $viewData
     */
    private function renderPdf(string $viewName, array $viewData, string $docNumber)
    {
        $settings = (new ProcurementSettingsModel())->getAll();
        $lguName  = trim((string) ($settings['lgu_header_name'] ?? ''))
            ?: (string) ($this->data['SystemPreferences']['application_name'] ?? 'Municipal Government of Paete');

        $html = view($viewName, array_merge($viewData, [
            'lgu'      => $lguName,
            'settings' => $settings,
        ]));

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $docNumber) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }
}
