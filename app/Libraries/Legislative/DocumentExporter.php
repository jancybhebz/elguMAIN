<?php

namespace App\Libraries\Legislative;

use App\Models\Legislative\AuthorModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\MeasureVersionModel;
use App\Models\Legislative\TransmittalModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

class DocumentExporter
{
    public function renderMeasurePdf(int $measureId, string $paper = 'legal'): string
    {
        $measure = (new MeasureModel())->find($measureId);
        if ($measure === null) {
            throw new \RuntimeException('Measure not found.');
        }

        $version = (new MeasureVersionModel())->getLatestForMeasure($measureId, 'Final')
            ?? (new MeasureVersionModel())->getLatestForMeasure($measureId, 'Clean_Copy')
            ?? (new MeasureVersionModel())->getLatestForMeasure($measureId);

        $authors      = (new AuthorModel())->getByMeasure($measureId);
        $transmittals = (new TransmittalModel())->where('measure_id', $measureId)->findAll();

        $mayorTx = null;
        $spTx    = null;
        foreach ($transmittals as $tx) {
            if ($tx['target'] === 'Mayor') {
                $mayorTx = $tx;
            } elseif ($tx['target'] === 'Sangguniang_Panlalawigan') {
                $spTx = $tx;
            }
        }

        $executiveBlock = $this->resolveExecutiveSignatoryBlock($measure, $mayorTx);
        $qrDataUri      = ! empty($measure['short_token'])
            ? $this->generateQrDataUri(site_url('ordinances/verify/' . $measure['short_token']))
            : null;

        $html = view('legislative/pdf/measure', [
            'measure'        => $measure,
            'version'        => $version,
            'authors'        => $authors,
            'mayorTx'        => $mayorTx,
            'spTx'           => $spTx,
            'executiveBlock' => $executiveBlock,
            'qrDataUri'      => $qrDataUri,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Serif');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper($paper === 'a4' ? 'A4' : 'legal', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * @return array{mode:string,heading:string,subtext:string,date_label:?string}
     */
    private function resolveExecutiveSignatoryBlock(array $measure, ?array $mayorTx): array
    {
        $status = (string) $measure['status'];
        $action = (string) ($mayorTx['action_taken'] ?? '');

        if ($status === 'VETO_OVERRIDE_PASSED') {
            return [
                'mode'       => 'VETO_OVERRIDDEN',
                'heading'    => 'ENACTED BY TWO-THIRDS (2/3) VETO OVERRIDE',
                'subtext'    => 'Pursuant to Section 55(c) of Republic Act No. 7160, the Sangguniang Bayan repassed this measure over the Executive Veto by a two-thirds vote of all its members.',
                'date_label' => $mayorTx['date_acted'] ?? date('Y-m-d'),
            ];
        }

        if ($action === 'Lapsed_Into_Law' || $status === 'LAPSED_INTO_LAW') {
            return [
                'mode'       => 'LAPSED_INTO_LAW',
                'heading'    => 'LAPSED INTO LAW WITHOUT EXECUTIVE ACTION',
                'subtext'    => 'Pursuant to Section 54(b) of Republic Act No. 7160, the Municipal Mayor having failed to act within ten (10) days from receipt, this measure is deemed approved as if signed.',
                'date_label' => $mayorTx['date_acted'] ?? ($mayorTx['deadline_date'] ?? null),
            ];
        }

        if ($action === 'Approved' || $status === 'MAYOR_APPROVED' || $status === 'ENACTED_EFFECTIVE') {
            return [
                'mode'       => 'APPROVED',
                'heading'    => 'APPROVED BY THE MUNICIPAL MAYOR',
                'subtext'    => 'HON. MUNICIPAL MAYOR — Municipality of Paete, Laguna',
                'date_label' => $mayorTx['date_acted'] ?? ($measure['effectivity_date'] ?? null),
            ];
        }

        return [
            'mode'       => 'PENDING',
            'heading'    => 'FOR EXECUTIVE ACTION / ATTESTATION',
            'subtext'    => 'HON. MUNICIPAL MAYOR — Municipality of Paete, Laguna',
            'date_label' => null,
        ];
    }

    private function generateQrDataUri(string $url): string
    {
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($url)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->size(140)
            ->margin(4)
            ->build();

        return $result->getDataUri();
    }
}
