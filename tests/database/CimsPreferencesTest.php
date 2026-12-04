<?php

use App\Database\Migrations\AddCimsPreferences;
use App\Database\Migrations\CreateCimsCitizenServices;
use App\Database\Migrations\CreateCimsRegistry;
use App\Database\Migrations\UserManagement;
use App\Database\Seeds\CimsReferenceSeeder;
use App\Models\CimsRegistryModel;
use App\Models\CimsSettingsModel;
use App\Services\Cims\CimsCitizenServicesService;
use App\Services\Cims\CimsRegistryService;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class CimsPreferencesTest extends CIUnitTestCase
{
    private $testDb;

    protected function setUp(): void
    {
        parent::setUp();
        require_once APPPATH . 'Database/Migrations/2025-06-15-114014_UserManagement.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000004_CreateCimsRegistry.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000006_CreateCimsCitizenServices.php';
        require_once APPPATH . 'Database/Migrations/2026-12-04-000105_AddCimsPreferences.php';

        $this->testDb = db_connect('tests');
        $this->dropTables();

        (new UserManagement(\Config\Database::forge('tests')))->up();
        $this->testDb->table('user_role')->insert(['id' => 1, 'role_name' => 'Administrator']);
        $this->testDb->table('users')->insert([
            'fullname'   => 'CIMS Preferences Admin',
            'username'   => 'cims-pref-test@example.invalid',
            'password'   => password_hash('test-only-password', PASSWORD_DEFAULT),
            'role'       => 1,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        (new CreateCimsRegistry(\Config\Database::forge('tests')))->up();
        (new CreateCimsCitizenServices(\Config\Database::forge('tests')))->up();
        (new CimsReferenceSeeder(new \Config\Database(), $this->testDb))->run();
        (new AddCimsPreferences(\Config\Database::forge('tests')))->up();
    }

    protected function tearDown(): void
    {
        $this->dropTables();
        parent::tearDown();
    }

    public function testMigrationSeedsSettingsAndUpdatesSidebarMenu(): void
    {
        $settings = (new CimsSettingsModel($this->testDb))->getAll();
        $this->assertSame('Municipal Government of Paete', $settings['id_card_authority']);
        $this->assertSame('365', $settings['qr_default_valid_days']);

        $menu = $this->testDb->table('user_menu')->where('url', 'cims')->get()->getRowArray();
        $this->assertNotNull($menu);
        $menuId = (int) $menu['id'];

        $this->assertSame(1, $this->testDb->table('user_submenu')->where(['menu' => $menuId, 'url' => 'cims-preferences'])->countAllResults());
        $this->assertSame(0, $this->testDb->table('user_submenu')->where(['menu' => $menuId])->whereIn('url', ['classifications', 'permissions', 'audit'])->countAllResults());
    }

    public function testSaveSettingsPersistsAndAudits(): void
    {
        $model = new CimsSettingsModel($this->testDb);
        $model->saveSettings([
            'id_card_authority'           => 'Municipality of Paete',
            'id_card_notice'              => 'Updated municipal notice.',
            'qr_default_valid_days'       => '730',
            'max_document_upload_mb'      => '15',
            'audit_log_limit'             => '500',
            'portal_self_service_enabled' => '0',
        ], 1);

        $saved = $model->getAll();
        $this->assertSame('Municipality of Paete', $saved['id_card_authority']);
        $this->assertSame('730', $saved['qr_default_valid_days']);
        $this->assertSame('0', $saved['portal_self_service_enabled']);

        $audit = $this->testDb->table('cims_audit_logs')->where('action', 'cims.preferences_updated')->get()->getRowArray();
        $this->assertNotNull($audit);
    }

    public function testClassificationGroupAndClassificationCrud(): void
    {
        $service = new CimsRegistryService($this->testDb);
        $model   = new CimsRegistryModel($this->testDb);

        $groupId = $service->createClassificationGroup('housing_type', 'Housing Type', false, 1);
        $this->assertGreaterThan(0, $groupId);

        $service->updateClassificationGroup($groupId, 'housing_type', 'Housing Category', true, 1);
        $service->createClassification($groupId, 'owned_house', 'Owned House', 1);

        $all = $model->allClassifications();
        $found = array_values(array_filter($all, static fn (array $r): bool => $r['code'] === 'owned_house'));
        $this->assertCount(1, $found);
        $clsId = (int) $found[0]['id'];

        $service->updateClassification($clsId, $groupId, 'owned_home', 'Owned Home', 1);
        $service->toggleClassification($clsId, 1);

        $updated = $this->testDb->table('cims_classifications')->where('id', $clsId)->get()->getRowArray();
        $this->assertSame('owned_home', $updated['code']);
        $this->assertSame(0, (int) $updated['active']);
    }

    public function testAppointmentServiceAndCertificateTypeCrud(): void
    {
        $services = new CimsCitizenServicesService($this->testDb);

        $svcId = $services->createAppointmentService([
            'service_code'     => 'id_renewal',
            'name'             => 'Citizen ID Renewal',
            'office_name'      => 'CIMS Desk',
            'duration_minutes' => 20,
            'default_capacity' => 5,
            'active'           => 1,
        ], 1);

        $services->updateAppointmentService($svcId, [
            'service_code'     => 'id_renewal',
            'name'             => 'Citizen ID Issuance & Renewal',
            'office_name'      => 'CIMS Main Desk',
            'duration_minutes' => 25,
            'default_capacity' => 8,
            'active'           => 1,
        ], 1);
        $services->toggleAppointmentService($svcId, 1);

        $row = $this->testDb->table('cims_appointment_services')->where('id', $svcId)->get()->getRowArray();
        $this->assertSame('Citizen ID Issuance & Renewal', $row['name']);
        $this->assertSame(0, (int) $row['active']);

        $certId = $services->saveCertificateType([
            'code'           => 'residency_cert',
            'title'          => 'Certificate of Residency',
            'issuing_office' => 'Office of the Municipal Mayor',
            'template_html'  => '<p>{{citizen_name}}</p>',
            'activate'       => 1,
        ], 1);

        $services->toggleCertificateType($certId, 1);
        $cert = $this->testDb->table('cims_certificate_types')->where('id', $certId)->get()->getRowArray();
        $this->assertSame(0, (int) $cert['active']);
    }

    private function dropTables(): void
    {
        $tables = [
            'cims_settings',
            'cims_appointments',
            'cims_appointment_slots',
            'cims_appointment_services',
            'cims_certificate_verifications',
            'cims_issued_certificates',
            'cims_certificate_requests',
            'cims_certificate_types',
            'cims_notification_attempts',
            'cims_notification_preferences',
            'cims_qr_credentials',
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
        foreach ($tables as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }
    }
}
