<?php

use App\Database\Migrations\AddEmpNumberToUsers;
use App\Database\Migrations\AddUserRoleAssignments;
use App\Models\ApplicationModel;
use CodeIgniter\Database\SQLite3\Connection;
use CodeIgniter\Test\CIUnitTestCase;

require_once APPPATH . 'Database/Migrations/2026-12-04-000041_AddUserRoleAssignments.php';
require_once APPPATH . 'Database/Migrations/2026-12-04-000042_AddEmpNumberToUsers.php';

/**
 * @internal
 */
final class UserMultiRoleTest extends CIUnitTestCase
{
    private Connection $memoryDb;
    private ApplicationModel $model;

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
        $this->memoryDb->query('CREATE TABLE offices (id INTEGER PRIMARY KEY AUTOINCREMENT, office_name TEXT NOT NULL, status TEXT NOT NULL)');
        $this->memoryDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, fullname TEXT NOT NULL, username TEXT NOT NULL, password TEXT NOT NULL, role INTEGER NOT NULL, office_id INTEGER NULL, profile_photo_path TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE user_menu_category (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_category TEXT NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_menu (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_category INTEGER NOT NULL, title TEXT NOT NULL, url TEXT NOT NULL, icon TEXT NOT NULL, parent INTEGER NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_submenu (id INTEGER PRIMARY KEY AUTOINCREMENT, menu INTEGER NOT NULL, title TEXT NOT NULL, url TEXT NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_access (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, menu_category_id INTEGER NULL, menu_id INTEGER NULL, submenu_id INTEGER NULL)');

        $this->memoryDb->table('user_role')->insertBatch([
            ['id' => 1, 'role_name' => 'Administrator'],
            ['id' => 2, 'role_name' => 'Staff'],
            ['id' => 3, 'role_name' => 'Budget Officer'],
        ]);
        $this->memoryDb->table('offices')->insert(['id' => 1, 'office_name' => 'Mayor Office', 'status' => 'active']);
        $this->memoryDb->table('users')->insert([
            'id'         => 1,
            'fullname'   => 'Existing User',
            'username'   => 'existing@paete.gov.ph',
            'password'   => password_hash('SecretPassword123!', PASSWORD_DEFAULT),
            'role'       => 2,
            'office_id'  => 1,
            'created_at' => '2026-12-04 00:00:00',
            'updated_at' => '2026-12-04 00:00:00',
        ]);

        $migration = new AddUserRoleAssignments(new \CodeIgniter\Database\SQLite3\Forge($this->memoryDb));
        $migration->up();

        $empMigration = new AddEmpNumberToUsers(new \CodeIgniter\Database\SQLite3\Forge($this->memoryDb));
        $empMigration->up();
        $this->memoryDb->resetDataCache();

        $this->model = new ApplicationModel($this->memoryDb);
    }

    protected function tearDown(): void
    {
        session()->remove(['userID', 'username', 'role', 'roles', 'isLoggedIn']);
        $this->memoryDb->close();
        parent::tearDown();
    }

    public function testMigrationBackfillsExistingUsersAndIsIdempotent(): void
    {
        $rows = $this->memoryDb->table('user_roles')->where('user_id', 1)->get()->getResultArray();
        $this->assertCount(1, $rows);
        $this->assertSame(2, (int) $rows[0]['role_id']);

        $migration = new AddUserRoleAssignments(new \CodeIgniter\Database\SQLite3\Forge($this->memoryDb));
        $migration->up();

        $rowsAfter = $this->memoryDb->table('user_roles')->where('user_id', 1)->get()->getResultArray();
        $this->assertCount(1, $rowsAfter);
    }

    public function testNormalizeRoleIdsHandlesScalarsArraysAndDuplicates(): void
    {
        $this->assertSame([2], $this->model->normalizeRoleIds('2'));
        $this->assertSame([2, 3], $this->model->normalizeRoleIds(['2', 3, '2', 0, -1, 'abc']));
        $this->assertSame([], $this->model->normalizeRoleIds(null));
    }

    public function testCreateAndUpdateUserPersistsMultipleRoles(): void
    {
        $created = $this->model->createUser([
            'inputFullname' => 'Multi Role User',
            'inputUsername' => 'multi@paete.gov.ph',
            'inputPassword' => 'StrongPassword123!',
            'inputRoles'    => [2, 3],
            'inputOffice'   => 1,
        ]);
        $this->assertTrue($created);

        $user = $this->model->getUser(username: 'multi@paete.gov.ph');
        $this->assertNotNull($user);
        $this->assertSame(2, (int) $user['role']);
        $this->assertSame([2, 3], $user['role_ids']);
        $this->assertSame('Staff, Budget Officer', $user['role_names']);
        $this->assertSame('Staff, Budget Officer', $user['role_name']);

        // Role 3 cannot be deleted while assigned only in user_roles
        $this->assertFalse($this->model->deleteRole(3));

        $updated = $this->model->updateUser([
            'userID'        => $user['userID'],
            'inputFullname' => 'Multi Role User Updated',
            'inputUsername' => 'multi@paete.gov.ph',
            'inputPassword' => '',
            'inputRoles'    => [3, 1],
            'inputOffice'   => 1,
        ]);
        $this->assertTrue($updated);

        $reloaded = $this->model->getUser(userID: (int) $user['userID']);
        $this->assertNotNull($reloaded);
        $this->assertSame(3, (int) $reloaded['role']);
        $this->assertSame([3, 1], $reloaded['role_ids']);
        $this->assertSame('Budget Officer, Administrator', $reloaded['role_names']);

        $this->assertTrue($this->model->deleteUser((int) $user['userID']));
        $this->assertSame([], $this->memoryDb->table('user_roles')->where('user_id', (int) $user['userID'])->get()->getResultArray());
    }

    public function testAccessChecksEvaluateAcrossMultipleRoles(): void
    {
        $this->memoryDb->table('user_menu_category')->insertBatch([
            ['id' => 10, 'menu_category' => 'General'],
            ['id' => 11, 'menu_category' => 'Finance'],
        ]);
        $this->memoryDb->table('user_access')->insertBatch([
            ['role_id' => 2, 'menu_category_id' => 10, 'menu_id' => 100, 'submenu_id' => null],
            ['role_id' => 3, 'menu_category_id' => 11, 'menu_id' => 101, 'submenu_id' => 201],
        ]);

        $categories = $this->model->getAccessMenuCategory([2, 3]);
        $this->assertCount(2, $categories);
        $this->assertGreaterThan(0, $this->model->checkUserAccess(['roleID' => [2, 3], 'menuID' => 101]));
        $this->assertGreaterThan(0, $this->model->checkUserSubmenuAccess(['roleID' => [2, 3], 'submenuID' => 201]));
        $this->assertSame(0, $this->model->checkUserAccess(['roleID' => [2], 'menuID' => 101]));
    }

    public function testResolveSessionRoleIdsUsesSessionRolesAndPrimaryRoleFallback(): void
    {
        session()->set([
            'userID' => 0,
            'role'   => 2,
            'roles'  => [2, 3],
        ]);
        $this->assertSame([2, 3], ApplicationModel::resolveSessionRoleIds());

        session()->remove('roles');
        $this->assertSame([2], ApplicationModel::resolveSessionRoleIds());
    }

    public function testCreateAndUpdateUserPersistsAndClearsEmpNumber(): void
    {
        $created = $this->model->createUser([
            'inputFullname'  => 'Dela Cruz, Juan M.',
            'inputEmpNumber' => 'EMP-00123',
            'inputUsername'  => 'juan@paete.gov.ph',
            'inputPassword'  => 'StrongPassword123!',
            'inputRoles'     => [2],
            'inputOffice'    => 1,
        ]);
        $this->assertTrue($created);

        $user = $this->model->getUser(username: 'juan@paete.gov.ph');
        $this->assertNotNull($user);
        $this->assertSame('EMP-00123', $user['emp_number']);

        // Updating without inputEmpNumber preserves existing emp_number
        $this->assertTrue($this->model->updateUser([
            'userID'        => $user['userID'],
            'inputFullname' => 'Dela Cruz, Juan M.',
            'inputUsername' => 'juan@paete.gov.ph',
            'inputPassword' => '',
            'inputRoles'    => [2, 3],
            'inputOffice'   => 1,
        ]));
        $preserved = $this->model->getUser(userID: (int) $user['userID']);
        $this->assertSame('EMP-00123', $preserved['emp_number']);

        // Passing empty inputEmpNumber clears emp_number
        $this->assertTrue($this->model->updateUser([
            'userID'         => $user['userID'],
            'inputFullname'  => 'Dela Cruz, Juan M.',
            'inputEmpNumber' => '',
            'inputUsername'  => 'juan@paete.gov.ph',
            'inputPassword'  => '',
            'inputRoles'     => [2],
            'inputOffice'    => 1,
        ]));
        $cleared = $this->model->getUser(userID: (int) $user['userID']);
        $this->assertNull($cleared['emp_number']);
    }
}
