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
}
