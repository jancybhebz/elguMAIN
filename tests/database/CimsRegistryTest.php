<?php

use App\Database\Migrations\CreateCimsRegistry;
use App\Database\Migrations\CreateCimsRegistryTools;
use App\Database\Migrations\UserManagement;
use App\Database\Seeds\CimsReferenceSeeder;
use App\Services\Cims\CitizenNumberService;
use App\Services\Cims\CimsRegistryService;
use App\Models\CimsRegistryModel;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class CimsRegistryTest extends CIUnitTestCase
{
    private $testDb;

    protected function setUp(): void
    {
        parent::setUp();
        require_once APPPATH . 'Database/Migrations/2025-06-15-114014_UserManagement.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000004_CreateCimsRegistry.php';
        $this->testDb = db_connect('tests');
        foreach (['cims_cbms_observations','cims_cbms_rounds','cims_import_rows','cims_import_batches','cims_role_permissions','cims_permissions','cims_audit_logs','cims_number_sequences','cims_citizen_classifications','cims_household_history','cims_household_profiles','cims_household_members','cims_households','cims_citizen_addresses','cims_citizen_contacts','cims_citizens','cims_addresses','cims_classifications','cims_classification_groups','cims_barangays','user_access','user_submenu','user_menu','user_menu_category','users','user_role'] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }
        (new UserManagement(\Config\Database::forge('tests')))->up();
        $this->testDb->table('user_role')->insert(['id' => 1, 'role_name' => 'Administrator']);
        $this->testDb->table('users')->insert([
            'fullname' => 'CIMS Test Administrator', 'username' => 'cims-test@example.invalid',
            'password' => password_hash('test-only-password', PASSWORD_DEFAULT), 'role' => 1,
            'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        (new CreateCimsRegistry(\Config\Database::forge('tests')))->up();
        require_once APPPATH . 'Database/Migrations/2026-11-22-000008_CreateCimsRegistryTools.php';
        (new CreateCimsRegistryTools(\Config\Database::forge('tests')))->up();
        (new CimsReferenceSeeder(new \Config\Database(), $this->testDb))->run();
    }

    protected function tearDown(): void
    {
        foreach (['cims_cbms_observations','cims_cbms_rounds','cims_import_rows','cims_import_batches','cims_role_permissions','cims_permissions','cims_audit_logs','cims_number_sequences','cims_citizen_classifications','cims_household_history','cims_household_profiles','cims_household_members','cims_households','cims_citizen_addresses','cims_citizen_contacts','cims_citizens','cims_addresses','cims_classifications','cims_classification_groups','cims_barangays','user_access','user_submenu','user_menu','user_menu_category','users','user_role'] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }
        parent::tearDown();
    }

    public function testReferenceSeederIsIdempotentAndGrantsOnlyExistingAdministrator(): void
    {
        $before = [
            $this->testDb->table('cims_permissions')->countAllResults(),
            $this->testDb->table('cims_classifications')->countAllResults(),
            $this->testDb->table('user_submenu')->countAllResults(),
        ];
        (new CimsReferenceSeeder(new \Config\Database(), $this->testDb))->run();
        $after = [
            $this->testDb->table('cims_permissions')->countAllResults(),
            $this->testDb->table('cims_classifications')->countAllResults(),
            $this->testDb->table('user_submenu')->countAllResults(),
        ];
        $this->assertSame($before, $after);
        $this->assertSame($before[0], $this->testDb->table('cims_role_permissions')->where('role_id', 1)->countAllResults());
        $this->assertSame(9, $this->testDb->table('cims_barangays')->countAllResults());
        $this->assertSame(9, $this->testDb->table('cims_barangays')->where('active', 1)->countAllResults());
        $this->assertSame('0403418001', $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['official_code']);
    }

    public function testSeederRemovesRetiredBuiltInNavigationAndPermissionsOnly(): void
    {
        $this->testDb->table('cims_permissions')->insert(['permission_code' => 'cims.appointments.view', 'description' => 'Old appointment access']);
        $permissionId = (int) $this->testDb->insertID();
        $this->testDb->table('cims_role_permissions')->insert(['role_id' => 1, 'permission_id' => $permissionId, 'created_at' => gmdate('Y-m-d H:i:s')]);
        $menuId = (int) $this->testDb->table('user_menu')->where('url', 'cims')->get()->getRowArray()['id'];
        $this->testDb->table('user_submenu')->insert(['menu' => $menuId, 'title' => 'Appointments', 'url' => 'appointments']);
        $retiredSubmenuId = (int) $this->testDb->insertID();
        $this->testDb->table('user_access')->insert(['role_id' => 1, 'submenu_id' => $retiredSubmenuId]);
        $this->testDb->table('user_submenu')->insert(['menu' => $menuId, 'title' => 'Custom reports', 'url' => 'local-reports']);
        $customSubmenuId = (int) $this->testDb->insertID();

        (new CimsReferenceSeeder(new \Config\Database(), $this->testDb))->run();

        $this->assertSame(0, $this->testDb->table('cims_permissions')->where('permission_code', 'cims.appointments.view')->countAllResults());
        $this->assertSame(0, $this->testDb->table('cims_role_permissions')->where('permission_id', $permissionId)->countAllResults());
        $this->assertSame(0, $this->testDb->table('user_submenu')->where('id', $retiredSubmenuId)->countAllResults());
        $this->assertSame(0, $this->testDb->table('user_access')->where('submenu_id', $retiredSubmenuId)->countAllResults());
        $this->assertSame(1, $this->testDb->table('user_submenu')->where('id', $customSubmenuId)->countAllResults());
    }

    public function testCitizenRegistrationAndHouseholdTransferKeepStableIdsAndHistory(): void
    {
        $service = new CimsRegistryService($this->testDb);
        $barangayId = (int) $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['id'];
        $firstCitizen = $service->registerCitizen(['first_name' => 'Mina', 'last_name' => 'Santos', 'barangay_id' => $barangayId], 1);
        $secondCitizen = $service->registerCitizen(['first_name' => 'Rico', 'last_name' => 'Santos', 'barangay_id' => $barangayId], 1);
        $firstCid = $this->testDb->table('cims_citizens')->where('id', $firstCitizen)->get()->getRowArray()['cid'];
        $service->updateCitizen($firstCitizen, ['first_name' => 'Mina', 'last_name' => 'Santos', 'residency_status' => 'temporary', 'version' => 1], 1);
        $this->assertSame($firstCid, $this->testDb->table('cims_citizens')->where('id', $firstCitizen)->get()->getRowArray()['cid']);

        $barangayId = (int) $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['id'];
        $firstHousehold = $service->createHousehold(['reference_label' => 'Household A', 'head_citizen_id' => $firstCitizen, 'barangay_id' => $barangayId], 1);
        $secondHousehold = $service->createHousehold(['reference_label' => 'Household B', 'barangay_id' => $barangayId], 1);
        $householdVersion = (int) $this->testDb->table('cims_households')->where('id', $secondHousehold)->get()->getRowArray()['version'];
        $service->updateHousehold($secondHousehold, ['reference_label' => 'Household B Updated', 'version' => $householdVersion], 1);
        try {
            $service->updateHousehold($secondHousehold, ['reference_label' => 'Stale Update', 'version' => $householdVersion], 1);
            $this->fail('A stale household update should be rejected.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('changed while', $exception->getMessage());
        }
        $service->addHouseholdMember($firstHousehold, $secondCitizen, 'member', 1);
        try {
            $service->addHouseholdMember($secondHousehold, $secondCitizen, 'member', 1);
            $this->fail('A citizen cannot have overlapping active primary household memberships.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('already has an active primary household', $exception->getMessage());
        }
        $service->transferMember($secondCitizen, $secondHousehold, 'member', 1);

        $activeMemberships = $this->testDb->table('cims_household_members')->where('citizen_id', $secondCitizen)->where('is_primary', 1)->where('left_at', null)->countAllResults();
        $this->assertSame(1, $activeMemberships);
        $this->assertGreaterThanOrEqual(2, $this->testDb->table('cims_household_history')->whereIn('household_id', [$firstHousehold, $secondHousehold])->countAllResults());
        $this->assertGreaterThanOrEqual(3, $this->testDb->table('cims_audit_logs')->where('subject_type', 'citizen')->countAllResults());
        $service->archiveCitizen($firstCitizen, 1);
        $this->assertSame(0, $this->testDb->table('cims_household_members')->where('citizen_id', $firstCitizen)->where('left_at', null)->countAllResults());
        $this->assertNull($this->testDb->table('cims_households')->where('id', $firstHousehold)->get()->getRowArray()['head_citizen_id']);
    }

    public function testAnnualSequencesAreUniqueAndIndependentByType(): void
    {
        $numbers = new CitizenNumberService($this->testDb);
        $year = \CodeIgniter\I18n\Time::now('Asia/Manila')->format('Y');
        $this->assertSame('CIMS-' . $year . '-000001', $numbers->next('citizen', 'CIMS'));
        $this->assertSame('CIMS-' . $year . '-000002', $numbers->next('citizen', 'CIMS'));
        $this->assertSame('HH-' . $year . '-000001', $numbers->next('household', 'HH'));
    }

    public function testNewAddressRequiresActiveBarangayAndUsedBarangayDeletionDeactivates(): void
    {
        $service = new CimsRegistryService($this->testDb);
        try {
            $service->registerCitizen(['first_name' => 'Missing', 'last_name' => 'Barangay'], 1);
            $this->fail('A citizen address must have an active barangay.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame('Select an active barangay.', $exception->getMessage());
        }
        try {
            $service->createHousehold(['reference_label' => 'Missing barangay'], 1);
            $this->fail('A household address must have an active barangay.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame('Select an active barangay.', $exception->getMessage());
        }

        $barangay = $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray();
        $service->createHousehold(['reference_label' => 'Assigned address', 'barangay_id' => $barangay['id']], 1);
        $model = new \App\Models\ApplicationModel($this->testDb);
        $this->assertTrue($model->deleteBarangay((int) $barangay['id']));
        $this->assertSame(0, (int) $this->testDb->table('cims_barangays')->where('id', $barangay['id'])->get()->getRowArray()['active']);
        $this->assertSame((int) $barangay['id'], (int) $this->testDb->table('cims_addresses')->get()->getRowArray()['barangay_id']);
    }

    public function testDashboardAndDataTablesReadPersistedRegistryRecords(): void
    {
        $service = new CimsRegistryService($this->testDb);
        $barangayId = (int) $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['id'];
        $citizenId = $service->registerCitizen([
            'first_name' => 'Ari', 'last_name' => 'Rivera', 'sex' => 'female', 'residency_status' => 'permanent', 'barangay_id' => $barangayId,
        ], 1);
        $householdId = $service->createHousehold(['reference_label' => 'Rivera household', 'head_citizen_id' => $citizenId, 'barangay_id' => $barangayId], 1);
        $model = new CimsRegistryModel($this->testDb);

        $citizens = $model->citizensData(['draw' => 3, 'start' => 0, 'length' => 10, 'search' => ['value' => 'Rivera']]);
        $households = $model->householdsData(['draw' => 4, 'start' => 0, 'length' => 10, 'search' => ['value' => 'Rivera']]);
        $dashboard = $model->dashboardStats();

        $this->assertSame(1, $citizens['recordsFiltered']);
        $this->assertSame($citizenId, (int) $citizens['data'][0]['id']);
        $this->assertSame(1, $households['recordsFiltered']);
        $this->assertSame($householdId, (int) $households['data'][0]['id']);
        $this->assertSame(1, (int) $dashboard['citizens']['total']);
        $this->assertSame(1, (int) $dashboard['households']);
    }

    public function testMigrationRollbackRefusesToDropSeededOrRegisteredData(): void
    {
        $service = new CimsRegistryService($this->testDb);
        $barangayId = (int) $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['id'];
        $service->registerCitizen(['first_name' => 'Tala', 'last_name' => 'Dela Cruz', 'barangay_id' => $barangayId], 1);

        try {
            (new CreateCimsRegistry(\Config\Database::forge('tests')))->down();
            $this->fail('Rollback should refuse to drop populated CIMS tables.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('rollback refused', $exception->getMessage());
        }
        $this->assertSame(1, $this->testDb->table('cims_citizens')->countAllResults());
        $this->assertTrue($this->testDb->tableExists('cims_citizens'));
    }

    public function testCsvImportStagesRowsAndPostsOnlyValidCitizenRecords(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'cims-import-');
        $stream = fopen($file, 'wb');
        fputcsv($stream, ['first_name', 'middle_name', 'last_name', 'birth_date', 'residency_status', 'barangay']);
        fputcsv($stream, ['Lea', '', 'Cruz', '1990-04-12', 'permanent', 'Bagumbayan']);
        fputcsv($stream, ['', '', 'NoName', '', 'permanent', 'Bagumbayan']);
        fputcsv($stream, ['Lea', '', 'Cruz', '1990-04-12', 'permanent', 'Bagumbayan']);
        fclose($stream);

        try {
            $service = new \App\Services\Cims\CimsCitizenImportService($this->testDb, new CimsRegistryService($this->testDb));
            $batchId = $service->stage($file, 'citizens.csv', 1);
            $batch = $service->batch($batchId);
            $this->assertSame(3, (int) $batch['row_count']);
            $this->assertSame(1, (int) $batch['valid_count']);
            $this->assertSame(2, (int) $batch['invalid_count']);
            $this->assertSame(1, $service->post($batchId, 1));
            $this->assertSame('posted', $this->testDb->table('cims_import_batches')->where('id', $batchId)->get()->getRowArray()['status']);
            $citizen = $this->testDb->table('cims_citizens')->where('first_name', 'Lea')->where('last_name', 'Cruz')->get()->getRowArray();
            $this->assertNotNull($citizen);
            $this->assertSame('import', $citizen['record_source']);
        } finally {
            @unlink($file);
        }
    }

    public function testCbmsRoundsAndObservationsAreAuditedAndReviewable(): void
    {
        $registry = new CimsRegistryService($this->testDb);
        $barangayId = (int) $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['id'];
        $citizenId = $registry->registerCitizen(['first_name' => 'Nora', 'last_name' => 'Dela Cruz', 'barangay_id' => $barangayId], 1);
        $householdId = $registry->createHousehold(['reference_label' => 'CBMS household', 'head_citizen_id' => $citizenId, 'barangay_id' => $barangayId], 1);
        $service = new \App\Services\Cims\CimsCbmsService($this->testDb);
        $roundId = $service->createRound(['round_code' => 'CBMS-26', 'name' => '2026 Household Survey', 'collection_date' => '2026-11-22', 'barangay_id' => $barangayId], 1);
        $service->saveObservation($roundId, ['household_id' => $householdId, 'indicator_code' => 'WATER_SOURCE', 'value_text' => 'Piped water'], 1);
        $observation = $this->testDb->table('cims_cbms_observations')->where('round_id', $roundId)->get()->getRowArray();
        $this->assertSame('unverified', $observation['verification_status']);
        $service->reviewObservation((int) $observation['id'], 'verified', 1);
        $this->assertSame('verified', $this->testDb->table('cims_cbms_observations')->where('id', $observation['id'])->get()->getRowArray()['verification_status']);
        $this->assertSame(2, $this->testDb->table('cims_audit_logs')->where('subject_type', 'cbms_observation')->countAllResults());
        $service->closeRound($roundId, 1);
        $this->assertSame('closed', $this->testDb->table('cims_cbms_rounds')->where('id', $roundId)->get()->getRowArray()['status']);
        try {
            $service->saveObservation($roundId, ['household_id' => $householdId, 'indicator_code' => 'POWER', 'value_text' => 'Yes'], 1);
            $this->fail('Closed rounds must reject observations.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('closed', $exception->getMessage());
        }
        $this->assertSame(2, $this->testDb->table('cims_audit_logs')->where('subject_type', 'cbms_round')->countAllResults());
    }

    public function testCitizenExportHonorsFiltersAndOmitsContactValues(): void
    {
        $registry = new CimsRegistryService($this->testDb);
        $barangayId = (int) $this->testDb->table('cims_barangays')->where('name', 'Bagumbayan')->get()->getRowArray()['id'];
        $registry->registerCitizen(['first_name' => 'Exported', 'last_name' => 'Citizen', 'residency_status' => 'temporary', 'barangay_id' => $barangayId], 1);
        $registry->registerCitizen(['first_name' => 'Other', 'last_name' => 'Citizen', 'residency_status' => 'permanent', 'barangay_id' => $barangayId], 1);
        $rows = (new CimsRegistryModel($this->testDb))->citizensForExport(['residency_status' => 'temporary']);
        $this->assertCount(1, $rows);
        $this->assertSame('Exported', $rows[0]['first_name']);
        $this->assertArrayNotHasKey('contact_value', $rows[0]);
        $this->assertArrayNotHasKey('value_encrypted', $rows[0]);
    }
}
