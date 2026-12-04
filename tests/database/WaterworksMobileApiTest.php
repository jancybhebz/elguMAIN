<?php

namespace Tests\Database;

use App\Services\Waterworks\WaterworksService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class WaterworksMobileApiTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = 'App';

    public function testMobileBootstrapAndIdempotentReadingSync(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->db->table('user_role')->insert(['id' => 1, 'role_name' => 'Admin']);
        $this->db->table('users')->insert([
            'id' => 1,
            'fullname' => 'Meter Reader',
            'username' => 'reader1',
            'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
            'role' => 1,
            'created_at' => $now,
        ]);

        $this->db->table('waterworks_rates')->insert([
            'type' => 'Residential',
            'consumption_max_range' => 10,
            'min_rate' => 150.00,
            'excess_rate' => 20.00,
            'created_at' => $now,
        ]);
        $this->db->table('waterworks_surcharges')->insert([
            'rate' => 0.1000,
            'created_at' => $now,
        ]);
        $this->db->table('waterworks_customers')->insert([
            'account_number' => 'WW-0001',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'civil_status' => 'Married',
            'purok' => 'Purok 1',
            'barangay' => 'Barangay 1',
            'contact_number' => '09171234567',
            'connection_type' => 'Residential',
            'connection_status' => 'active',
            'purchase_option' => 'Cash',
            'meter_number' => 'MTR-1001',
            'created_at' => $now,
        ]);

        $service = new WaterworksService($this->db);

        $bootstrap = $service->mobileBootstrap();
        $this->assertNotEmpty($bootstrap['rates']);
        $this->assertSame(0.1, $bootstrap['surcharge_rate']);

        $accounts = $service->mobileAccounts(['q' => 'WW-0001']);
        $this->assertCount(1, $accounts['data']);
        $this->assertSame('MTR-1001', $accounts['data'][0]['meter_number']);

        $uuid = '11111111-2222-4333-8444-555555555555';
        $payload = [[
            'client_uuid' => $uuid,
            'account_number' => 'WW-0001',
            'reading_date' => date('Y-m-d'),
            'reading_meter' => 15,
            'period_covered' => 'Dec 2026',
        ]];

        $first = $service->syncMobileReadings($payload, 1);
        $this->assertSame('synced', $first['results'][0]['status']);
        $this->assertSame(250.0, $first['results'][0]['billing_total']);

        $second = $service->syncMobileReadings($payload, 1);
        $this->assertSame('already_synced', $second['results'][0]['status']);
    }
}
