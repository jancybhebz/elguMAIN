<?php

namespace App\Controllers\Legislative;

use App\Controllers\BaseController;
use App\Models\Legislative\MeasureModel;
use App\Services\Legislative\LegislativeWorkflow;
use CodeIgniter\Exceptions\PageNotFoundException;

class VerifyController extends BaseController
{
    public function index(string $qrHash): string
    {
        $model = new MeasureModel();
        $measure = $model->findByQrHash($qrHash);

        $valid = false;
        $detail = null;
        if ($measure !== null && ! empty($measure['measure_no']) && ! empty($measure['qr_hash'])) {
            $expected = LegislativeWorkflow::generateQrHash((int) $measure['id'], (string) $measure['measure_no']);
            $valid = hash_equals($expected, $qrHash);
            if ($valid) {
                $detail = $model->getDetail((int) $measure['id']);
            }
        }

        return view('legislative/verify/show', [
            'title'             => 'Legislative Document Verification',
            'valid'             => $valid,
            'qrHash'            => $qrHash,
            'measure'           => $detail,
            'statusLabels'      => LegislativeWorkflow::STATUS_LABELS,
            'SystemPreferences' => $this->data['SystemPreferences'] ?? [],
        ]);
    }

    public function pdf(string $qrHash)
    {
        $measure = (new MeasureModel())->findByQrHash($qrHash);
        if ($measure === null || empty($measure['measure_no']) || empty($measure['final_pdf_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $expected = LegislativeWorkflow::generateQrHash((int) $measure['id'], (string) $measure['measure_no']);
        if (! hash_equals($expected, $qrHash)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $fullPath = WRITEPATH . $measure['final_pdf_path'];
        if (! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }
}
