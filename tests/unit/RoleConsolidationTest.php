<?php

use App\Database\Migrations\ConsolidateAndMapRolesPermissions;
use App\Filters\LegislativeRoleFilter;
use App\Filters\RoleFilter;
use App\Services\Budget\BudgetPolicyService;
use CodeIgniter\Database\SQLite3\Connection;
use CodeIgniter\Database\SQLite3\Forge;
use CodeIgniter\Test\CIUnitTestCase;

require_once APPPATH . 'Database/Migrations/2026-12-08-110000_ConsolidateAndMapRolesPermissions.php';

/**
 * @internal
 */
final class RoleConsolidationTest extends CIUnitTestCase
{
    private Connection $memoryDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->memoryDb = new Connection([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
        ]);
        $this->memoryDb->initialize();

        $this->memoryDb->query('CREATE TABLE user_role (id INTEGER PRIMARY KEY AUTOINCREMENT, role_name TEXT NOT NULL)');
        $this->memoryDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, fullname TEXT NOT NULL, username TEXT NOT NULL, password TEXT NOT NULL, role INTEGER NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, role_id INTEGER NOT NULL, created_at TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE user_menu_category (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_category TEXT NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_menu (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_category INTEGER NOT NULL, title TEXT NOT NULL, url TEXT NOT NULL, icon TEXT NOT NULL, parent INTEGER NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_access (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, menu_category_id INTEGER NULL, menu_id INTEGER NULL, submenu_id INTEGER NULL)');
        $this->memoryDb->query('CREATE TABLE ops_role_scopes (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, module_key TEXT NOT NULL, scope_type TEXT NOT NULL, selected_department_ids_json TEXT NULL, updated_at TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE tdms_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, description TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE tdms_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE sw_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, permission_label TEXT NULL, description TEXT NULL, created_at TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE sw_role_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE procurement_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, permission_label TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE procurement_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');
    }

    protected function tearDown(): void
    {
        $this->memoryDb->close();
        parent::tearDown();
    }

    public function testConsolidateAndMapRolesPermissionsMergesDuplicatesAndRestrictsReadOnly(): void
    {
        $this->memoryDb->table('user_role')->insertBatch([
            ['id' => 1, 'role_name' => 'Developer'],
            ['id' => 2, 'role_name' => 'Super Administrator'],
            ['id' => 3, 'role_name' => 'Department Head'],
            ['id' => 4, 'role_name' => 'dept_head'],
            ['id' => 5, 'role_name' => 'Department Head / Approver'],
            ['id' => 6, 'role_name' => 'MAYOR'],
            ['id' => 7, 'role_name' => 'hope'],
            ['id' => 8, 'role_name' => 'bac_secretariat'],
            ['id' => 9, 'role_name' => 'end_user'],
            ['id' => 10, 'role_name' => 'Employee'],
        ]);

        $this->memoryDb->table('users')->insert([
            'id'       => 1,
            'fullname' => 'Mayor User',
            'username' => 'mayor@paete.gov.ph',
            'password' => 'hash',
            'role'     => 6,
        ]);
        $this->memoryDb->table('user_roles')->insertBatch([
            ['user_id' => 1, 'role_id' => 6],
            ['user_id' => 1, 'role_id' => 7],
            ['user_id' => 2, 'role_id' => 4],
            ['user_id' => 3, 'role_id' => 2],
        ]);

        $this->memoryDb->table('tdms_permissions')->insertBatch([
            ['id' => 1, 'permission_code' => 'dashboard.view', 'description' => 'Dashboard'],
            ['id' => 2, 'permission_code' => 'transactions.view', 'description' => 'View Txns'],
            ['id' => 3, 'permission_code' => 'transactions.confidential.view', 'description' => 'Confidential'],
            ['id' => 4, 'permission_code' => 'audit.view', 'description' => 'Audit'],
        ]);
        $this->memoryDb->table('sw_permissions')->insertBatch([
            ['id' => 1, 'permission_code' => 'sw.dashboard.view', 'permission_label' => 'Dashboard'],
            ['id' => 2, 'permission_code' => 'sw.documents.view', 'permission_label' => 'Vault'],
            ['id' => 3, 'permission_code' => 'sw.assistance.view', 'permission_label' => 'Assistance'],
        ]);
        $this->memoryDb->table('procurement_permissions')->insertBatch([
            ['id' => 1, 'permission_code' => 'ppmp.view', 'permission_label' => 'View PPMP'],
            ['id' => 2, 'permission_code' => 'ppmp.approve', 'permission_label' => 'Approve PPMP'],
        ]);

        $migration = new ConsolidateAndMapRolesPermissions(new Forge($this->memoryDb));
        $migration->up();

        $roleNames = array_column($this->memoryDb->table('user_role')->select('role_name')->get()->getResultArray(), 'role_name');

        // Duplicates removed
        $this->assertNotContains('Super Administrator', $roleNames);
        $this->assertNotContains('dept_head', $roleNames);
        $this->assertNotContains('Department Head / Approver', $roleNames);
        $this->assertNotContains('MAYOR', $roleNames);
        $this->assertNotContains('hope', $roleNames);
        $this->assertNotContains('bac_secretariat', $roleNames);
        $this->assertNotContains('end_user', $roleNames);

        // Canonical roles present
        $this->assertContains('Developer', $roleNames);
        $this->assertContains('Department Head', $roleNames);
        $this->assertContains('Municipal Mayor', $roleNames);
        $this->assertContains('BAC Secretariat', $roleNames);
        $this->assertContains('Employee', $roleNames);
        $this->assertContains('Read-Only User', $roleNames);

        // User 1's MAYOR + hope assignments merged into single Municipal Mayor role_id
        $mayorRole = $this->memoryDb->table('user_role')->where('role_name', 'Municipal Mayor')->get()->getRowArray();
        $this->assertNotNull($mayorRole);
        $mayorId = (int) $mayorRole['id'];

        $user1Row = $this->memoryDb->table('users')->where('id', 1)->get()->getRowArray();
        $this->assertSame($mayorId, (int) $user1Row['role']);

        $user1Pivot = $this->memoryDb->table('user_roles')->where(['user_id' => 1, 'role_id' => $mayorId])->get()->getResultArray();
        $this->assertCount(1, $user1Pivot);

        // User 3's Super Administrator merged into Developer (id 1)
        $user3Pivot = $this->memoryDb->table('user_roles')->where(['user_id' => 3, 'role_id' => 1])->get()->getResultArray();
        $this->assertCount(1, $user3Pivot);

        // Read-Only User is restricted: gets non-confidential views, NOT confidential.view or sw.documents.view
        $readOnlyRole = $this->memoryDb->table('user_role')->where('role_name', 'Read-Only User')->get()->getRowArray();
        $this->assertNotNull($readOnlyRole);
        $roId = (int) $readOnlyRole['id'];

        $roTdmsCodes = array_column(
            $this->memoryDb->table('tdms_role_permissions rp')
                ->select('p.permission_code')
                ->join('tdms_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $roId)
                ->get()
                ->getResultArray(),
            'permission_code'
        );
        $this->assertContains('transactions.view', $roTdmsCodes);
        $this->assertNotContains('transactions.confidential.view', $roTdmsCodes);
        $this->assertNotContains('audit.view', $roTdmsCodes);

        $roSwCodes = array_column(
            $this->memoryDb->table('sw_role_permissions rp')
                ->select('p.permission_code')
                ->join('sw_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $roId)
                ->get()
                ->getResultArray(),
            'permission_code'
        );
        $this->assertContains('sw.assistance.view', $roSwCodes);
        $this->assertNotContains('sw.documents.view', $roSwCodes);
    }

    public function testCanonicalRoleAliasesResolveAcrossFiltersAndServices(): void
    {
        $this->assertSame('administrator', RoleFilter::normalizeRole('Developer'));
        $this->assertSame('hope', RoleFilter::normalizeRole('Municipal Mayor'));
        $this->assertSame('end_user', RoleFilter::normalizeRole('Employee'));
        $this->assertSame('bac_secretariat', RoleFilter::normalizeRole('BAC Secretariat'));
        $this->assertSame('gso', RoleFilter::normalizeRole('GSO'));

        $this->assertSame(BudgetPolicyService::ROLE_SB_USER, BudgetPolicyService::normalizeRole('Municipal Vice Mayor'));
        $this->assertSame(BudgetPolicyService::ROLE_SB_USER, BudgetPolicyService::normalizeRole('SB Member'));
        $this->assertSame(BudgetPolicyService::ROLE_MAYOR, BudgetPolicyService::normalizeRole('Municipal Mayor'));

        $this->assertContains('SB_SECRETARY', LegislativeRoleFilter::ROLES);
        $this->assertContains('VICE_MAYOR', LegislativeRoleFilter::ROLES);
    }
}
