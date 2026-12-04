<?php

use App\Database\Migrations\AddDepartmentHeadToOffices;
use App\Database\Migrations\AddOfficesAndUserOffice;
use App\Database\Migrations\CreateProcurementPpmpModule;
use App\Database\Migrations\UserManagement;
use App\Models\Procurement\PpmpModel;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class ProcurementPpmpTest extends CIUnitTestCase
{
    private $testDb;

    protected function setUp(): void
    {
        parent::setUp();
        require_once APPPATH . 'Database/Migrations/2025-06-15-114014_UserManagement.php';
        require_once APPPATH . 'Database/Migrations/2026-11-22-000003_AddOfficesAndUserOffice.php';
        require_once APPPATH . 'Database/Migrations/2026-12-04-000038_AddDepartmentHeadToOffices.php';
        require_once APPPATH . 'Database/Migrations/2026-12-04-000039_CreateProcurementPpmpModule.php';

        $this->testDb = db_connect('tests');
        foreach (['ppmp_items', 'ppmps', 'user_access', 'user_submenu', 'user_menu', 'user_menu_category', 'users', 'user_role', 'offices'] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }

        (new UserManagement(\Config\Database::forge('tests')))->up();
        (new AddOfficesAndUserOffice(\Config\Database::forge('tests')))->up();
        (new AddDepartmentHeadToOffices(\Config\Database::forge('tests')))->up();
        (new CreateProcurementPpmpModule(\Config\Database::forge('tests')))->up();
    }

    protected function tearDown(): void
    {
        foreach (['ppmp_items', 'ppmps', 'user_access', 'user_submenu', 'user_menu', 'user_menu_category', 'users', 'user_role', 'offices'] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable($table)));
        }
        parent::tearDown();
    }

    public function testSaveWithItemsCloneRevisionAndAppConsolidation(): void
    {
        $this->testDb->table('offices')->insert([
            'office_code'          => 'MTO',
            'office_name'          => 'Municipal Treasurer Office',
            'department_head_name' => 'Juan Dela Cruz',
            'status'               => 'active',
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);
        $officeId = (int) $this->testDb->insertID();

        $model = new PpmpModel();
        $this->setPrivateProperty($model, 'db', $this->testDb);

        $ppmpId = $model->saveWithItems([
            'fiscal_year'        => 2026,
            'plan_type'          => 'final',
            'office_id'          => $officeId,
            'market_scoping_ref' => 'MS-2026-MTO-001',
            'prepared_by_name'   => 'Maria Santos',
            'prepared_date'      => '2026-01-15',
        ], [
            [
                'project_description' => 'Official Receipts Printing',
                'project_type'        => 'Goods',
                'quantity_size'       => '500 booklets',
                'procurement_mode'    => 'Competitive Bidding',
                'pre_proc_conference' => 1,
                'start_procurement'   => '01/2026',
                'end_procurement'     => '02/2026',
                'delivery_period'     => '03/2026',
                'source_of_funds'     => 'General Fund',
                'estimated_budget'    => 250000.00,
                'supporting_docs'     => 'Market Scoping Checklist, Technical Specs',
                'remarks'             => 'Q1 requirement',
            ],
        ]);

        $loaded = $model->findWithOffice($ppmpId);
        $this->assertNotNull($loaded);
        $this->assertSame('PPMP-2026-MTO-001', $loaded['ppmp_no']);
        $this->assertSame(250000.00, $loaded['total_budget']);
        $this->assertCount(1, $loaded['items']);

        // Mark approved and test APP consolidation + cloneRevision
        $model->update($ppmpId, ['status' => 'approved', 'approved_by_name' => 'Mayor']);

        $app = $model->getAppConsolidationData(2026);
        $this->assertSame(250000.00, $app['grand_total']);
        $this->assertCount(1, $app['grouped']);
        $this->assertCount(1, $app['plans']);

        $revId = $model->cloneRevision($ppmpId, 'Maria Santos', 0, 'Supplemental Budget No. 1');
        $rev   = $model->findWithOffice($revId);
        $this->assertNotNull($rev);
        $this->assertSame('PPMP-2026-MTO-001-v2', $rev['ppmp_no']);
        $this->assertSame('draft', $rev['status']);
        $this->assertSame(2, (int) $rev['version']);
        $this->assertCount(1, $rev['items']);
    }
}
