<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxBroadcastCampaignModel;
use App\Models\PbxBroadcastRecipientModel;
use App\Models\PbxPermissionModel;
use App\Models\PbxSettingModel;
use App\Models\PbxTtsPromptModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BroadcastReportExporter
{
    private PbxBroadcastCampaignModel $campaigns;
    private PbxBroadcastRecipientModel $recipients;
    private PbxTtsPromptModel $prompts;
    private PbxPermissionModel $perms;
    private PbxSettingModel $settings;

    public function __construct()
    {
        $this->campaigns  = new PbxBroadcastCampaignModel();
        $this->recipients = new PbxBroadcastRecipientModel();
        $this->prompts    = new PbxTtsPromptModel();
        $this->perms      = new PbxPermissionModel();
        $this->settings   = new PbxSettingModel();
    }

    /**
     * Generates an A4 Portrait Executive After-Action PDF report with Paete barangay breakdown
     * and 3-column signatory footer.
     */
    public function renderPdf(int $campaignId, bool $requestUnmasked = false): ?string
    {
        $campaign = $this->campaigns->find($campaignId);
        if ($campaign === null) {
            return null;
        }

        $mask = $this->resolveMasking($campaign['office_code'], $requestUnmasked, $campaignId, 'pdf_export');
        $prompt = $this->prompts->find((int) $campaign['tts_prompt_id']);
        $barangays = $this->recipients->getBarangayBreakdown($campaignId);
        $followUp = $this->recipients
            ->where('campaign_id', $campaignId)
            ->whereIn('queue_status', ['no_answer', 'busy', 'voicemail_or_short', 'failed'])
            ->findAll(150);

        $html = view('admin/pbx/reports/broadcast_pdf', [
            'campaign'  => $campaign,
            'prompt'    => $prompt,
            'barangays' => $barangays,
            'followUp'  => $followUp,
            'mask'      => $mask,
            'generated' => date('Y-m-d H:i:s'),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Generates a 3-sheet PhpSpreadsheet .xlsx workbook:
     * Executive_Summary, Recipient_Delivery_Log, Manual_FollowUp_Queue.
     */
    public function renderExcel(int $campaignId, bool $requestUnmasked = false): ?string
    {
        $campaign = $this->campaigns->find($campaignId);
        if ($campaign === null) {
            return null;
        }

        $mask = $this->resolveMasking($campaign['office_code'], $requestUnmasked, $campaignId, 'xlsx_export');
        $barangays = $this->recipients->getBarangayBreakdown($campaignId);
        $allRecipients = $this->recipients->where('campaign_id', $campaignId)->orderBy('id', 'ASC')->findAll();
        $followUps = array_values(array_filter(
            $allRecipients,
            static fn ($r) => in_array($r['queue_status'], ['no_answer', 'busy', 'voicemail_or_short', 'failed'], true)
        ));

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Executive_Summary
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Executive_Summary');
        $s1->setCellValue('A1', 'Municipal Government of Paete — Broadcast After-Action Report');
        $s1->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        if (! $mask) {
            $s1->setCellValue('A2', 'RA 10173 NOTICE: UNMASKED PERSONAL DATA — AUTHORIZED OFFICIAL USE ONLY');
            $s1->getStyle('A2')->getFont()->setBold(true)->getColor()->setARGB('FFB91C1C');
        } else {
            $s1->setCellValue('A2', 'RA 10173 Masked Export (Personal numbers and names obscured)');
        }

        $meta = [
            ['Campaign Code', $campaign['campaign_code']],
            ['Title', $campaign['title']],
            ['Office', $campaign['office_code']],
            ['Status', strtoupper($campaign['status'])],
            ['Total Recipients', (int) $campaign['total_recipients']],
            ['Completed', (int) $campaign['completed_count']],
            ['Answered', (int) $campaign['answered_count']],
            ['Failed / Unreached', (int) $campaign['failed_count']],
            ['Generated At', date('Y-m-d H:i:s') . ' (Asia/Manila)'],
        ];
        $row = 4;
        foreach ($meta as [$k, $v]) {
            $s1->setCellValue("A{$row}", $k);
            $s1->setCellValue("B{$row}", $v);
            $s1->getStyle("A{$row}")->getFont()->setBold(true);
            $row++;
        }

        $row += 1;
        $s1->fromArray(['Barangay', 'Total', 'Answered', 'Unreached', 'Pending'], null, "A{$row}");
        $s1->getStyle("A{$row}:E{$row}")->getFont()->setBold(true);
        $row++;
        foreach ($barangays as $b) {
            $s1->fromArray([
                $b['barangay'],
                (int) $b['total'],
                (int) $b['answered'],
                (int) $b['unreached'],
                (int) $b['pending'],
            ], null, "A{$row}");
            $row++;
        }
        foreach (range('A', 'E') as $col) {
            $s1->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Recipient_Delivery_Log
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Recipient_Delivery_Log');
        $s2->fromArray(['ID', 'Recipient Name', 'Barangay', 'Phone Number', 'Status', 'Attempts', 'DTMF', 'Last UniqueID', 'Completed At'], null, 'A1');
        $s2->getStyle('A1:I1')->getFont()->setBold(true);
        $s2->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
        $r2 = 2;
        foreach ($allRecipients as $rec) {
            $name = $mask ? PrivacyMaskingHelper::maskName($rec['recipient_name']) : $rec['recipient_name'];
            $phone = $mask ? PrivacyMaskingHelper::maskPhone($rec['phone_number']) : $rec['phone_number'];
            $s2->fromArray([
                (int) $rec['id'],
                $name,
                $rec['barangay_code'],
                $phone,
                $rec['queue_status'],
                (int) $rec['attempt_count'],
                $rec['dtmf_pressed'],
                $rec['last_pbx_uniqueid'],
                $rec['completed_at'],
            ], null, "A{$r2}");
            $r2++;
        }
        foreach (range('A', 'I') as $col) {
            $s2->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 3: Manual_FollowUp_Queue
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('Manual_FollowUp_Queue');
        $s3->fromArray(['ID', 'Recipient Name', 'Barangay', 'Phone Number', 'Disposition', 'Attempts', 'Last Error'], null, 'A1');
        $s3->getStyle('A1:G1')->getFont()->setBold(true);
        $s3->getStyle('A1:G1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $r3 = 2;
        foreach ($followUps as $rec) {
            $name = $mask ? PrivacyMaskingHelper::maskName($rec['recipient_name']) : $rec['recipient_name'];
            $phone = $mask ? PrivacyMaskingHelper::maskPhone($rec['phone_number']) : $rec['phone_number'];
            $s3->fromArray([
                (int) $rec['id'],
                $name,
                $rec['barangay_code'],
                $phone,
                $rec['queue_status'],
                (int) $rec['attempt_count'],
                $rec['last_error'],
            ], null, "A{$r3}");
            $r3++;
        }
        foreach (range('A', 'G') as $col) {
            $s3->getColumnDimension($col)->setAutoSize(true);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'pbx_xlsx_');
        if ($tmpFile === false) {
            return null;
        }

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($tmpFile);
            return file_get_contents($tmpFile) ?: null;
        } finally {
            @unlink($tmpFile);
        }
    }

    private function resolveMasking(string $officeCode, bool $requestUnmasked, int $campaignId, string $exportType): bool
    {
        $canUnmask = $this->perms->userHasAny(['pbx.pii.unmask']);
        if (! $canUnmask) {
            return true;
        }

        if ($requestUnmasked) {
            $this->perms->logAudit(
                'pii_unmasked_export',
                'broadcast_campaign',
                $campaignId,
                $officeCode,
                "Exported {$exportType} with unmasked RA 10173 PII"
            );
            return false;
        }

        return (bool) $this->settings->getValue('privacy_mask_exports_default', true);
    }
}
