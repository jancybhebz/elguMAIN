<?php

namespace Tests\Unit;

use App\Services\HrSystem\ReferenceDataService;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

final class HrSystemReferenceDataServiceTest extends CIUnitTestCase
{
    public function testReferenceTableSupportsCreateSearchUpdateAndDelete(): void
    {
        $db = \Config\Database::connect([
            'DSN' => '', 'hostname' => '', 'username' => '', 'password' => '', 'database' => ':memory:',
            'DBDriver' => 'SQLite3', 'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => true,
            'charset' => 'utf8', 'DBCollat' => 'utf8_general_ci', 'swapPre' => '', 'encrypt' => false,
            'compress' => false, 'strictOn' => false, 'failover' => [], 'port' => 0,
            'foreignKeys' => true, 'busyTimeout' => 1000, 'synchronous' => null,
        ], false);
        $db->initialize();
        $db->query('CREATE TABLE tblCountry (countryId INTEGER PRIMARY KEY AUTOINCREMENT, countryName VARCHAR(80) NOT NULL, countryCode VARCHAR(8) NOT NULL)');
        $service = new ReferenceDataService($db);

        $this->assertTrue($service->save('countries', ['countryName' => 'Philippines', 'countryCode' => 'PH']));
        $rows = $service->rows('countries', 'Phil');
        $this->assertCount(1, $rows);
        $this->assertSame('Philippines', $rows[0]['countryName']);
        $this->assertArrayNotHasKey('api_secret', $service->resource('countries')['fields']);
        $this->assertTrue($service->save('countries', ['countryName' => 'Republic of the Philippines'], (string) $rows[0]['countryId']));
        $this->assertSame('Republic of the Philippines', $service->find('countries', (string) $rows[0]['countryId'])['countryName']);
        $this->assertTrue($service->delete('countries', (string) $rows[0]['countryId']));
        $this->assertSame([], $service->rows('countries'));
    }

    public function testDeleteIsBlockedWhenKnownEmployeeTableReferencesTheRecord(): void
    {
        $db = \Config\Database::connect([
            'DSN' => '', 'hostname' => '', 'username' => '', 'password' => '', 'database' => ':memory:',
            'DBDriver' => 'SQLite3', 'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => true,
            'charset' => 'utf8', 'DBCollat' => 'utf8_general_ci', 'swapPre' => '', 'encrypt' => false,
            'compress' => false, 'strictOn' => false, 'failover' => [], 'port' => 0,
            'foreignKeys' => true, 'busyTimeout' => 1000, 'synchronous' => null,
        ], false);
        $db->initialize();
        $db->query('CREATE TABLE tblPosition (positionCode VARCHAR(16) PRIMARY KEY, positionDesc VARCHAR(120) NOT NULL)');
        $db->query('CREATE TABLE tblEmpPosition (empNumber VARCHAR(16), positionCode VARCHAR(16))');
        $db->table('tblPosition')->insert(['positionCode' => 'P001', 'positionDesc' => 'Clerk']);
        $db->table('tblEmpPosition')->insert(['empNumber' => 'E001', 'positionCode' => 'P001']);

        $this->expectException(RuntimeException::class);
        (new ReferenceDataService($db))->delete('positions', 'P001');
    }

    public function testReferenceAllowlistExcludesAccountAndIntegrationSettings(): void
    {
        $db = \Config\Database::connect([
            'DSN' => '', 'hostname' => '', 'username' => '', 'password' => '', 'database' => ':memory:',
            'DBDriver' => 'SQLite3', 'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => true,
            'charset' => 'utf8', 'DBCollat' => 'utf8_general_ci', 'swapPre' => '', 'encrypt' => false,
            'compress' => false, 'strictOn' => false, 'failover' => [], 'port' => 0,
            'foreignKeys' => true, 'busyTimeout' => 1000, 'synchronous' => null,
        ], false);
        $service = new ReferenceDataService($db);

        $this->assertArrayNotHasKey('api-settings', $service->resources());
        $this->expectException(RuntimeException::class);
        $service->resource('user-accounts');
    }
}
