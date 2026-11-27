<?php

namespace App\Commands;

use App\Services\Waterworks\WaterworksService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/** Preview or import records from the legacy Laravel waterworks_portal database. */
class WaterworksImport extends BaseCommand
{
    protected $group = 'Waterworks';
    protected $name = 'waterworks:import';
    protected $description = 'Preview or import legacy Waterworks customers, requests, ledgers, rates, and payments.';
    protected $usage = 'waterworks:import [--apply]';
    protected $arguments = [];

    private array $tables = [
        'customers' => 'waterworks_customers', 'services' => 'waterworks_services',
        'transactions' => 'waterworks_transactions', 'payments' => 'waterworks_payments',
        'payment_work_orders' => 'waterworks_work_order_payments', 'water_rates' => 'waterworks_rates',
        'surcharges' => 'waterworks_surcharges', 'officers' => 'waterworks_officers',
    ];

    public function run(array $params)
    {
        if (isset($params[0]) && strtolower(pathinfo((string) $params[0], PATHINFO_EXTENSION)) === 'xlsx') {
            return (new WaterworksWorkbookImport($this->logger, $this->commands))->run($params);
        }
        $apply = in_array('--apply', $_SERVER['argv'] ?? [], true);
        $host = trim((string) env('WATERWORKS_SOURCE_HOST', ''));
        $database = trim((string) env('WATERWORKS_SOURCE_DATABASE', ''));
        $username = trim((string) env('WATERWORKS_SOURCE_USERNAME', ''));
        $password = (string) env('WATERWORKS_SOURCE_PASSWORD', '');
        if ($host === '' || $database === '' || $username === '') {
            CLI::error('Set WATERWORKS_SOURCE_HOST, WATERWORKS_SOURCE_DATABASE, WATERWORKS_SOURCE_USERNAME, and WATERWORKS_SOURCE_PASSWORD before importing.');
            return EXIT_ERROR;
        }
        try {
            $source = Database::connect([
                'DSN' => '', 'hostname' => $host, 'username' => $username, 'password' => $password,
                'database' => $database, 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false,
                'DBDebug' => true, 'charset' => 'utf8mb4', 'DBCollat' => 'utf8mb4_unicode_ci', 'port' => (int) env('WATERWORKS_SOURCE_PORT', 3306),
            ], false);
            $source->initialize();
            $sourceTables = $source->listTables();
            foreach (array_keys($this->tables) as $table) if (! in_array($table, $sourceTables, true)) throw new \RuntimeException('Legacy source table is missing: ' . $table);
            $rows = []; $counts = [];
            $requiredColumns = [
                'customers' => ['account_number','firstname','lastname','civil_status','purok','barangay','contact_number','connection_type','connection_status','purchase_option'],
                'services' => ['id','customer_id','type_of_service','status','start_status','request_number'],
                'transactions' => ['id','customer_id','period_covered','reading_date','reading_meter','reading_consumption','balance'],
                'payments' => ['id','transaction_id','customer_id','or_no','payment_amount','balance'],
                'payment_work_orders' => ['id','service_id','customer_id','or_no','payment_amount'],
                'water_rates' => ['id','type','consumption_max_range','min_rate','excess_rate'],
                'surcharges' => ['id','rate'], 'officers' => ['id','fullname','position'],
            ];
            foreach ($this->tables as $sourceName => $targetName) {
                $columns = $source->getFieldNames($sourceName);
                $missing = array_values(array_diff($requiredColumns[$sourceName], $columns));
                if ($missing !== []) throw new \RuntimeException('Legacy table ' . $sourceName . ' is missing required columns: ' . implode(', ', $missing));
                $query = $source->table($sourceName);
                if ($sourceName === 'customers') $query->orderBy('account_number', 'ASC');
                else $query->orderBy('id', 'ASC');
                $rows[$sourceName] = $query->get()->getResultArray();
                $counts[$sourceName] = count($rows[$sourceName]);
            }
            $hash = hash('sha256', serialize($rows));
            $orphans = $this->orphanCounts($rows);
            CLI::write('Legacy Waterworks import ' . ($apply ? 'apply' : 'preview'), 'yellow');
            foreach ($counts as $table => $count) CLI::write(sprintf('%-24s %d source rows', $table, $count));
            CLI::write('Source snapshot: ' . $hash);
            foreach ($orphans as $table => $count) CLI::write(sprintf('%-24s %d unresolved source references', $table, $count), $count > 0 ? 'red' : 'green');
            foreach ($this->tables as $sourceName => $targetName) {
                $key = $sourceName === 'customers' ? 'account_number' : 'id';
                $destCount = db_connect()->table($targetName)->countAllResults();
                CLI::write(sprintf('%-24s %d existing destination rows', $targetName, $destCount));
            }
            CLI::write('Consumer credentials and source user accounts are excluded.');
            if (! $apply) {
                CLI::write('Preview complete. Review source and destination counts, then rerun with --apply to import.', 'green');
                return EXIT_SUCCESS;
            }
            if (array_sum($orphans) > 0) throw new \RuntimeException('Source records have unresolved customer or transaction references. Resolve them in the legacy database before applying the import.');
            return $this->importRows($rows, $counts, $hash);
        } catch (\Throwable $exception) {
            CLI::error('Waterworks import stopped: ' . $exception->getMessage());
            return EXIT_ERROR;
        }
    }

    private function importRows(array $rows, array $sourceCounts, string $hash): int
    {
        $db = db_connect();
        $db->transBegin();
        $summary = ['source' => $sourceCounts, 'inserted' => [], 'existing' => [], 'link_suggestions' => 0];
        try {
            foreach ($this->tables as $source => $target) {
                $summary['inserted'][$source] = 0; $summary['existing'][$source] = 0;
                foreach ($rows[$source] as $row) {
                    $mapped = $this->mapRow($source, $row);
                    if ($source === 'transactions') $mapped['previous_reading'] = $this->previousReading($mapped['customer_id'], (int) $mapped['id']);
                    $key = $source === 'customers' ? ['account_number' => $mapped['account_number']] : ['id' => $mapped['id']];
                    if ($db->table($target)->where($key)->countAllResults() > 0) { $summary['existing'][$source]++; continue; }
                    $db->table($target)->insert($mapped);
                    $summary['inserted'][$source]++;
                }
            }
            $summary['link_suggestions'] = $this->createLinkSuggestions($rows['customers']);
            if (! $db->transStatus()) throw new \RuntimeException('A database error occurred while inserting legacy records.');
            $db->transCommit();
            (new WaterworksService($db))->recordImport($hash, $summary, null);
            CLI::write('Import complete and committed.', 'green');
            foreach ($summary['inserted'] as $table => $count) CLI::write(sprintf('%-24s %d inserted; %d already present', $table, $count, $summary['existing'][$table]));
            CLI::write('Citizen link suggestions awaiting review: ' . $summary['link_suggestions']);
            return EXIT_SUCCESS;
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function mapRow(string $source, array $row): array
    {
        $map = match ($source) {
            'customers' => ['account_number'=>'account_number','firstname'=>'first_name','middlename'=>'middle_name','lastname'=>'last_name','civil_status'=>'civil_status','purok'=>'purok','barangay'=>'barangay','contact_number'=>'contact_number','connection_type'=>'connection_type','connection_status'=>'connection_status','purchase_option'=>'purchase_option','org_name'=>'organization_name','meter_number'=>'meter_number','created_at'=>'created_at','updated_at'=>'updated_at'],
            'services' => ['id'=>'id','customer_id'=>'customer_id','type_of_service'=>'type_of_service','remarks'=>'remarks','landmarks'=>'landmarks','work_schedule'=>'work_schedule','date_completed'=>'date_completed','status'=>'status','start_status'=>'start_status','request_number'=>'request_number','created_at'=>'created_at','updated_at'=>'updated_at'],
            'transactions' => ['id'=>'id','customer_id'=>'customer_id','period_covered'=>'period_covered','reading_date'=>'reading_date','reading_meter'=>'reading_meter','reading_consumption'=>'reading_consumption','billing_amount'=>'billing_amount','billing_surcharge'=>'billing_surcharge','billing_meter_ips'=>'billing_meter_ips','billing_total'=>'billing_total','payment_or_no'=>'payment_or_no','payment_date'=>'payment_date','payment_amount'=>'payment_amount','balance'=>'balance','created_at'=>'created_at','updated_at'=>'updated_at'],
            'payments' => ['id'=>'id','transaction_id'=>'transaction_id','customer_id'=>'customer_id','or_no'=>'or_no','payment_date'=>'payment_date','payment_amount'=>'payment_amount','balance'=>'balance','created_at'=>'created_at','updated_at'=>'updated_at'],
            'payment_work_orders' => ['id'=>'id','service_id'=>'service_id','customer_id'=>'customer_id','or_no'=>'or_no','payment_amount'=>'payment_amount','remarks'=>'remarks','created_at'=>'created_at','updated_at'=>'updated_at'],
            'water_rates' => ['id'=>'id','type'=>'type','consumption_max_range'=>'consumption_max_range','min_rate'=>'min_rate','excess_rate'=>'excess_rate','created_at'=>'created_at','updated_at'=>'updated_at'],
            'surcharges' => ['id'=>'id','rate'=>'rate','created_at'=>'created_at','updated_at'=>'updated_at'],
            'officers' => ['id'=>'id','fullname'=>'fullname','position'=>'position','created_at'=>'created_at','updated_at'=>'updated_at'],
        };
        $mapped = [];
        foreach ($map as $from => $to) if (array_key_exists($from, $row)) $mapped[$to] = $row[$from];
        if (isset($mapped['first_name'])) $mapped['first_name'] = $mapped['first_name'] ?: '(Unknown)';
        if (isset($mapped['last_name'])) $mapped['last_name'] = $mapped['last_name'] ?: '(Unknown)';
        if (isset($mapped['created_at']) && $mapped['created_at'] === null) $mapped['created_at'] = gmdate('Y-m-d H:i:s');
        if (in_array($source, ['services','transactions','payments','payment_work_orders'], true)) {
            if ($source === 'services') $mapped['created_by'] = null;
            if ($source === 'transactions') { $mapped['posted_by'] = null; $mapped['user_id'] = null; }
            if (in_array($source, ['payments','payment_work_orders'], true)) $mapped['user_id'] = null;
        }
        return $mapped;
    }

    private function previousReading(string $account, int $id): float
    {
        $prior = db_connect()->table('waterworks_transactions')->select('reading_meter')->where('customer_id', $account)->where('id <', $id)->orderBy('id', 'DESC')->get()->getRowArray();
        return (float) ($prior['reading_meter'] ?? 0);
    }

    private function createLinkSuggestions(array $customers): int
    {
        $db = db_connect();
        $citizens = $db->table('cims_citizens')->select('id, first_name, middle_name, last_name')->where('record_status', 'active')->get()->getResultArray();
        $index = [];
        foreach ($citizens as $citizen) $index[$this->normalize($citizen['first_name'] . ' ' . ($citizen['middle_name'] ?? '') . ' ' . $citizen['last_name'])][] = (int) $citizen['id'];
        $count = 0;
        foreach ($customers as $row) {
            $name = $this->normalize(($row['firstname'] ?? '') . ' ' . ($row['middlename'] ?? '') . ' ' . ($row['lastname'] ?? ''));
            foreach (array_unique($index[$name] ?? []) as $citizenId) {
                if ($db->table('waterworks_citizen_links')->where(['account_number' => $row['account_number'], 'citizen_id' => $citizenId])->countAllResults() > 0) continue;
                $db->table('waterworks_citizen_links')->insert(['account_number' => $row['account_number'], 'citizen_id' => $citizenId, 'status' => 'pending', 'match_source' => 'import_suggested', 'created_at' => gmdate('Y-m-d H:i:s')]);
                $count++;
            }
        }
        return $count;
    }

    private function normalize(string $name): string { return mb_strtolower(trim(preg_replace('/\s+/', ' ', $name) ?? $name)); }

    private function orphanCounts(array $rows): array
    {
        $accounts = array_fill_keys(array_column($rows['customers'], 'account_number'), true);
        $serviceIds = array_fill_keys(array_map('strval', array_column($rows['services'], 'id')), true);
        $transactionIds = array_fill_keys(array_map('strval', array_column($rows['transactions'], 'id')), true);
        $orphans = ['services' => 0, 'transactions' => 0, 'payments' => 0, 'payment_work_orders' => 0];
        foreach ($rows['services'] as $row) if (! isset($accounts[$row['customer_id']])) $orphans['services']++;
        foreach ($rows['transactions'] as $row) if (! isset($accounts[$row['customer_id']])) $orphans['transactions']++;
        foreach ($rows['payments'] as $row) if (! isset($accounts[$row['customer_id']]) || ! isset($transactionIds[(string) $row['transaction_id']])) $orphans['payments']++;
        foreach ($rows['payment_work_orders'] as $row) if (! isset($accounts[$row['customer_id']]) || ! isset($serviceIds[(string) $row['service_id']])) $orphans['payment_work_orders']++;
        return $orphans;
    }
}
