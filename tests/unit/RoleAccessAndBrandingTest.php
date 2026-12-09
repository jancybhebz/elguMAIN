<?php

use App\Controllers\Settings;
use App\Database\Migrations\UnifyRoleModuleAndMenuAccess;
use App\Models\ApplicationModel;
use App\Services\RoleAccessService;
use CodeIgniter\Database\SQLite3\Connection;
use CodeIgniter\Database\SQLite3\Forge;
use CodeIgniter\Test\CIUnitTestCase;

require_once APPPATH . 'Database/Migrations/2026-12-09-160000_UnifyRoleModuleAndMenuAccess.php';

/**
 * @internal
 */
final class RoleAccessAndBrandingTest extends CIUnitTestCase
{
    private Connection $memoryDb;
    private string $tempDir;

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
        $this->memoryDb->query('CREATE TABLE user_menu_category (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_category TEXT NOT NULL, sort_order INTEGER DEFAULT 0)');
        $this->memoryDb->query('CREATE TABLE user_menu (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_category INTEGER NOT NULL, title TEXT NOT NULL, url TEXT NOT NULL, icon TEXT NOT NULL, parent INTEGER NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_submenu (id INTEGER PRIMARY KEY AUTOINCREMENT, menu INTEGER NOT NULL, title TEXT NOT NULL, url TEXT NOT NULL)');
        $this->memoryDb->query('CREATE TABLE user_access (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, menu_category_id INTEGER NULL, menu_id INTEGER NULL, submenu_id INTEGER NULL)');
        $this->memoryDb->query('CREATE TABLE ops_role_scopes (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, module_key TEXT NOT NULL, scope_type TEXT NOT NULL, selected_department_ids_json TEXT NULL, updated_at TEXT NULL)');

        $this->memoryDb->query('CREATE TABLE cims_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, description TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE cims_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');

        $this->memoryDb->query('CREATE TABLE miso_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, permission_label TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE miso_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');

        $this->memoryDb->query('CREATE TABLE tts_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, permission_label TEXT NULL, description TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE tts_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');

        $this->memoryDb->query('CREATE TABLE wp_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, permission_code TEXT NOT NULL, permission_label TEXT NULL, description TEXT NULL)');
        $this->memoryDb->query('CREATE TABLE wp_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, created_at TEXT NULL)');

        $this->memoryDb->query('CREATE TABLE lgu_pbx_role_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, permission_key TEXT NOT NULL, created_at TEXT NULL, updated_at TEXT NULL)');

        $this->tempDir = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'elgu_branding_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->memoryDb->close();
        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function testBuildRoleCatalogAttachesMenuNameAndUrlToEveryActionCard(): void
    {
        $this->seedSampleNavigationAndPermissions();

        $service = new RoleAccessService($this->memoryDb);
        $catalog = $service->buildRoleCatalog(2); // Records Officer

        $this->assertArrayHasKey('cims', $catalog);
        $this->assertArrayHasKey('pbx', $catalog);
        $this->assertArrayHasKey('workspace', $catalog);
        $this->assertArrayHasKey('custom_menus', $catalog);

        $householdsViewCard = null;
        foreach ($catalog['cims']['permissions'] as $card) {
            $this->assertNotEmpty($card['menu_name']);
            $this->assertStringStartsWith('/', $card['menu_url']);
            if ($card['permission_code'] === 'cims.households.view') {
                $householdsViewCard = $card;
            }
        }

        $this->assertNotNull($householdsViewCard);
        $this->assertSame('Registry → Households', $householdsViewCard['menu_name']);
        $this->assertSame('/cims/households', $householdsViewCard['menu_url']);
        $this->assertSame(202, $householdsViewCard['linked_submenu_id']);
        $this->assertTrue($householdsViewCard['is_visibility_action']);

        // Custom Menu Management entries are preserved under custom_menus
        $this->assertSame('Tourism Portal', $catalog['custom_menus']['navigation_items'][0]['menu_name']);
        $this->assertSame('/tourism-portal', $catalog['custom_menus']['navigation_items'][0]['menu_url']);
    }

    public function testSaveRoleAccessAtomicallySyncsManageViewScopesAndUserAccessMenus(): void
    {
        $this->seedSampleNavigationAndPermissions();

        $service = new RoleAccessService($this->memoryDb);
        $appModel = new ApplicationModel($this->memoryDb);

        // Grant ONLY cims.households.manage (id 3) and pbx.settings.manage without explicitly checking .view or menu_access
        $service->saveRoleAccess(
            2,
            [
                'cims' => [3],
                'pbx'  => ['pbx.settings.manage'],
            ],
            [
                'menus'    => [999], // custom menu id 105 test below
                'submenus' => [],
            ],
            [
                'cims' => [
                    'scope_type'     => 'selected_departments',
                    'department_ids' => [4, 7],
                ],
            ],
            $appModel
        );

        // 1. Implicit .manage -> .view applied on both CIMS and PBX
        $cimsGrantedCodes = array_column(
            $this->memoryDb->table('cims_role_permissions rp')
                ->select('p.permission_code')
                ->join('cims_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', 2)
                ->get()
                ->getResultArray(),
            'permission_code'
        );
        $this->assertContains('cims.households.manage', $cimsGrantedCodes);
        $this->assertContains('cims.households.view', $cimsGrantedCodes);

        $pbxKeys = array_column(
            $this->memoryDb->table('lgu_pbx_role_permissions')->select('permission_key')->where('role_id', 2)->get()->getResultArray(),
            'permission_key'
        );
        $this->assertContains('pbx.settings.manage', $pbxKeys);
        $this->assertContains('pbx.settings.view', $pbxKeys);

        // 2. user_access automatically received CIMS category (20), CIMS menu (101), Households submenu (202), and Dashboard (100)
        $accessMap = $appModel->getRoleAccessMap(2);
        $this->assertContains(20, $accessMap['categories']);
        $this->assertContains(101, $accessMap['menus']);
        $this->assertContains(202, $accessMap['submenus']);
        $this->assertContains(100, $accessMap['menus']);

        // 3. ops_role_scopes saved
        $scopes = $appModel->getRoleScopes(2);
        $this->assertSame('selected_departments', $scopes['cims']['scope_type']);
        $this->assertSame([4, 7], $scopes['cims']['selected_department_ids']);

        // 4. Primary administrator (role 1) retains full navigation and module grants even if empty arrays are posted
        $service->saveRoleAccess(1, [], [], [], $appModel);
        $adminAccessMap = $appModel->getRoleAccessMap(1);
        $this->assertContains(100, $adminAccessMap['menus']);
        $this->assertContains(101, $adminAccessMap['menus']);
        $this->assertContains(202, $adminAccessMap['submenus']);
    }

    public function testUnifyMigrationCreatesBudgetCatalogMapsRolesAndBackfillsSubmenus(): void
    {
        $this->seedSampleNavigationAndPermissions();

        // Pre-grant cims.citizens.view (id 1) to Records Officer (role 2) WITHOUT submenu_id 201 in user_access
        $this->memoryDb->table('cims_role_permissions')->insert(['role_id' => 2, 'permission_id' => 1]);
        // Pre-grant miso.portal.view (id 2) to Employee (role 5) and simulate erroneous miso/dashboard menu grant (103)
        $this->memoryDb->table('miso_role_permissions')->insert(['role_id' => 5, 'permission_id' => 2]);
        $this->memoryDb->table('user_access')->insert(['role_id' => 5, 'menu_id' => 103]);

        $migration = new UnifyRoleModuleAndMenuAccess(new Forge($this->memoryDb));
        $migration->up();

        $this->assertTrue($this->memoryDb->tableExists('budget_permissions'));
        $this->assertTrue($this->memoryDb->tableExists('budget_role_permissions'));

        $service = new RoleAccessService($this->memoryDb);
        $roles = $this->memoryDb->table('user_role')->get()->getResultArray();
        $modulesByRole = $service->getAssignedModulesByRole($roles);

        // Budget Officer (role 3) has Municipal Budget Management mapped
        $this->assertContains('Municipal Budget Management', $modulesByRole[3]);
        // MISO Supervisor (role 4) has MISO, FreePBX, TTS, and WordPress mapped
        $this->assertContains('FreePBX Telephony & Broadcast', $modulesByRole[4]);
        $this->assertContains('Generative Voice TTS Studio', $modulesByRole[4]);
        $this->assertContains('WordPress Portal Integration', $modulesByRole[4]);

        // Records Officer (role 2) received backfilled submenu_id 201 (/cims/citizens) in user_access
        $appModel = new ApplicationModel($this->memoryDb);
        $roAccess = $appModel->getRoleAccessMap(2);
        $this->assertContains(201, $roAccess['submenus']);

        // Employee (role 5) had erroneous miso/dashboard (103) removed while receiving miso/my-dashboard (104)
        $empAccess = $appModel->getRoleAccessMap(5);
        $this->assertNotContains(103, $empAccess['menus']);
        $this->assertContains(104, $empAccess['menus']);
    }

    public function testProcessBrandingLogoToPngPreserves32BitRgbaAndIndexedPaletteTransparency(): void
    {
        // 1. 32-bit RGBA PNG with transparent corners, semi-transparent pixel, and opaque center
        $src = imagecreatetruecolor(40, 30);
        imagealphablending($src, false);
        imagesavealpha($src, true);
        $clear = imagecolorallocatealpha($src, 0, 0, 0, 127);
        imagefilledrectangle($src, 0, 0, 40, 30, $clear);

        $semi = imagecolorallocatealpha($src, 240, 120, 40, 64);
        imagesetpixel($src, 5, 5, $semi);

        $opaque = imagecolorallocatealpha($src, 20, 90, 180, 0);
        imagefilledrectangle($src, 12, 8, 28, 22, $opaque);

        ob_start();
        imagepng($src);
        $rgbaPngBytes = (string) ob_get_clean();
        imagedestroy($src);

        $logoOut = $this->tempDir . DIRECTORY_SEPARATOR . 'rgba-logo.png';
        $favOut  = $this->tempDir . DIRECTORY_SEPARATOR . 'rgba-favicon.png';

        $this->assertSame('ok', Settings::processBrandingLogoToPng($rgbaPngBytes, $logoOut, $favOut));
        $this->assertFileExists($logoOut);
        $this->assertFileExists($favOut);

        // Verify PNG IHDR colorType byte (offset 25) === 6 (Truecolor with Alpha)
        $savedLogoBytes = (string) file_get_contents($logoOut);
        $savedFavBytes  = (string) file_get_contents($favOut);
        $this->assertSame(6, ord($savedLogoBytes[25]), 'Main logo PNG must be saved as RGBA colorType 6.');
        $this->assertSame(6, ord($savedFavBytes[25]), 'Favicon PNG must be saved as RGBA colorType 6.');

        $reloadedLogo = imagecreatefrompng($logoOut);
        $this->assertNotFalse($reloadedLogo);

        $cornerColors = imagecolorsforindex($reloadedLogo, imagecolorat($reloadedLogo, 0, 0));
        $this->assertSame(127, $cornerColors['alpha'], 'Transparent corner pixel must remain fully transparent (alpha 127).');

        $semiColors = imagecolorsforindex($reloadedLogo, imagecolorat($reloadedLogo, 5, 5));
        $this->assertSame(64, $semiColors['alpha'], 'Semi-transparent anti-aliased pixel alpha must be preserved.');
        $this->assertSame(240, $semiColors['red'], 'Semi-transparent RGB must not be darkened by black background blending.');
        $this->assertSame(120, $semiColors['green']);
        $this->assertSame(40, $semiColors['blue']);

        $centerColors = imagecolorsforindex($reloadedLogo, imagecolorat($reloadedLogo, 20, 15));
        $this->assertSame(0, $centerColors['alpha'], 'Opaque center pixel must remain opaque.');
        imagedestroy($reloadedLogo);

        // Favicon letterboxed top/bottom padding on 40x30 non-square logo must also remain transparent
        $reloadedFav = imagecreatefrompng($favOut);
        $this->assertNotFalse($reloadedFav);
        $favTopPadding = imagecolorsforindex($reloadedFav, imagecolorat($reloadedFav, 0, 0));
        $this->assertSame(127, $favTopPadding['alpha']);
        imagedestroy($reloadedFav);

        // 2. 8-bit Indexed Palette PNG with tRNS transparent background index
        $paletteImg = imagecreate(32, 32);
        $bgIndex = imagecolorallocate($paletteImg, 255, 0, 255);
        imagecolortransparent($paletteImg, $bgIndex);
        $fgIndex = imagecolorallocate($paletteImg, 15, 138, 165);
        imagefilledrectangle($paletteImg, 8, 8, 24, 24, $fgIndex);

        ob_start();
        imagepng($paletteImg);
        $palettePngBytes = (string) ob_get_clean();
        imagedestroy($paletteImg);

        $palLogoOut = $this->tempDir . DIRECTORY_SEPARATOR . 'palette-logo.png';
        $palFavOut  = $this->tempDir . DIRECTORY_SEPARATOR . 'palette-favicon.png';

        $this->assertSame('ok', Settings::processBrandingLogoToPng($palettePngBytes, $palLogoOut, $palFavOut));
        $palBytes = (string) file_get_contents($palLogoOut);
        $this->assertSame(6, ord($palBytes[25]));

        $reloadedPal = imagecreatefrompng($palLogoOut);
        $this->assertNotFalse($reloadedPal);
        $palCorner = imagecolorsforindex($reloadedPal, imagecolorat($reloadedPal, 1, 1));
        $this->assertSame(127, $palCorner['alpha'], 'Palette transparent index must convert to RGBA alpha 127.');
        $palCenter = imagecolorsforindex($reloadedPal, imagecolorat($reloadedPal, 16, 16));
        $this->assertSame(0, $palCenter['alpha']);
        imagedestroy($reloadedPal);
    }

    private function seedSampleNavigationAndPermissions(): void
    {
        $this->memoryDb->table('user_role')->insertBatch([
            ['id' => 1, 'role_name' => 'Developer'],
            ['id' => 2, 'role_name' => 'Records Officer'],
            ['id' => 3, 'role_name' => 'Budget Officer'],
            ['id' => 4, 'role_name' => 'MISO Supervisor'],
            ['id' => 5, 'role_name' => 'Employee'],
        ]);

        $this->memoryDb->table('user_menu_category')->insertBatch([
            ['id' => 10, 'menu_category' => 'Common Page', 'sort_order' => 1],
            ['id' => 20, 'menu_category' => 'CIMS', 'sort_order' => 2],
            ['id' => 30, 'menu_category' => 'Finance & Budget', 'sort_order' => 3],
            ['id' => 40, 'menu_category' => 'Information Management', 'sort_order' => 4],
            ['id' => 50, 'menu_category' => 'Tourism', 'sort_order' => 5],
        ]);

        $this->memoryDb->table('user_menu')->insertBatch([
            ['id' => 100, 'menu_category' => 10, 'title' => 'Dashboard', 'url' => 'dashboard', 'icon' => 'home', 'parent' => 0],
            ['id' => 101, 'menu_category' => 20, 'title' => 'Registry', 'url' => 'cims', 'icon' => 'users', 'parent' => 1],
            ['id' => 102, 'menu_category' => 30, 'title' => 'Budget Management', 'url' => 'budget', 'icon' => 'pie-chart', 'parent' => 1],
            ['id' => 103, 'menu_category' => 40, 'title' => 'MISO Helpdesk', 'url' => 'miso/dashboard', 'icon' => 'headphones', 'parent' => 0],
            ['id' => 104, 'menu_category' => 40, 'title' => 'My IT Requests', 'url' => 'miso/my-dashboard', 'icon' => 'life-buoy', 'parent' => 0],
            ['id' => 105, 'menu_category' => 50, 'title' => 'Tourism Portal', 'url' => 'tourism-portal', 'icon' => 'map', 'parent' => 0],
        ]);

        $this->memoryDb->table('user_submenu')->insertBatch([
            ['id' => 201, 'menu' => 101, 'title' => 'Citizen Registry', 'url' => 'citizens'],
            ['id' => 202, 'menu' => 101, 'title' => 'Households', 'url' => 'households'],
            ['id' => 203, 'menu' => 102, 'title' => 'Executive Dashboard', 'url' => 'overview'],
            ['id' => 204, 'menu' => 102, 'title' => 'CAFOA & Obligations', 'url' => 'cafoa'],
        ]);

        $this->memoryDb->table('cims_permissions')->insertBatch([
            ['id' => 1, 'permission_code' => 'cims.citizens.view', 'description' => 'View citizen records'],
            ['id' => 2, 'permission_code' => 'cims.households.view', 'description' => 'View household records'],
            ['id' => 3, 'permission_code' => 'cims.households.manage', 'description' => 'Create and manage household records'],
        ]);

        $this->memoryDb->table('miso_permissions')->insertBatch([
            ['id' => 1, 'permission_code' => 'miso.dashboard.view', 'permission_label' => 'View MISO Command Center'],
            ['id' => 2, 'permission_code' => 'miso.portal.view', 'permission_label' => 'Access My IT Requests Portal'],
        ]);

        $this->memoryDb->table('tts_permissions')->insert([
            'id' => 1, 'permission_code' => 'tts.studio.access', 'permission_label' => 'Access TTS Studio',
        ]);

        $this->memoryDb->table('wp_permissions')->insert([
            'id' => 1, 'permission_code' => 'syspref.wordpress.view', 'permission_label' => 'View WordPress Integration',
        ]);
    }
}
