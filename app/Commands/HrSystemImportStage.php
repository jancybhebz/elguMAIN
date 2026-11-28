<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;
use Throwable;

class HrSystemImportStage extends BaseCommand
{
    protected $group = 'HR System';
    protected $name = 'hr-system:import-stage';
    protected $description = 'Review or import the isolated HRMIS staging schema into the eLGU database.';
    protected $usage = 'hr-system:import-stage [--apply]';
    protected $options = [
        '--apply' => 'Create missing HRMIS tables and copy their data. Without this flag, show a read-only preview.',
    ];

    private const SKIPPED_TABLES = ['migrations', 'ci_sessions'];
    private const BATCH_SIZE = 500;

    public function run(array $params)
    {
        $apply = array_key_exists('apply', $params) || CLI::getOption('apply') !== null;
        $source = null;
        $target = null;
        $originalSqlMode = null;

        try {
            $source = db_connect('hrmis_stage');
            $target = db_connect();
            $sourceName = $this->databaseName($source);
            $targetName = $this->databaseName($target);

            if ($sourceName === '' || $targetName === '' || $sourceName === $targetName) {
                CLI::error('HRMIS staging and eLGU target must be configured as different databases.');
                return EXIT_ERROR;
            }
            if (! $target->tableExists('hr_system_import_tables')) {
                CLI::error('Run the eLGU migrations first. The HR System import ledger is missing.');
                return EXIT_ERROR;
            }

            $tables = $source->listTables();
            sort($tables, SORT_NATURAL | SORT_FLAG_CASE);
            $ledger = $target->table('hr_system_import_tables')->get()->getResultArray();
            $states = array_column($ledger, 'status', 'source_table');
            $planned = [];
            $conflicts = [];
            $skipped = [];
            $sourceRows = 0;
            $presentRows = 0;

            foreach ($tables as $table) {
                if (in_array(strtolower($table), self::SKIPPED_TABLES, true)) {
                    $skipped[] = $table;
                    continue;
                }

                $rows = (int) $source->table($table)->countAllResults();
                $sourceRows += $rows;
                if (isset($states[$table]) && $states[$table] === 'complete' && $target->tableExists($table)) {
                    $targetCount = (int) $target->table($table)->countAllResults();
                    $presentRows += $targetCount;
                    if ($targetCount === $rows) {
                        continue;
                    }
                }
                if ($target->tableExists($table) && ! isset($states[$table])) {
                    $conflicts[] = $table;
                    continue;
                }
                $planned[] = ['table' => $table, 'rows' => $rows, 'resume' => isset($states[$table])];
            }

            CLI::write('HRMIS stage: ' . $sourceName . ' (' . count($tables) . ' tables)');
            CLI::write('eLGU target: ' . $targetName);
            CLI::write('Rows in source tables (excluding skipped migration metadata): ' . number_format($sourceRows));
            CLI::write('Already imported rows recorded by the ledger: ' . number_format($presentRows));
            CLI::write('Tables to import or resume: ' . count($planned));
            if ($skipped !== []) {
                CLI::write('Skipped source migration metadata: ' . implode(', ', $skipped));
            }
            if ($conflicts !== []) {
                CLI::error('Target tables already exist without an import ledger entry: ' . implode(', ', $conflicts));
                CLI::write('Resolve these collisions manually; the command will not overwrite existing eLGU tables.');
                return EXIT_ERROR;
            }
            if (! $apply) {
                CLI::write('Preview only. Pass --apply to create the listed tables and copy records.');
                foreach ($planned as $item) {
                    CLI::write(sprintf('  %s  %s rows%s', $item['table'], number_format($item['rows']), $item['resume'] ? ' (resume)' : ''));
                }
                return EXIT_SUCCESS;
            }

            CLI::write('This operation will create tables and copy HRMIS records into the eLGU database.', 'yellow');
            if (CLI::prompt('Continue?', ['n', 'y']) !== 'y') {
                CLI::write('Import cancelled.');
                return EXIT_SUCCESS;
            }

            $originalSqlMode = $this->allowLegacyZeroDates($target);

            foreach ($planned as $item) {
                $this->importTable($source, $target, $item['table'], $item['resume']);
                CLI::write('Imported ' . $item['table'] . ' (' . number_format($item['rows']) . ' rows).');
            }

            CLI::write('HRMIS stage import completed.');
            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error('HRMIS stage import stopped: ' . $exception->getMessage());
            log_message('error', 'HRMIS stage import failed: {message}', ['message' => $exception->getMessage()]);
            return EXIT_ERROR;
        } finally {
            if ($target instanceof BaseConnection && $originalSqlMode !== null) {
                $target->query('SET SESSION sql_mode = ' . $target->escape($originalSqlMode));
            }
            if ($source instanceof BaseConnection) {
                $source->close();
            }
        }
    }

    private function importTable(BaseConnection $source, BaseConnection $target, string $table, bool $resume): void
    {
        $ledger = $target->table('hr_system_import_tables');
        $now = date('Y-m-d H:i:s');

        if ($resume) {
            $ledger->where('source_table', $table)->update([
                'status' => 'started', 'row_count' => 0, 'started_at' => $now, 'completed_at' => null, 'error_message' => null,
            ]);
            if ($target->tableExists($table)) {
                $target->table($table)->truncate();
            } else {
                $this->createTargetTableFromSource($source, $target, $table);
            }
        } else {
            $ledger->insert(['source_table' => $table, 'status' => 'started', 'row_count' => 0, 'started_at' => $now]);
            $this->createTargetTableFromSource($source, $target, $table);
        }

        $offset = 0;
        $copied = 0;
        do {
            $rows = $source->table($table)->limit(self::BATCH_SIZE, $offset)->get()->getResultArray();
            if ($rows !== []) {
                $target->transBegin();
                try {
                    $target->table($table)->insertBatch($rows, null, self::BATCH_SIZE);
                    if ($target->transStatus() === false) {
                        throw new \RuntimeException('Insert batch failed for ' . $table . '.');
                    }
                    $target->transCommit();
                } catch (Throwable $exception) {
                    $target->transRollback();
                    throw $exception;
                }
                $copied += count($rows);
                $offset += count($rows);
            }
        } while (count($rows) === self::BATCH_SIZE);

        $ledger->where('source_table', $table)->update([
            'status' => 'complete', 'row_count' => $copied, 'completed_at' => date('Y-m-d H:i:s'), 'error_message' => null,
        ]);
    }

    private function createTargetTableFromSource(BaseConnection $source, BaseConnection $target, string $table): void
    {
        $createResult = $source->query('SHOW CREATE TABLE ' . $source->protectIdentifiers($table))->getRowArray();
        if ($createResult === null) {
            throw new \RuntimeException('Could not read source table definition for ' . $table . '.');
        }
        $createSql = array_values($createResult)[1] ?? null;
        if (! is_string($createSql) || ! str_starts_with($createSql, 'CREATE TABLE')) {
            throw new \RuntimeException('The source did not return a table definition for ' . $table . '.');
        }
        $target->query($createSql);
    }

    private function databaseName(BaseConnection $connection): string
    {
        $row = $connection->query('SELECT DATABASE() AS database_name')->getRowArray();
        return (string) ($row['database_name'] ?? '');
    }

    private function allowLegacyZeroDates(BaseConnection $target): string
    {
        $row = $target->query('SELECT @@SESSION.sql_mode AS sql_mode')->getRowArray();
        $original = (string) ($row['sql_mode'] ?? '');
        $modes = array_filter(array_map('trim', explode(',', $original)));
        $modes = array_values(array_diff($modes, [
            'STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE',
        ]));
        $target->query('SET SESSION sql_mode = ' . $target->escape(implode(',', $modes)));

        return $original;
    }
}
