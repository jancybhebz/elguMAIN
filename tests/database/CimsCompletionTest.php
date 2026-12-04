<?php

namespace Tests\Database;

use App\Models\CimsRegistryModel;
use App\Services\Cims\CimsRegistryService;
use App\Services\Cims\CimsReportService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class CimsCompletionTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        putenv('CIMS_CONTACT_LOOKUP_KEY=' . str_repeat('a', 64));
        putenv('encryption.key=' . str_repeat('b', 32));
        $this->seed('App\\Database\\Seeds\\CimsReferenceSeeder');
    }

    public function testDemographicReportAndQrStatusColumn(): void
    {
        $service = new CimsRegistryService($this->db);
        $barangay = $this->db->table('cims_barangays')->get()->getRowArray();
        $barangayId = (int) ($barangay['id'] ?? 1);

        $citizenId = $service->registerCitizen([
            'first_name' => 'Elena',
            'last_name' => 'Santos',
            'birth_date' => '1992-05-10',
            'sex' => 'Female',
            'civil_status' => 'Single',
            'residency_status' => 'permanent',
            'barangay_id' => $barangayId,
        ], 1);

        $service->updateCitizenAddress($citizenId, [
            'barangay_id' => $barangayId,
            'street' => 'Rizal St',
            'municipality' => 'Paete',
            'province' => 'Laguna',
        ], 1);

        $model = new CimsRegistryModel($this->db);
        $tableData = $model->citizensData(['draw' => 1, 'start' => 0, 'length' => 10]);
        $this->assertNotEmpty($tableData['data']);
        $this->assertSame('None', $tableData['data'][0]['qr_status']);

        $reports = new CimsReportService($this->db);
        $summary = $reports->summary($barangayId);
        $this->assertGreaterThanOrEqual(1, $summary['totals']['citizens']);
        $this->assertArrayHasKey('18–35 (Youth)', $summary['age_brackets']);

        $csvRows = $reports->exportCsvRows($barangayId);
        $this->assertSame(['Category', 'Label', 'Count'], $csvRows[0]);
    }
}
