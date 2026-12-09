<?php

namespace Tests\Unit;

use App\Services\Budget\AipExcelImportService;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class AipExcelImportServiceTest extends CIUnitTestCase
{
    private string $tempFile = '';

    protected function tearDown(): void
    {
        if ($this->tempFile !== '' && is_file($this->tempFile)) {
            @unlink($this->tempFile);
        }
        parent::tearDown();
    }

    public function testParsesMultiSheetWorkbookWithMergesAliasesAndSanitization(): void
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: GENERAL PUBLIC
        $gp = $spreadsheet->getActiveSheet();
        $gp->setTitle('GENERAL PUBLIC');
        $gp->setCellValue('B1', 'AIP REFERENCE CODE');
        $gp->setCellValue('C1', 'PROGRAM / PROJECT / ACTIVITY / DESCRIPTION');
        $gp->setCellValue('D1', 'IMPLEMENTING OFFICE / DEPARTMENT');
        $gp->setCellValue('E1', 'STARTING DATE');
        $gp->setCellValue('F1', 'COMPLETION DATE');
        $gp->setCellValue('G1', 'EXPECTED OUTPUT');
        $gp->setCellValue('H1', 'FUNDING SOURCE');
        $gp->setCellValue('I1', 'PS');
        $gp->setCellValue('J1', 'MOOE');
        $gp->setCellValue('K1', 'CO');
        $gp->setCellValue('L1', 'TOTAL');
        $gp->setCellValue('M1', 'CLIMATE CHANGE ADAPTATION');
        $gp->setCellValue('N1', 'CLIMATE CHANGE MITIGATION');
        $gp->setCellValue('O1', 'CC TOPOLOGY CODE');

        // Vertically merged ceiling across rows 6-7 (MMO -> MO, merged GF and PS/MOOE/CO)
        $gp->setCellValue('B6', '1000-1011-001');
        $gp->setCellValue('C6', 'Executive duties');
        $gp->setCellValue('D6', 'MMO');
        $gp->setCellValue('E6', 'January 2027');
        $gp->setCellValue('F6', 'December 2027');
        $gp->setCellValue('G6', 'Duties discharged');
        $gp->setCellValue('H6', 'GF');
        $gp->setCellValue('I6', 100000.00);
        $gp->setCellValue('J6', 50000.00);
        $gp->setCellValue('K6', 25000.00);
        $gp->setCellValue('L6', '=SUM(I6:K7)');

        $gp->setCellValue('B7', '1000-1011-002');
        $gp->setCellValue('C7', 'Solemnize marriages');
        $gp->setCellValue('D7', 'MMO / HRMO');
        $gp->setCellValue('E7', 'January 2027');
        $gp->setCellValue('F7', 'December 2027');
        $gp->setCellValue('G7', 'Marriages solemnized');

        $gp->mergeCells('H6:H7');
        $gp->mergeCells('I6:I7');
        $gp->mergeCells('J6:J7');
        $gp->mergeCells('K6:K7');
        $gp->mergeCells('L6:L7');

        // Sub-total & signatory rows (must be skipped)
        $gp->setCellValue('B8', 'Sub-Total');
        $gp->mergeCells('B8:H8');
        $gp->setCellValue('L8', 175000);
        $gp->setCellValue('B9', 'Prepared by:');
        $gp->setCellValue('B10', 'ENGR. JERIEL L. BALDEMOR');

        // Sheet 2: SOCIAL (includes section header, GAD, duplicate code, and CC)
        $social = $spreadsheet->createSheet();
        $social->setTitle('SOCIAL');
        $social->setCellValue('B6', 'Implementation of Plans for Children');
        $social->mergeCells('B6:O6');

        $social->setCellValue('B7', '3000-500-038');
        $social->setCellValue('C7', 'Youth Monthly Meeting');
        $social->setCellValue('D7', 'MSWDO');
        $social->setCellValue('H7', 'GAD Fund');
        $social->setCellValue('J7', '60,000.00 *');
        $social->setCellValue('M7', 60000);
        $social->setCellValue('O7', 'A414-05');

        // Duplicate code within SOCIAL -> should auto-suffix to 3000-500-038-2
        $social->setCellValue('B8', '3000-500-038');
        $social->setCellValue('C8', 'Women Comprehensive Health');
        $social->setCellValue('D8', 'MSWD');
        $social->setCellValue('H8', 'GAD Fund');
        $social->setCellValue('J8', 500000);

        // Sheet 3: ECONOMIC (missing AIP code + MAO->MAGO + malformed 8,000.000.00)
        $econ = $spreadsheet->createSheet();
        $econ->setTitle('ECONOMIC');
        $econ->setCellValue('B6', '');
        $econ->setCellValue('C6', 'Purchase of seedlings');
        $econ->setCellValue('D6', 'MAO');
        $econ->setCellValue('H6', '20% DF');
        $econ->setCellValue('J6', '50, 000.00');

        $econ->setCellValue('B7', '');
        $econ->setCellValue('C7', 'Construction of Lighthouse');
        $econ->setCellValue('D7', 'DPWH'); // external -> fallback
        $econ->setCellValue('H7', 'NGA');
        $econ->setCellValue('J7', '8,000.000.00');

        // Sheet 4: SUMMARY (must be ignored)
        $summary = $spreadsheet->createSheet();
        $summary->setTitle('SUMMARY');
        $summary->setCellValue('C4', 'GENERAL SERVICES');
        $summary->setCellValue('G4', 198016941);

        $this->tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aip_import_test_' . uniqid('', true) . '.xlsx';
        (new Xlsx($spreadsheet))->save($this->tempFile);

        $offices = [
            ['id' => 1, 'office_name' => 'Office of the Municipal Mayor', 'department_abbreviation' => 'MO'],
            ['id' => 2, 'office_name' => 'Human Resource Management Office', 'department_abbreviation' => 'HRMO'],
            ['id' => 3, 'office_name' => 'Municipal Social Welfare and Development Office', 'department_abbreviation' => 'MSWDO'],
            ['id' => 4, 'office_name' => 'Municipal Agriculture Office', 'department_abbreviation' => 'MAGO'],
        ];

        $service = new AipExcelImportService();
        $parsed = $service->parseWorkbook($this->tempFile, 10, 1, $offices);

        $this->assertSame(6, $parsed['summary']['total_rows']);
        $this->assertSame(2, $parsed['summary']['auto_generated_codes']);
        $this->assertSame(1, $parsed['summary']['duplicate_suffixed']);
        $this->assertSame(1, $parsed['summary']['fallback_office_rows']);
        $this->assertSame(1, $parsed['summary']['merged_ceiling_children']);

        $rows = $parsed['rows'];

        // Row 0: 1000-1011-001 (top row of merge keeps ceiling 175,000)
        $this->assertSame('1000-1011-001', $rows[0]['aip_reference_code']);
        $this->assertSame(1, $rows[0]['department_id']); // MMO -> MO
        $this->assertSame('GF', $rows[0]['funding_source']);
        $this->assertSame(175000.00, $rows[0]['aip_total_amount']);
        $this->assertFalse($rows[0]['is_merged_ceiling_child']);

        // Row 1: 1000-1011-002 (child of merged ceiling gets 0.00, inherits GF)
        $this->assertSame('1000-1011-002', $rows[1]['aip_reference_code']);
        $this->assertSame('GF', $rows[1]['funding_source']);
        $this->assertSame(0.0, $rows[1]['aip_total_amount']);
        $this->assertTrue($rows[1]['is_merged_ceiling_child']);

        // Row 2: SOCIAL GAD + CC
        $this->assertSame('3000', $rows[2]['sector_code']);
        $this->assertSame(1, $rows[2]['is_gad_tagged']);
        $this->assertSame(60000.0, $rows[2]['gad_attributed_amount']);
        $this->assertSame(1, $rows[2]['is_climate_change_tagged']);
        $this->assertSame('A414-05', $rows[2]['cc_typology_code']);

        // Row 3: Duplicate code auto-suffixed
        $this->assertSame('3000-500-038-2', $rows[3]['aip_reference_code']);
        $this->assertTrue($rows[3]['duplicate_auto_suffixed']);
        $this->assertSame(3, $rows[3]['department_id']); // MSWD -> MSWDO

        // Row 4: ECONOMIC missing code + MAO -> MAGO + 20_DF + "50, 000.00"
        $this->assertSame('8000-AUTO-001', $rows[4]['aip_reference_code']);
        $this->assertTrue($rows[4]['auto_generated_code']);
        $this->assertSame(4, $rows[4]['department_id']);
        $this->assertSame('20_DF', $rows[4]['funding_source']);
        $this->assertSame(50000.0, $rows[4]['aip_mooe_ceiling']);

        // Row 5: ECONOMIC DPWH -> fallback MO + NGA -> TF + "8,000.000.00" -> 8,000,000.00
        $this->assertSame('8000-AUTO-002', $rows[5]['aip_reference_code']);
        $this->assertTrue($rows[5]['used_fallback_department']);
        $this->assertSame(1, $rows[5]['department_id']);
        $this->assertSame('TF', $rows[5]['funding_source']);
        $this->assertSame(8000000.0, $rows[5]['aip_total_amount']);
    }

    public function testRejectsWorksheetsWithExcessiveFormattedRows(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setTitle('GENERAL PUBLIC');
        $spreadsheet->getActiveSheet()->setCellValue('B5001', 'unused formatting boundary');

        $this->tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aip_import_oversize_' . uniqid('', true) . '.xlsx';
        (new Xlsx($spreadsheet))->save($this->tempFile);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds the 5,000-row import limit');
        (new AipExcelImportService())->parseWorkbook($this->tempFile, 10, 1, []);
    }
}
