<?php

namespace App\Services\Legislative;

use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\SessionAgendaModel;
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\SettingsModel;
use App\Models\Legislative\VoteModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class LegislativePdfService
{
    public function generateEnactedMeasurePdf(array $measure): ?string
    {
        $measureId = (int) ($measure['id'] ?? 0);
        if ($measureId <= 0) {
            return null;
        }

        $detail = (new MeasureModel())->getDetail($measureId) ?? $measure;
        $settings = (new SettingsModel())->getAllMap();
        $qrHash = (string) ($detail['qr_hash'] ?? '');
        $verifyUrl = base_url('legislative/verify/' . $qrHash);

        $qrDataUri = '';
        if ($qrHash !== '') {
            $qr = Builder::create()
                ->writer(new PngWriter())
                ->data($verifyUrl)
                ->size(180)
                ->margin(6)
                ->build();
            $qrDataUri = $qr->getDataUri();
        }

        $html = view('legislative/pdf/enacted_measure', [
            'measure'   => $detail,
            'settings'  => $settings,
            'qrDataUri' => $qrDataUri,
            'verifyUrl' => $verifyUrl,
        ]);

        $dir = WRITEPATH . 'uploads/legislative/enacted/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = 'measure_' . $measureId . '_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($detail['measure_no'] ?? $detail['tracking_no'])) . '.pdf';
        $fullPath = $dir . $filename;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        file_put_contents($fullPath, $dompdf->output());

        return 'uploads/legislative/enacted/' . $filename;
    }

    public function generateSessionMinutesPdf(int $sessionId): ?string
    {
        $sessionModel = new SessionModel();
        $session = $sessionModel->find($sessionId);
        if ($session === null) {
            return null;
        }

        $settings = (new SettingsModel())->getAllMap();
        $agenda = (new SessionAgendaModel())->getBySession($sessionId);
        $attendance = json_decode((string) ($session['attendance'] ?? '[]'), true);
        if (! is_array($attendance)) {
            $attendance = [];
        }

        $voteModel = new VoteModel();
        $totalMembers = (int) ($settings['total_regular_members'] ?? 10);
        $votesByMeasure = [];
        foreach ($agenda as $item) {
            $mid = (int) $item['measure_id'];
            foreach (['SECOND_READING', 'THIRD_READING', 'VETO_OVERRIDE'] as $ctx) {
                $votes = $voteModel->getVotesForMeasure($sessionId, $mid, $ctx);
                if ($votes !== []) {
                    $votesByMeasure[$mid][$ctx] = [
                        'rows'    => $votes,
                        'summary' => VotingCalculator::evaluate($votes, $totalMembers, $ctx),
                    ];
                }
            }
        }

        $html = view('legislative/pdf/session_minutes', [
            'session'        => $session,
            'settings'       => $settings,
            'agenda'         => $agenda,
            'attendance'     => $attendance,
            'votesByMeasure' => $votesByMeasure,
        ]);

        $dir = WRITEPATH . 'uploads/legislative/minutes/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = 'minutes_session_' . $sessionId . '.pdf';
        $fullPath = $dir . $filename;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        file_put_contents($fullPath, $dompdf->output());

        $relativePath = 'uploads/legislative/minutes/' . $filename;
        $sessionModel->update($sessionId, ['minutes_pdf_path' => $relativePath]);

        return $relativePath;
    }
}
