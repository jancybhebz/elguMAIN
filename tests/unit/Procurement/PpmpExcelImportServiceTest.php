<?php

namespace Tests\Unit\Procurement;

use App\Services\Procurement\PpmpExcelImportService;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PpmpExcelImportServiceTest extends CIUnitTestCase
{
    public function testParsesMultiSheetNgpa12ColumnWorkbookAndNormalizesValues(): void
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 0: Blank template
        $sheet0 = $spreadsheet->getActiveSheet();
        $sheet0->setTitle('Blank NGPA');
        $sheet0->fromArray([
            ['Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5', 'Column 6', 'Column 7', 'Column 8', 'Column 9', 'Column 10', 'Column 11', 'Column 12'],
        ], null, 'A1');

        // Sheet 1: Filled 12-Column NGPA PPMP (matching Paete BPLO-MISO-LEDIPO sample)
        $sheet1 = $spreadsheet->createSheet();
        $sheet1->setTitle('BPLO-MISO-LEDIPO');
        $sheet1->fromArray([
            ['MUNICIPAL GOVERNMENT OF PAETE'],
            ['Fiscal Year : 2027'],
            ['End-User or Implementing Unit: BPLO-MISO-LEDIPO'],
            ['\\', 'Column 2', 'Column 3', 'Column 4', 'Column 5', 'Column 6', 'Column 7', 'Column 8', 'Column 9', 'Column 10', 'Column 11', 'Column 12'],
            ['Refers to the type of procurement...', '', '', '', '', '', '', '', 'The fund source for the payment...', '', '', ''],
            ['Supply and Delivery of Office Supplies (CSE-PS-DBM)', 'Goods', 'Book Paper - A4', '', '', '', '', '', "Appropiration Ordinance\nMOOE - BPLO/LEDIPO/MISO", 50000, '', ''],
            ['Supply and Delivery of Other Supplies', 'Goods', 'Various Supplies', 'Smaill Value', '', '', '', '', 'General Fund', 500000, '', ''],
            ['Cloud/SaaS Subscription Service', 'Services', 'Microsoft365', 'Small Value', 'Yes', '', '', '', 'MOOE Subscription Expenses', 500000, '', ''],
            ['', '', '', '', '', '', '', '', 'TOTAL BUDGET:', 1050000, '', ''],
            ['', 'Prepared by:', '', '', 'Submitted by:'],
            ['', 'FRANK ALBERT N. DELA ROSA', '', '', 'CARLOS MIGUEL B. COSICO'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'ppmp_test_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        try {
            $result = (new PpmpExcelImportService())->parseWorkbook($tmpFile);

            $this->assertSame(1, $result['selected_sheet']);
            $this->assertSame('2027', $result['metadata']['fiscal_year']);
            $this->assertSame('BPLO-MISO-LEDIPO', $result['metadata']['end_user_unit']);
            $this->assertSame('FRANK ALBERT N. DELA ROSA', $result['metadata']['prepared_by_name']);
            $this->assertCount(3, $result['items']);
            $this->assertSame(1050000.0, $result['total_budget']);

            // Verify normalizations
            $this->assertSame('Small Value Procurement', $result['items'][1]['procurement_mode']);
            $this->assertSame('Consulting Services', $result['items'][2]['project_type']);
            $this->assertSame(1, $result['items'][2]['pre_proc_conference']);
            $this->assertSame('01/2027', $result['items'][0]['start_procurement']);
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }
}
