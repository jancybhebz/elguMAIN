<?php

use App\Database\Migrations\CreateCimsRegistry;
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
        foreach (['cims_role_permissions','cims_permissions','cims_audit_logs','cims_number_sequences','cims_citizen_classifications','cims_household_history','cims_household_profiles','cims_household_members','cims_households','cims_citizen_addresses','cims_citizen_contacts','cims_citizens','cims_addresses','cims_classifications','cims_classification_groups','cims_barangays','user_access','user_submenu','user_menu','user_menu_category','users','user_role'] as $table) {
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
        (new CimsReferenceSeeder(new \Config\Database(), $this->testDb))->run();
    }

    protected function tearDown(): void
    {
        foreach (['cims_role_permissions','cims_permissions','cims_audit_logs','cims_number_sequences','cims_citizen_classifications','cims_household_history','cims_household_profiles','cims_household_members','cims_households','cims_citizen_addresses','cims_citizen_contacts','cims_citizens','cims_addresses','cims_classifications','cims_classification_groups','cims_barangays','user_access','user_submenu','user_menu','user_menu_category','users','user_role'] as $table) {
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
        $this->assertSame(0, $this->testDb->table('cims_barangays')->countAllResults());
    }

    public function testCitizenRegistrationAndHouseholdTransferKeepStableIdsAndHistory(): void
    {
        $service = new CimsRegistryService($this->testDb);
        $firstCitizen = $service->registerCitizen(['first_name' => 'Mina', 'last_name' => 'Santos'], 1);
        $secondCitizen = $service->registerCitizen(['first_name' => 'Rico', 'last_name' => 'Santos'], 1);
        $firstCid = $this->testDb->table('cims_citizens')->where('id', $firstCitizen)->get()->getRowArray()['cid'];
        $service->updateCitizen($firstCitizen, ['first_name' => 'Mina', 'last_name' => 'Santos', 'residency_status' => 'temporary', 'version' => 1], 1);
        $this->assertSame($firstCid, $this->testDb->table('cims_citizens')->where('id', $firstCitizen)->get()->getRowArray()['cid']);

        $firstHousehold = $service->createHousehold(['reference_label' => 'Household A', 'head_citizen_id' => $firstCitizen], 1);
        $secondHousehold = $service->createHousehold(['reference_label' => 'Household B'], 1);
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

    public function testDashboardAndDataTablesReadPersistedRegistryRecords(): void
    {
        $service = new CimsRegistryService($this->testDb);
        $citizenId = $service->registerCitizen([
            'first_name' => 'Ari', 'last_name' => 'Rivera', 'sex' => 'female', 'residency_status' => 'permanent',
        ], 1);
        $householdId = $service->createHousehold(['reference_label' => 'Rivera household', 'head_citizen_id' => $citizenId], 1);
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
        $service->registerCitizen(['first_name' => 'Tala', 'last_name' => 'Dela Cruz'], 1);

        try {
            (new CreateCimsRegistry(\Config\Database::forge('tests')))->down();
            $this->fail('Rollback should refuse to drop populated CIMS tables.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('rollback refused', $exception->getMessage());
        }
        $this->assertSame(1, $this->testDb->table('cims_citizens')->countAllResults());
        $this->assertTrue($this->testDb->tableExists('cims_citizens'));
    }
}
