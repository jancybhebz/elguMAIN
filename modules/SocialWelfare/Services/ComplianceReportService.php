<?php

namespace Modules\SocialWelfare\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ComplianceReportService
{
    public function renderPdf(string $html, string $filename, string $paper = 'legal', string $orientation = 'portrait'): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return $dompdf->output();
    }

    public function generateVerificationQrDataUri(string $controlNo, string $hash): string
    {
        $url = base_url('social-welfare/verify/' . rawurlencode($controlNo) . '/' . rawurlencode($hash));
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($url)
            ->size(150)
            ->margin(4)
            ->build();

        return $result->getDataUri();
    }

    /**
     * Convert a numeric amount into Philippine Peso words (e.g. "Five Thousand Pesos Only").
     */
    public static function amountToWords(float $amount): string
    {
        $pesos = (int) floor($amount);
        $centavos = (int) round(($amount - $pesos) * 100);

        $words = self::numberToWords($pesos) . ' Peso' . ($pesos === 1 ? '' : 's');
        if ($centavos > 0) {
            $words .= ' and ' . str_pad((string) $centavos, 2, '0', STR_PAD_LEFT) . '/100';
        }
        return $words . ' Only';
    }

    private static function numberToWords(int $num): string
    {
        if ($num === 0) {
            return 'Zero';
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $scales = ['', 'Thousand', 'Million', 'Billion'];

        $parts = [];
        $scaleIdx = 0;

        while ($num > 0) {
            $chunk = $num % 1000;
            if ($chunk > 0) {
                $chunkWords = [];
                $hundreds = intdiv($chunk, 100);
                $rem = $chunk % 100;
                if ($hundreds > 0) {
                    $chunkWords[] = $ones[$hundreds] . ' Hundred';
                }
                if ($rem > 0) {
                    if ($rem < 20) {
                        $chunkWords[] = $ones[$rem];
                    } else {
                        $t = intdiv($rem, 10);
                        $o = $rem % 10;
                        $chunkWords[] = $tens[$t] . ($o > 0 ? '-' . $ones[$o] : '');
                    }
                }
                if ($scales[$scaleIdx] !== '') {
                    $chunkWords[] = $scales[$scaleIdx];
                }
                array_unshift($parts, implode(' ', $chunkWords));
            }
            $num = intdiv($num, 1000);
            $scaleIdx++;
        }

        return implode(' ', $parts);
    }

    /**
     * Build an XLSX binary string for COA Cash Assistance Payroll (Annex 14).
     *
     * @param list<array<string, mixed>> $rows
     */
    public function buildPayrollXlsx(array $rows, string $title = 'Cash Assistance Payroll (COA Annex 14)'): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Payroll');

        $sheet->setCellValue('A1', $title);
        $sheet->setCellValue('A2', 'Generated: ' . date('Y-m-d H:i'));

        $headers = ['No.', 'Control No.', 'Beneficiary Name', 'Barangay', 'Assistance Type', 'Approved Amount (PHP)', 'DV / Voucher No.', 'Signature / Thumbmark'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '4', $h);
            $col++;
        }

        $rowNum = 5;
        $total = 0.0;
        foreach ($rows as $idx => $r) {
            $amt = (float) ($r['amount_approved'] ?? 0);
            $total += $amt;
            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $r['control_no'] ?? '');
            $sheet->setCellValue('C' . $rowNum, trim(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? '')));
            $sheet->setCellValue('D' . $rowNum, $r['barangay_name'] ?? '');
            $sheet->setCellValue('E' . $rowNum, $r['assistance_type'] ?? '');
            $sheet->setCellValue('F' . $rowNum, $amt);
            $sheet->setCellValue('G' . $rowNum, $r['cash_advance_dv_no'] ?: ($r['voucher_no'] ?? ''));
            $sheet->setCellValue('H' . $rowNum, '');
            $rowNum++;
        }

        $sheet->setCellValue('E' . $rowNum, 'TOTAL');
        $sheet->setCellValue('F' . $rowNum, $total);

        return $this->writeSpreadsheetToString($spreadsheet);
    }

    /**
     * Build an XLSX binary string for COA Appendix 44 Liquidation Report.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function buildLiquidationXlsx(array $rows, string $dvNo, float $cashAdvanceAmount): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Liquidation Report');

        $sheet->setCellValue('A1', 'LIQUIDATION REPORT (COA Appendix 44)');
        $sheet->setCellValue('A2', 'Cash Advance DV No.: ' . ($dvNo !== '' ? $dvNo : 'All'));
        $sheet->setCellValue('A3', 'Cash Advance Amount: ' . number_format($cashAdvanceAmount, 2));

        $headers = ['Date Disbursed', 'Control No.', 'Payee / Beneficiary', 'Barangay', 'Particulars', 'Voucher / OR', 'Amount (PHP)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '5', $h);
            $col++;
        }

        $rowNum = 6;
        $disbursedTotal = 0.0;
        foreach ($rows as $r) {
            $amt = (float) ($r['amount_approved'] ?? 0);
            $disbursedTotal += $amt;
            $sheet->setCellValue('A' . $rowNum, substr((string) ($r['disbursed_at'] ?? ''), 0, 10));
            $sheet->setCellValue('B' . $rowNum, $r['control_no'] ?? '');
            $sheet->setCellValue('C' . $rowNum, trim(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? '')));
            $sheet->setCellValue('D' . $rowNum, $r['barangay_name'] ?? '');
            $sheet->setCellValue('E' . $rowNum, ($r['assistance_type'] ?? '') . ' Assistance');
            $sheet->setCellValue('F' . $rowNum, $r['voucher_no'] ?? '');
            $sheet->setCellValue('G' . $rowNum, $amt);
            $rowNum++;
        }

        $sheet->setCellValue('F' . $rowNum, 'TOTAL DISBURSED');
        $sheet->setCellValue('G' . $rowNum, $disbursedTotal);
        $rowNum++;
        $sheet->setCellValue('F' . $rowNum, 'UNSPENT BALANCE / REFUND');
        $sheet->setCellValue('G' . $rowNum, max(0.0, $cashAdvanceAmount - $disbursedTotal));

        return $this->writeSpreadsheetToString($spreadsheet);
    }

    /**
     * @param list<array<string, mixed>> $byBarangay
     * @param list<array<string, mixed>> $bySector
     */
    public function buildDemographicsXlsx(array $byBarangay, array $bySector): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('By Barangay');
        $sheet->setCellValue('A1', 'Barangay');
        $sheet->setCellValue('B1', 'Disbursed Count');
        $sheet->setCellValue('C1', 'Total Disbursed (PHP)');

        $r = 2;
        foreach ($byBarangay as $row) {
            $sheet->setCellValue('A' . $r, $row['barangay_name'] ?? 'Unassigned');
            $sheet->setCellValue('B' . $r, (int) ($row['request_count'] ?? 0));
            $sheet->setCellValue('C' . $r, (float) ($row['total_amount'] ?? 0));
            $r++;
        }

        $sectorSheet = $spreadsheet->createSheet();
        $sectorSheet->setTitle('By Vulnerability Sector');
        $sectorSheet->setCellValue('A1', 'Sector');
        $sectorSheet->setCellValue('B1', 'Beneficiaries');
        $sectorSheet->setCellValue('C1', 'Total Disbursed (PHP)');

        $sr = 2;
        foreach ($bySector as $row) {
            $sectorSheet->setCellValue('A' . $sr, $row['sector']);
            $sectorSheet->setCellValue('B' . $sr, (int) $row['count']);
            $sectorSheet->setCellValue('C' . $sr, (float) $row['total_amount']);
            $sr++;
        }

        return $this->writeSpreadsheetToString($spreadsheet);
    }

    private function writeSpreadsheetToString(Spreadsheet $spreadsheet): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'sw_xlsx_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmp);
        $content = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $content;
    }
}
