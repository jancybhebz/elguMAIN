<?php

use App\Database\Migrations\AddCbmsImportSupport;
use App\Database\Migrations\AddCitizenPhotoId;
use App\Database\Migrations\CreateCimsModuleSync;
use App\Database\Migrations\CreateCimsPhasesFourToSeven;
use App\Database\Migrations\CreateCimsRegistry;
use App\Database\Migrations\CreateCimsRegistryTools;
use App\Database\Migrations\UserManagement;
use App\Database\Seeds\CimsReferenceSeeder;
use App\Models\CimsRegistryModel;
use App\Services\Cims\CimsCbmsImportService;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class CimsCbmsImportTest extends CIUnitTestCase
{
    private $testDb;

    private array $tables = [
        'cims_cbms_household_links',
        'cims_cbms_observations',
        'cims_cbms_rounds',
        'cims_import_rows',
        'cims_import_batches',
        'cims_module_sync_links',
        'cims_household_locations',
        'cims_external_links',
        'cims_integration_events',
        'cims_api_clients',
        'cims_survey_reviews',
        'cims_survey_answers',
        'cims_survey_responses',
        'cims_survey_assignments',
        'cims_survey_versions',
        'cims_surveys',
        'cims_assistance_releases',
        'cims_assistance_approvals',
        'cims_assistance_reviews',
        'cims_assistance_applications',
        'cims_programs',
        'cims_role_permissions',
        'cims_permissions',
        'cims_audit_logs',
        'cims_number_sequences',
        'cims_citizen_classifications',
        'cims_household_history',
        'cims_household_profiles',
        'cims_household_members',
        'cims_households',
        'cims_citizen_addresses',
        'cims_citizen_contacts',
        'cims_citizens',
        'cims_addresses',
        'cims_classifications',
        'cims_classification_groups',
        'cims_barangays',
        'user_access',
        'user_submenu',
        'user_menu',
        'user_menu_category',
        'users',
        'user_role',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->testDb = db_connect('tests');
        foreach ($this->tables as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }

        require_once APPPATH . 'Database/Migrations/2025-06-15-114014_UserManagement.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000004_CreateCimsRegistry.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000007_CreateCimsPhasesFourToSeven.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000008_CreateCimsRegistryTools.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000014_AddCitizenPhotoId.php';
        require_once APPPATH . 'Database/Migrations/2026-11-28-000018_CreateCimsModuleSync.php';
        require_once APPPATH . 'Database/Migrations/2026-12-06-000010_AddCbmsImportSupport.php';

        $forge = \Config\Database::forge('tests');
        (new UserManagement($forge))->up();
        $this->testDb->table('user_role')->insert(['id' => 1, 'role_name' => 'Administrator']);
        $this->testDb->table('users')->insert([
            'fullname' => 'CIMS CBMS Test Admin',
            'username' => 'cims-cbms-test@example.invalid',
            'password' => password_hash('test-only-password', PASSWORD_DEFAULT),
            'role' => 1,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        (new CreateCimsRegistry($forge))->up();
        (new CreateCimsPhasesFourToSeven($forge))->up();
        (new CreateCimsRegistryTools($forge))->up();
        (new AddCitizenPhotoId($forge))->up();
        (new CreateCimsModuleSync($forge))->up();
        (new AddCbmsImportSupport($forge))->up();
        (new CimsReferenceSeeder(new \Config\Database(), $this->testDb))->run();

        if ($this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->countAllResults() > 0) {
            $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->update(['official_code' => '043419001']);
        } else {
            $this->testDb->table('cims_barangays')->insert([
                'official_code' => '043419001',
                'name' => 'Bagumbayan',
                'active' => 1,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->tables as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }
        parent::tearDown();
    }

    public function testImportsCbmsHouseholdsAndResidentsPreservingRelationshipsAndTags(): void
    {
        $householdsCsv = tempnam(sys_get_temp_dir(), 'cbms_hh_');
        $residentsCsv = tempnam(sys_get_temp_dir(), 'cbms_res_');
        $this->assertNotFalse($householdsCsv);
        $this->assertNotFalse($residentsCsv);

        try {
            file_put_contents($householdsCsv, implode("\n", [
                'municipality_code,barangay_code,husn,hsn,uuid,head_first_name,head_last_name,address_sitio_purok,address_street_name,o11_electricity,k01_internet_access,latitude,longitude',
                '043419,043419001,0001,0001,hh-uuid-001,Juan,Dela Cruz,Purok 1,Rizal St,1,2,14.3651,121.4822',
            ]));

            file_put_contents($residentsCsv, implode("\n", [
                'municipality_code,household_uuid,barangay_code,husn,hsn,line_no,uuid,a01_first_name,a01_middle_name,a01_last_name,a02_relation_to_hh_head,a03_sex,a04_birthday_month,a04_birthday_day,a04_birthday_year,a07_marital_status,c01_citizenship,a11_hgc',
                '043419,hh-uuid-001,043419001,0001,0001,01,res-uuid-001,Juan,Santos,Dela Cruz,1,1,5,14,1980,2,1,College graduate',
                '043419,hh-uuid-001,043419001,0001,0001,02,res-uuid-002,Maria,Reyes,Dela Cruz,2,2,8,22,1983,2,1,College graduate',
                '043419,hh-uuid-001,043419001,0001,0001,03,res-uuid-003,Pedro,Reyes,Dela Cruz,3,1,3,10,2010,1,1,Elementary graduate',
                '043419,hh-uuid-001,043419001,0001,0001,04,res-uuid-004,Elena,,Santos,12,2,1,2,1955,4,1,High school',
                '043419,hh-uuid-001,043419001,0001,0001,05,res-uuid-005,Carlo,,Bautista,24,1,11,9,1995,1,1,College level',
            ]));

            $service = new CimsCbmsImportService($this->testDb);
            $result = $service->importFromCsvFiles($householdsCsv, $residentsCsv, 1);

            $this->assertSame(1, $result['households_created']);
            $this->assertSame(0, $result['households_updated']);
            $this->assertSame(5, $result['citizens_created']);
            $this->assertSame(0, $result['citizens_updated']);
            $this->assertSame(5, $result['memberships_linked']);
            $this->assertSame(0, $result['failed']);

            $household = $this->testDb->table('cims_households')->get()->getRowArray();
            $this->assertNotNull($household);
            $this->assertSame('Juan Dela Cruz', $household['reference_label']);
            $this->assertSame('yes', $household['electricity_access']);
            $this->assertSame('no', $household['internet_access']);

            $headCitizen = $this->testDb->table('cims_citizens')->where('first_name', 'Juan')->get()->getRowArray();
            $this->assertNotNull($headCitizen);
            $this->assertSame('cbms', $headCitizen['record_source']);
            $this->assertSame('1980-05-14', $headCitizen['birth_date']);
            $this->assertSame((int) $headCitizen['id'], (int) $household['head_citizen_id']);

            $members = $this->testDb->table('cims_household_members hm')
                ->select('c.first_name, hm.relationship_type, hm.is_primary, hm.left_at')
                ->join('cims_citizens c', 'c.id = hm.citizen_id')
                ->where('hm.household_id', $household['id'])
                ->get()->getResultArray();
            $relByName = [];
            foreach ($members as $m) {
                $this->assertNull($m['left_at']);
                $this->assertSame(1, (int) $m['is_primary']);
                $relByName[$m['first_name']] = $m['relationship_type'];
            }
            $this->assertSame([
                'Juan' => 'head',
                'Maria' => 'spouse',
                'Pedro' => 'child',
                'Elena' => 'parent',
                'Carlo' => 'non_relative',
            ], $relByName);

            $cbmsTaggedCount = $this->testDb->table('cims_citizen_classifications cc')
                ->join('cims_classifications x', 'x.id = cc.classification_id')
                ->where('x.code', 'cbms_resident')
                ->countAllResults();
            $this->assertSame(5, $cbmsTaggedCount);

            $model = new CimsRegistryModel($this->testDb);
            $filtered = $model->citizensData(['record_source' => 'cbms', 'start' => 0, 'length' => 25]);
            $this->assertSame(5, $filtered['recordsFiltered']);
            $this->assertSame('cbms', $filtered['data'][0]['record_source']);

            $householdsList = $model->householdsData(['start' => 0, 'length' => 25]);
            $this->assertSame(1, (int) $householdsList['data'][0]['is_cbms_imported']);

            // Re-import should be idempotent (updates rather than duplicates)
            $reimport = $service->importFromCsvFiles($householdsCsv, $residentsCsv, 1);
            $this->assertSame(0, $reimport['households_created']);
            $this->assertSame(1, $reimport['households_updated']);
            $this->assertSame(0, $reimport['citizens_created']);
            $this->assertSame(5, $reimport['citizens_updated']);
            $this->assertSame(5, $this->testDb->table('cims_citizens')->countAllResults());
            $this->assertSame(1, $this->testDb->table('cims_households')->countAllResults());
        } finally {
            @unlink($householdsCsv);
            @unlink($residentsCsv);
        }
    }
}
