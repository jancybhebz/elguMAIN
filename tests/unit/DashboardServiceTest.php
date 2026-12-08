<?php

use App\Services\DashboardService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DashboardServiceTest extends CIUnitTestCase
{
    public function testExtractFirstNameFromFullname(): void
    {
        $service = new DashboardService();

        $this->assertSame('Juan', $service->extractFirstName(['fullname' => 'Juan Dela Cruz']));
        $this->assertSame('Maria', $service->extractFirstName(['fullname' => '  Maria   Santos  ']));
        $this->assertSame('admin', $service->extractFirstName(['fullname' => '', 'username' => 'admin']));
        $this->assertSame('jdoe', $service->extractFirstName(['fullname' => '', 'username' => 'jdoe@paete.gov.ph']));
        $this->assertSame('User', $service->extractFirstName(null));
        $this->assertSame('User', $service->extractFirstName([]));
    }

    public function testIsValidCoordinates(): void
    {
        $service = new DashboardService();

        $this->assertTrue($service->isValidCoordinates(14.3653, 121.4847));
        $this->assertTrue($service->isValidCoordinates(-90.0, 180.0));
        $this->assertFalse($service->isValidCoordinates(null, 121.4847));
        $this->assertFalse($service->isValidCoordinates(14.3653, null));
        $this->assertFalse($service->isValidCoordinates(91.0, 121.0));
        $this->assertFalse($service->isValidCoordinates(14.0, -181.0));
        $this->assertFalse($service->isValidCoordinates(NAN, 121.0));
    }

    public function testMapWmoWeatherCode(): void
    {
        $this->assertSame(['label' => 'Clear sky', 'icon' => 'sun'], DashboardService::mapWmoWeatherCode(0));
        $this->assertSame(['label' => 'Partly cloudy', 'icon' => 'cloud'], DashboardService::mapWmoWeatherCode(2));
        $this->assertSame(['label' => 'Rainy', 'icon' => 'cloud-rain'], DashboardService::mapWmoWeatherCode(63));
        $this->assertSame(['label' => 'Thunderstorm', 'icon' => 'cloud-lightning'], DashboardService::mapWmoWeatherCode(95));
        $this->assertSame(['label' => 'Weather update', 'icon' => 'cloud'], DashboardService::mapWmoWeatherCode(999));
    }

    public function testGetAccessibleModulesSupportsMultiRoleArrays(): void
    {
        $service = new DashboardService();
        $categories = [
            ['id' => 1, 'menu_category' => 'Core'],
            ['id' => 2, 'menu_category' => 'Admin'],
        ];

        $menuFetcher = static function (int $categoryId, array $roles): array {
            if ($categoryId === 1 && in_array(2, $roles, true)) {
                return [
                    ['id' => 10, 'title' => 'Dashboard', 'url' => 'dashboard', 'icon' => 'home', 'parent' => 0],
                    ['id' => 11, 'title' => 'CIMS', 'url' => 'cims/dashboard', 'icon' => 'users', 'parent' => 0],
                ];
            }
            if ($categoryId === 2 && in_array(5, $roles, true)) {
                return [
                    ['id' => 12, 'title' => 'Menu Management', 'url' => 'menu-management', 'icon' => 'sliders', 'parent' => 0],
                ];
            }

            return [];
        };

        $modules = $service->getAccessibleModules($categories, [2, 5], $menuFetcher);

        $this->assertSame([
            'dashboard'       => true,
            'cims'            => true,
            'menu-management' => true,
        ], $modules);
    }

    public function testBuildAllowedModuleGroupsFiltersSelfAndResolvesIconsDescriptionsAndSubmenus(): void
    {
        $service = new DashboardService();
        $categories = [
            ['id' => 1, 'menu_category' => 'Operations'],
            ['id' => 2, 'menu_category' => 'Empty Category'],
        ];

        $menuFetcher = static function (int $categoryId, array $roles): array {
            if ($categoryId !== 1) {
                return [];
            }

            return [
                ['id' => 1, 'title' => 'Dashboard', 'url' => 'dashboard', 'icon' => 'home', 'parent' => 0],
                ['id' => 2, 'title' => 'Treasury', 'url' => 'treasury', 'icon' => 'landmark', 'parent' => 1],
                ['id' => 3, 'title' => 'Custom Portal', 'url' => '#', 'icon' => 'fa fa-cog', 'parent' => 1],
            ];
        };

        $submenuFetcher = static function (int $menuId, array $roles): array {
            if ($menuId === 2) {
                return [
                    ['id' => 21, 'title' => 'Overview', 'url' => 'dashboard'],
                    ['id' => 22, 'title' => 'Collections', 'url' => 'collections'],
                ];
            }
            if ($menuId === 3) {
                return [
                    ['id' => 31, 'title' => 'Sub Page', 'url' => 'custom-portal/page'],
                ];
            }

            return [];
        };

        $groups = $service->buildAllowedModuleGroups($categories, [1], $menuFetcher, $submenuFetcher);

        $this->assertCount(1, $groups);
        $this->assertSame('Operations', $groups[0]['category_name']);
        $this->assertCount(2, $groups[0]['modules']);

        $treasury = $groups[0]['modules'][0];
        $this->assertSame('Treasury', $treasury['title']);
        $this->assertSame('treasury', $treasury['url']);
        $this->assertSame('dollar-sign', $treasury['icon']);
        $this->assertSame('success', $treasury['tone']);
        $this->assertStringContainsString('collections', strtolower($treasury['description']));
        $this->assertCount(2, $treasury['submenus']);
        $this->assertSame('treasury/collections', $treasury['submenus'][1]['url']);

        $custom = $groups[0]['modules'][1];
        $this->assertSame('Custom Portal', $custom['title']);
        $this->assertSame('custom-portal/page', $custom['url']);
        $this->assertSame('settings', $custom['icon']);
        $this->assertStringContainsString('Custom Portal', $custom['description']);
        $this->assertArrayHasKey('status', $custom);
    }

    public function testResolveModuleDeploymentStatusCoversAllFourStates(): void
    {
        $service = new DashboardService();

        $operational = $service->resolveModuleDeploymentStatus(
            'treasury',
            'treasury',
            static fn (string $table): bool => true,
            static fn (string $slug, string $url): bool => true
        );
        $this->assertSame('operational', $operational['code']);
        $this->assertSame('Operational', $operational['label']);

        $partial = $service->resolveModuleDeploymentStatus(
            'treasury',
            'treasury',
            static fn (string $table): bool => $table === 'treasury_settings',
            static fn (string $slug, string $url): bool => true
        );
        $this->assertSame('partial', $partial['code']);
        $this->assertSame('Partial', $partial['label']);

        $inDev = $service->resolveModuleDeploymentStatus(
            'treasury',
            'treasury',
            static fn (string $table): bool => false,
            static fn (string $slug, string $url): bool => true
        );
        $this->assertSame('in_development', $inDev['code']);
        $this->assertSame('In-Development', $inDev['label']);

        $notDeployed = $service->resolveModuleDeploymentStatus(
            'treasury',
            'treasury',
            static fn (string $table): bool => false,
            static fn (string $slug, string $url): bool => false
        );
        $this->assertSame('not_deployed', $notDeployed['code']);
        $this->assertSame('Not Deployed', $notDeployed['label']);
    }
}
