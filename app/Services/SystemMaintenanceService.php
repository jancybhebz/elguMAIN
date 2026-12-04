<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Throwable;

class SystemMaintenanceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function getDiagnostics(): array
    {
        $dbVersion = '';
        $dbName = $this->db->getDatabase();
        $tableCount = 0;
        try {
            $row = $this->db->query('SELECT VERSION() AS v')->getRowArray();
            $dbVersion = (string) ($row['v'] ?? '');
            $tableCount = count($this->db->listTables());
        } catch (Throwable) {
            $dbVersion = 'Unavailable';
        }

        return [
            'php_version'     => PHP_VERSION,
            'ci_version'      => \CodeIgniter\CodeIgniter::CI_VERSION,
            'environment'     => ENVIRONMENT,
            'timezone'        => date_default_timezone_get(),
            'db_driver'       => $this->db->DBDriver,
            'db_name'         => $dbName,
            'db_version'      => $dbVersion,
            'table_count'     => $tableCount,
            'memory_limit'    => (string) ini_get('memory_limit'),
            'upload_max'      => (string) ini_get('upload_max_filesize'),
            'post_max'        => (string) ini_get('post_max_size'),
            'extensions'      => [
                'curl'     => extension_loaded('curl'),
                'fileinfo' => extension_loaded('fileinfo'),
                'gd'       => extension_loaded('gd'),
                'intl'     => extension_loaded('intl'),
                'mbstring' => extension_loaded('mbstring'),
                'mysqli'   => extension_loaded('mysqli'),
                'openssl'  => extension_loaded('openssl'),
                'xml'      => extension_loaded('xml'),
                'zip'      => extension_loaded('zip'),
            ],
            'storage_usage'   => $this->getStorageUsage(),
            'backups'         => $this->listBackups(),
        ];
    }

    public function getStorageUsage(): array
    {
        $dirs = [
            'tdms_archive' => WRITEPATH . 'tdms-archive',
            'uploads'      => WRITEPATH . 'uploads',
            'backups'      => WRITEPATH . 'backups',
            'logs'         => WRITEPATH . 'logs',
            'cache'        => WRITEPATH . 'cache',
            'session'      => WRITEPATH . 'session',
        ];
        $usage = [];
        foreach ($dirs as $key => $path) {
            $usage[$key] = $this->dirSize($path);
        }
        return $usage;
    }

    private function dirSize(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }
        $size = 0;
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        return $size;
    }

    public function listBackups(): array
    {
        $dir = WRITEPATH . 'backups';
        if (! is_dir($dir)) {
            return [];
        }
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        rsort($files);
        $list = [];
        foreach (array_slice($files, 0, 20) as $file) {
            $list[] = [
                'name' => basename($file),
                'size' => filesize($file) ?: 0,
                'date' => date('Y-m-d H:i:s', filemtime($file) ?: time()),
            ];
        }
        return $list;
    }

    public function createBackup(): string
    {
        $dir = WRITEPATH . 'backups';
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Backup directory could not be created.');
        }

        $filename = 'elgu_backup_' . date('Ymd_His') . '.sql';
        $path = $dir . DIRECTORY_SEPARATOR . $filename;
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open backup file for writing.');
        }

        fwrite($handle, "-- Municipal Government of Paete SQL Backup\n");
        fwrite($handle, '-- Generated: ' . gmdate('Y-m-d H:i:s') . " UTC\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($this->db->listTables() as $table) {
            $createRow = $this->db->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->getRowArray();
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql !== '') {
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");
            }
            $rows = $this->db->table($table)->get()->getResultArray();
            foreach ($rows as $row) {
                $cols = array_map(static fn (string $c): string => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
                $vals = array_map(fn ($v): string => $v === null ? 'NULL' : $this->db->escape($v), array_values($row));
                fwrite($handle, 'INSERT INTO `' . $table . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n");
            }
            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
        return $filename;
    }

    public function restoreBackup(string $filename): void
    {
        $safe = basename($filename);
        if (! preg_match('/\A[A-Za-z0-9._-]+\.sql\z/', $safe)) {
            throw new \InvalidArgumentException('Invalid backup filename.');
        }
        $path = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $safe;
        if (! is_file($path)) {
            throw new \RuntimeException('Backup file not found.');
        }
        $sql = file_get_contents($path);
        if ($sql === false || trim($sql) === '') {
            throw new \RuntimeException('Backup file is empty.');
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS=0');
        $statements = preg_split('/;\s*\R/', $sql) ?: [];
        foreach ($statements as $stmt) {
            $trimmed = trim($stmt);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $this->db->query($trimmed);
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS=1');
    }

    public function clearCache(): int
    {
        $dir = WRITEPATH . 'cache';
        if (! is_dir($dir)) {
            return 0;
        }
        $count = 0;
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file) && basename($file) !== 'index.html' && basename($file) !== '.htaccess') {
                if (@unlink($file)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    public function clearExpiredSessions(int $maxAgeSeconds = 7200): int
    {
        $dir = WRITEPATH . 'session';
        if (! is_dir($dir)) {
            return 0;
        }
        $count = 0;
        $cutoff = time() - $maxAgeSeconds;
        foreach (glob($dir . DIRECTORY_SEPARATOR . 'ci_session*') ?: [] as $file) {
            if (is_file($file) && (filemtime($file) ?: time()) < $cutoff) {
                if (@unlink($file)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    public function readRecentLogs(int $maxLines = 150): array
    {
        $dir = WRITEPATH . 'logs';
        if (! is_dir($dir)) {
            return [];
        }
        $files = glob($dir . DIRECTORY_SEPARATOR . 'log-*.log') ?: [];
        rsort($files);
        if ($files === []) {
            return [];
        }
        $latest = $files[0];
        $lines = @file($latest, FILE_IGNORE_NEW_LINES) ?: [];
        return [
            'file'  => basename($latest),
            'lines' => array_slice($lines, -$maxLines),
        ];
    }
}
