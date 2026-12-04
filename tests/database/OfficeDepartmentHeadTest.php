<?php

use App\Database\Migrations\AddDepartmentHeadToOffices;
use App\Database\Migrations\AddOfficesAndUserOffice;
use App\Database\Migrations\AddResponsibilityCenterCodeToOffices;
use App\Database\Migrations\UserManagement;
use App\Models\ApplicationModel;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class OfficeDepartmentHeadTest extends CIUnitTestCase
{
    private $testDb;

    protected function setUp(): void
    {
        parent::setUp();
        require_once APPPATH . 'Database/Migrations/2025-06-15-114014_UserManagement.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000003_AddOfficesAndUserOffice.php';
        require_once APPPATH . 'Database/Migrations/2026-12-04-000038_AddDepartmentHeadToOffices.php';
        require_once APPPATH . 'Database/Migrations/2026-12-04-000039_AddResponsibilityCenterCodeToOffices.php';

        $this->testDb = db_connect('tests');
        foreach (['user_access', 'user_submenu', 'user_menu', 'user_menu_category', 'users', 'user_role', 'offices'] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }

        (new UserManagement(\Config\Database::forge('tests')))->up();
        (new AddOfficesAndUserOffice(\Config\Database::forge('tests')))->up();
        (new AddDepartmentHeadToOffices(\Config\Database::forge('tests')))->up();
        (new AddResponsibilityCenterCodeToOffices(\Config\Database::forge('tests')))->up();
    }

    protected function tearDown(): void
    {
        foreach (['user_access', 'user_submenu', 'user_menu', 'user_menu_category', 'users', 'user_role', 'offices'] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }
        parent::tearDown();
    }

    public function testCreateAndUpdateOfficeWithDepartmentHead(): void
    {
        $model = new ApplicationModel();
        $this->setPrivateProperty($model, 'db', $this->testDb);

        $created = $model->createOffice([
            'officeName'               => 'Municipal Engineering Office',
            'responsibilityCenterCode' => 'RC-8751',
            'departmentHead'           => 'EMP-001',
            'officeStatus'             => 'active',
        ]);
        $this->assertTrue($created);

        $offices = $model->getOffices();
        $createdOffice = null;
        foreach ($offices as $office) {
            if ($office['office_name'] === 'Municipal Engineering Office') {
                $createdOffice = $office;
                break;
            }
        }

        $this->assertNotNull($createdOffice);
        $this->assertSame('RC-8751', $createdOffice['responsibility_center_code']);
        $this->assertSame('EMP-001', $createdOffice['department_head_emp_number']);

        $updated = $model->updateOffice([
            'officeID'                 => (int) $createdOffice['id'],
            'officeName'               => 'Municipal Engineering Office',
            'responsibilityCenterCode' => '',
            'departmentHead'           => '',
            'officeStatus'             => 'inactive',
        ]);
        $this->assertTrue($updated);

        $reloaded = $model->getOffice((int) $createdOffice['id']);
        $this->assertNotNull($reloaded);
        $this->assertNull($reloaded['responsibility_center_code']);
        $this->assertNull($reloaded['department_head_emp_number']);
        $this->assertSame('inactive', $reloaded['status']);
    }
}
