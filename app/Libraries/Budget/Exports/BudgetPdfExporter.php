<?php

namespace App\Libraries\Budget\Exports;

use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class BudgetPdfExporter
{
    public function renderHtmlToPdf(
        string $html,
        string $filename,
        string $paper = 'legal',
        string $orientation = 'landscape',
        bool $stream = true
    ): string {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        if ($stream) {
            $dompdf->stream($filename, ['Attachment' => false]);
            return '';
        }

        return $dompdf->output();
    }

    public function generateQrDataUri(string $payload): string
    {
        try {
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($payload)
                ->size(90)
                ->margin(2)
                ->build();

            return $result->getDataUri();
        } catch (\Throwable) {
            return '';
        }
    }

    public function buildLbpFormHtml(string $formCode, array $data, bool $isCertified = false): string
    {
        $fy = $data['fiscal_year'] ?? [];
        $municipality = esc($fy['municipality_name'] ?? 'Municipality of Paete');
        $province = esc($fy['province_name'] ?? 'Province of Laguna');
        $year = (int) ($fy['fiscal_year'] ?? date('Y'));
        $qrUri = $isCertified ? $this->generateQrDataUri("ELGU-PAETE|LBP-{$formCode}|FY-{$year}") : '';
        $watermark = $isCertified ? '' : '<div class="watermark">DRAFT / UNCERTIFIED</div>';

        $titleMap = [
            '1'  => 'LBP Form No. 1 — Budget of Expenditures and Sources of Financing',
            '2'  => 'LBP Form No. 2 — Programmed Appropriation and Obligation by Object of Expenditure',
            '2A' => 'LBP Form No. 2-A — Programmed Appropriation and Obligation for Special Purpose Appropriations',
            '3'  => 'LBP Form No. 3 — Personnel Schedule (Plantilla)',
            '3A' => 'LBP Form No. 3-A — Summary of Personnel Services Costs',
            '4'  => 'LBP Form No. 4 — Mandate, Vision/Mission, Major Final Output, Performance Indicators & Targets',
            '5'  => 'LBP Form No. 5 — Statement of Indebtedness',
            '6'  => 'LBP Form No. 6 — Statement of Statutory and Contractual Obligations',
            '7'  => 'LBP Form No. 7 — Statement of Fund Allocation by Sector',
        ];
        $title = $titleMap[$formCode] ?? "LBP Form {$formCode}";

        $body = $this->renderLbpTableBody($formCode, $data);
        $signatories = $this->renderSignatories($formCode);

        return $this->wrapDocumentHtml($title, $municipality, $province, "FY {$year}", $body, $signatories, $watermark, $qrUri);
    }

    public function buildCafoaHtml(array $obligation, array $items, array $fy): string
    {
        $isCertified = in_array($obligation['status'] ?? 'Draft', ['BoxB_Certified', 'BoxC_Verified', 'Partially_Disbursed', 'Fully_Liquidated'], true);
        $watermark = $isCertified ? '' : '<div class="watermark">DRAFT / UNCERTIFIED</div>';
        $ref = $obligation['cafoa_no'] ?: $obligation['draft_ref_no'];
        $qrUri = $isCertified ? $this->generateQrDataUri("CAFOA|{$ref}|AMT=" . ($obligation['total_obligated_amount'] ?? 0)) : '';

        $rowsHtml = '';
        foreach ($items as $item) {
            $rowsHtml .= sprintf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td class="num">%s</td></tr>',
                esc($item['aip_reference_code'] ?? ''),
                esc($obligation['particulars'] ?? ''),
                esc($item['uacs_object_code'] ?? ''),
                number_format((float) ($item['net_obligated_amount'] ?? 0), 2)
            );
        }

        $body = '
        <table class="meta-table">
            <tr><td><strong>CAFOA No.:</strong> ' . esc($ref) . '</td><td><strong>Fund Cluster:</strong> ' . esc($obligation['fund_cluster'] ?? '100') . '</td></tr>
            <tr><td><strong>Payee:</strong> ' . esc($obligation['payee_name'] ?? '') . '</td><td><strong>TIN:</strong> ' . esc($obligation['payee_tin'] ?? 'N/A') . '</td></tr>
            <tr><td colspan="2"><strong>Address:</strong> ' . esc($obligation['payee_address'] ?? '') . '</td></tr>
        </table>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Responsibility Center (Office / AIP)</th>
                    <th>Particulars</th>
                    <th>UACS Code</th>
                    <th class="num">Amount (PHP)</th>
                </tr>
            </thead>
            <tbody>' . $rowsHtml . '</tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="num">TOTAL OBLIGATED</th>
                    <th class="num">' . number_format((float) ($obligation['total_obligated_amount'] ?? 0), 2) . '</th>
                </tr>
            </tfoot>
        </table>
        <table class="data-table" style="margin-top:10px;">
            <thead>
                <tr><th>Box A — Requesting Office</th><th>Box B — Budget Officer (Allotment)</th><th>Box C — Accountant (Cash/DV)</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Status: ' . (! empty($obligation['box_a_signed_at']) ? 'Signed (' . esc($obligation['box_a_signed_at']) . ')' : 'Pending') . '</td>
                    <td>Status: ' . (! empty($obligation['box_b_certified_at']) ? 'Certified (' . esc($obligation['box_b_certified_at']) . ')' : 'Pending') . '</td>
                    <td>Status: ' . (! empty($obligation['box_c_verified_at']) ? 'Verified (' . esc($obligation['box_c_verified_at']) . ')' : 'Pending') . '</td>
                </tr>
            </tbody>
        </table>
        <table class="meta-table" style="margin-top:8px;">
            <tr>
                <td><strong>Total Obligated:</strong> ₱' . number_format((float) ($obligation['total_obligated_amount'] ?? 0), 2) . '</td>
                <td><strong>Total Disbursed:</strong> ₱' . number_format((float) ($obligation['total_disbursed_amount'] ?? 0), 2) . '</td>
                <td><strong>Unliquidated Balance:</strong> ₱' . number_format((float) ($obligation['unliquidated_balance'] ?? 0), 2) . '</td>
            </tr>
        </table>';

        return $this->wrapDocumentHtml(
            'Certification on Appropriations, Funds and Obligation of Allotment (CAFOA)',
            esc($fy['municipality_name'] ?? 'Municipality of Paete'),
            esc($fy['province_name'] ?? 'Province of Laguna'),
            'FY ' . (int) ($fy['fiscal_year'] ?? date('Y')),
            $body,
            '',
            $watermark,
            $qrUri
        );
    }

    public function buildSaaodbHtml(array $rows, array $fy): string
    {
        $tbody = '';
        foreach ($rows as $r) {
            $tbody .= sprintf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s%%</td></tr>',
                esc($r['aip_reference_code'] ?? ''),
                esc($r['account_title'] ?? ''),
                esc($r['uacs_object_code'] ?? ''),
                number_format((float) $r['original_appropriations'], 2),
                number_format((float) $r['supplemental_realignment'], 2),
                number_format((float) $r['adjusted_appropriations'], 2),
                number_format((float) $r['released_allotments'], 2),
                number_format((float) $r['unreleased_balance'], 2),
                number_format((float) $r['obligations_incurred'], 2),
                number_format((float) $r['unobligated_allotment'], 2),
                number_format((float) $r['disbursements'], 2),
                number_format((float) $r['unpaid_obligations'], 2),
                number_format((float) $r['utilization_pct'], 2)
            );
        }

        $body = '<table class="data-table"><thead><tr>
            <th>AIP Code</th><th>Object of Expenditure</th><th>UACS Code</th>
            <th class="num">Original Appropriations</th><th class="num">Supplemental / Realignment</th>
            <th class="num">Adjusted Appropriations</th><th class="num">Released Allotments</th>
            <th class="num">Unreleased Balance</th><th class="num">Obligations Incurred</th>
            <th class="num">Unobligated Allotment</th><th class="num">Disbursements</th>
            <th class="num">Unpaid Obligations (AP)</th><th class="num">% Util</th>
        </tr></thead><tbody>' . $tbody . '</tbody></table>';

        $signatories = $this->renderSignatories('SAAODB');
        $qrUri = $this->generateQrDataUri('SAAODB|FY-' . (int) ($fy['fiscal_year'] ?? date('Y')));

        return $this->wrapDocumentHtml(
            'Statement of Appropriations, Allotments, Obligations, Disbursements and Balances (SAAODB)',
            esc($fy['municipality_name'] ?? 'Municipality of Paete'),
            esc($fy['province_name'] ?? 'Province of Laguna'),
            'FY ' . (int) ($fy['fiscal_year'] ?? date('Y')),
            $body,
            $signatories,
            '',
            $qrUri
        );
    }

    private function renderLbpTableBody(string $formCode, array $data): string
    {
        $rows = $data['rows'] ?? [];
        switch ($formCode) {
            case '1':
                $receipts = $data['receipts'] ?? [];
                $html = '<table class="data-table"><thead><tr><th>Particulars</th><th>Account Code</th><th class="num">Past Year (Actual)</th><th class="num">Current Year Sem 1 (Actual)</th><th class="num">Current Year Sem 2 (Estimate)</th><th class="num">Current Year Total</th><th class="num">Budget Year (Proposed)</th></tr></thead><tbody>';
                foreach ($receipts as $r) {
                    $curTotal = (float) $r['sem1'] + (float) $r['sem2'];
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['particulars']),
                        esc($r['uacs']),
                        number_format((float) $r['past_year'], 2),
                        number_format((float) $r['sem1'], 2),
                        number_format((float) $r['sem2'], 2),
                        number_format($curTotal, 2),
                        number_format((float) $r['proposed'], 2)
                    );
                }
                return $html . '</tbody></table>';

            case '2':
                $html = '<table class="data-table"><thead><tr><th>Object of Expenditure</th><th>Account Code</th><th class="num">Past Year (Actual)</th><th class="num">Current Year Sem 1 (Actual)</th><th class="num">Current Year Sem 2 (Estimate)</th><th class="num">Current Year Total</th><th class="num">Budget Year (Proposed)</th><th class="num">LFC Recommended</th><th class="num">SB Approved</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $cur = (float) $r['current_year_sem1_actual'] + (float) $r['current_year_sem2_estimate'];
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['account_title']),
                        esc($r['uacs_object_code']),
                        number_format((float) $r['past_year_actual'], 2),
                        number_format((float) $r['current_year_sem1_actual'], 2),
                        number_format((float) $r['current_year_sem2_estimate'], 2),
                        number_format($cur, 2),
                        number_format((float) $r['budget_year_proposed'], 2),
                        number_format((float) $r['lfc_recommended'], 2),
                        number_format((float) $r['sb_approved'], 2)
                    );
                }
                return $html . '</tbody></table>';

            case '2A':
                $html = '<table class="data-table"><thead><tr><th>AIP Reference Code</th><th>PPA Description</th><th>Account Code</th><th class="num">Past Year (Actual)</th><th class="num">Current Year Sem 1 (Actual)</th><th class="num">Current Year Sem 2 (Estimate)</th><th class="num">Current Year Total</th><th class="num">Budget Year (Proposed)</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $cur = (float) $r['current_year_sem1_actual'] + (float) $r['current_year_sem2_estimate'];
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['aip_reference_code'] ?? ''),
                        esc($r['ppa_description'] ?? $r['account_title']),
                        esc($r['uacs_object_code']),
                        number_format((float) $r['past_year_actual'], 2),
                        number_format((float) $r['current_year_sem1_actual'], 2),
                        number_format((float) $r['current_year_sem2_estimate'], 2),
                        number_format($cur, 2),
                        number_format((float) $r['budget_year_proposed'], 2)
                    );
                }
                return $html . '</tbody></table>';

            case '3':
                $html = '<table class="data-table"><thead><tr><th>Item No. (Old/New)</th><th>Position Title</th><th>Name of Incumbent</th><th>Current Grade/Step</th><th class="num">Current Amount</th><th>Proposed Grade/Step</th><th class="num">Proposed Amount</th><th class="num">Increase/(Decrease)</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $diff = (float) $r['proposed_annual_salary'] - (float) $r['current_annual_salary'];
                    $html .= sprintf(
                        '<tr><td>%s / %s</td><td>%s</td><td>%s</td><td>SG %d-%d</td><td class="num">%s</td><td>SG %d-%d</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['item_no_old'] ?? '-'),
                        esc($r['item_no_new'] ?? '-'),
                        esc($r['position_title']),
                        esc($r['incumbent_name'] ?: 'Vacant'),
                        (int) $r['current_sg'],
                        (int) $r['current_step'],
                        number_format((float) $r['current_annual_salary'], 2),
                        (int) $r['proposed_sg'],
                        (int) $r['proposed_step'],
                        number_format((float) $r['proposed_annual_salary'], 2),
                        number_format($diff, 2)
                    );
                }
                return $html . '</tbody></table>';

            case '3A':
                $html = '<table class="data-table"><thead><tr><th>Item No.</th><th>Position Title</th><th>Incumbent</th><th class="num">Annual Salary</th><th class="num">PERA</th><th class="num">RA</th><th class="num">TA</th><th class="num">Clothing</th><th class="num">Mid-Year</th><th class="num">Year-End</th><th class="num">Cash Gift</th><th class="num">PEI</th><th class="num">GSIS</th><th class="num">Pag-IBIG/PHIC/ECC</th><th class="num">Total PS</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $otherShares = (float) $r['pagibig_share'] + (float) $r['philhealth_share'] + (float) $r['ecc_share'];
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['item_no_new'] ?: ($r['item_no_old'] ?? '-')),
                        esc($r['position_title']),
                        esc($r['incumbent_name'] ?: 'Vacant'),
                        number_format((float) $r['proposed_annual_salary'], 2),
                        number_format((float) $r['pera'], 2),
                        number_format((float) $r['ra'], 2),
                        number_format((float) $r['ta'], 2),
                        number_format((float) $r['clothing_allowance'], 2),
                        number_format((float) $r['mid_year_bonus'], 2),
                        number_format((float) $r['year_end_bonus'], 2),
                        number_format((float) $r['cash_gift'], 2),
                        number_format((float) $r['pei'], 2),
                        number_format((float) $r['gsis_share'], 2),
                        number_format($otherShares, 2),
                        number_format((float) $r['total_ps_cost'], 2)
                    );
                }
                return $html . '</tbody></table>';

            case '4':
                $html = '<table class="data-table"><thead><tr><th>AIP Code</th><th>PPA Description</th><th>MFO</th><th>Performance Indicator</th><th>Budget Year Target</th><th class="num">PS</th><th class="num">MOOE</th><th class="num">CO</th><th class="num">FE</th><th class="num">Total</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['aip_reference_code'] ?? ''),
                        esc($r['ppa_description'] ?? ''),
                        esc($r['mfo_description'] ?? ''),
                        esc($r['performance_indicator'] ?? ''),
                        esc($r['budget_year_target'] ?? ''),
                        number_format((float) ($r['ps_amount'] ?? 0), 2),
                        number_format((float) ($r['mooe_amount'] ?? 0), 2),
                        number_format((float) ($r['co_amount'] ?? 0), 2),
                        number_format((float) ($r['fe_amount'] ?? 0), 2),
                        number_format((float) ($r['total_amount'] ?? 0), 2)
                    );
                }
                return $html . '</tbody></table>';

            case '5':
                $html = '<table class="data-table"><thead><tr><th>Creditor</th><th>Date Contracted</th><th>Term</th><th class="num">Principal</th><th>Purpose</th><th class="num">Prev Paid Principal</th><th class="num">Prev Paid Interest</th><th class="num">Prev Paid Total</th><th class="num">Due Principal</th><th class="num">Due Interest</th><th class="num">Due Total</th><th class="num">Principal Balance</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $prevTot = (float) $r['prev_paid_principal'] + (float) $r['prev_paid_interest'];
                    $dueTot = (float) $r['due_principal'] + (float) $r['due_interest'];
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%d yrs</td><td class="num">%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
                        esc($r['creditor']),
                        esc($r['date_contracted']),
                        (int) $r['term_years'],
                        number_format((float) $r['principal_amount'], 2),
                        esc($r['purpose']),
                        number_format((float) $r['prev_paid_principal'], 2),
                        number_format((float) $r['prev_paid_interest'], 2),
                        number_format($prevTot, 2),
                        number_format((float) $r['due_principal'], 2),
                        number_format((float) $r['due_interest'], 2),
                        number_format($dueTot, 2),
                        number_format((float) $r['remaining_principal_balance'], 2)
                    );
                }
                return $html . '</tbody></table>';

            case '6':
                $html = '<table class="data-table"><thead><tr><th>Description</th><th class="num">Amounts</th><th>Remarks / Legal Basis</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $html .= sprintf(
                        '<tr><td>%s</td><td class="num">%s</td><td>%s</td></tr>',
                        esc($r['description']),
                        number_format((float) $r['amount'], 2),
                        esc($r['remarks'])
                    );
                }
                return $html . '</tbody></table>';

            case '7':
                $sectors = $data['sectors'] ?? [];
                $html = '<table class="data-table"><thead><tr><th>Sector / Particulars</th><th class="num">PS</th><th class="num">MOOE</th><th class="num">CO</th><th class="num">FE</th><th class="num">Total</th><th class="num">% Share</th></tr></thead><tbody>';
                foreach ($sectors as $code => $s) {
                    $html .= sprintf(
                        '<tr><td>%s — %s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s%%</td></tr>',
                        esc($code),
                        esc($s['label']),
                        number_format((float) $s['PS'], 2),
                        number_format((float) $s['MOOE'], 2),
                        number_format((float) $s['CO'], 2),
                        number_format((float) $s['FE'], 2),
                        number_format((float) $s['TOTAL'], 2),
                        number_format((float) ($s['pct_share'] ?? 0), 2)
                    );
                }
                return $html . '</tbody></table>';
        }

        return '';
    }

    private function renderSignatories(string $formCode): string
    {
        $map = [
            '1'      => ['Municipal Treasurer', 'Municipal Budget Officer', 'Municipal Accountant', 'MPDC', 'Municipal Mayor'],
            '2'      => ['Department Head', 'Municipal Budget Officer', 'Municipal Mayor'],
            '2A'     => ['Municipal Budget Officer', 'MPDC', 'Municipal Mayor'],
            '3'      => ['HRMO', 'Municipal Budget Officer', 'Municipal Mayor'],
            '3A'     => ['HRMO', 'Municipal Budget Officer', 'Municipal Mayor'],
            '4'      => ['Department Head', 'MPDC', 'Municipal Budget Officer', 'Municipal Mayor'],
            '5'      => ['Municipal Accountant', 'Municipal Treasurer', 'Municipal Budget Officer', 'Municipal Mayor'],
            '6'      => ['Municipal Budget Officer', 'Municipal Mayor'],
            '7'      => ['Municipal Budget Officer', 'Municipal Mayor'],
            'SAAODB' => ['Preparer', 'Municipal Budget Officer', 'Municipal Accountant', 'Municipal Mayor'],
        ];
        $sigs = $map[$formCode] ?? ['Municipal Budget Officer', 'Municipal Mayor'];

        $cells = '';
        foreach ($sigs as $role) {
            $cells .= '<td class="sig-cell"><div class="sig-line"></div><strong>' . esc($role) . '</strong></td>';
        }

        return '<table class="sig-table"><tr>' . $cells . '</tr></table>';
    }

    private function wrapDocumentHtml(
        string $title,
        string $municipality,
        string $province,
        string $period,
        string $body,
        string $signatories,
        string $watermark,
        string $qrUri
    ): string {
        $qrImg = $qrUri !== '' ? '<img src="' . $qrUri . '" alt="QR" style="width:64px;height:64px;">' : '';
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            @page { margin: 18px 22px; }
            body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1f2937; }
            .doc-header { width: 100%; border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 10px; }
            .doc-header td { vertical-align: middle; }
            .doc-title { font-size: 12px; font-weight: bold; color: #1e3a8a; }
            .data-table, .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
            .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 4px 5px; }
            .data-table th { background: #f1f5f9; font-weight: bold; text-align: left; }
            .meta-table td { padding: 3px 5px; border: 1px solid #e2e8f0; }
            .num { text-align: right; white-space: nowrap; }
            .sig-table { width: 100%; margin-top: 22px; page-break-inside: avoid; }
            .sig-cell { text-align: center; padding: 14px 8px 4px; vertical-align: bottom; }
            .sig-line { border-top: 1px solid #334155; width: 85%; margin: 22px auto 4px; }
            .watermark { position: fixed; top: 42%; left: 18%; font-size: 46px; font-weight: bold; color: rgba(220,38,38,0.14); transform: rotate(-28deg); z-index: -1; }
        </style></head><body>' . $watermark . '
        <table class="doc-header"><tr>
            <td>
                <div>Republic of the Philippines &middot; ' . $province . ' &middot; <strong>' . $municipality . '</strong></div>
                <div class="doc-title">' . esc($title) . '</div>
                <div>' . esc($period) . '</div>
            </td>
            <td style="text-align:right;">' . $qrImg . '</td>
        </tr></table>' . $body . $signatories . '</body></html>';
    }
}
