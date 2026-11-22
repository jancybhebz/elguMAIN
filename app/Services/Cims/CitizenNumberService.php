<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use RuntimeException;

class CitizenNumberService
{
    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function next(string $sequence, string $prefix): string
    {
        if (preg_match('/^[a-zA-Z0-9]{1,8}$/', $prefix) !== 1 || preg_match('/^[a-zA-Z0-9_-]{1,40}$/', $sequence) !== 1) {
            throw new RuntimeException('CIMS sequence configuration is invalid.');
        }
        $year = (int) Time::now('Asia/Manila')->format('Y');
        $this->db->transBegin();
        try {
            $this->db->table('cims_number_sequences')->ignore(true)->insert([
                'sequence_code' => $sequence,
                'scope_year' => $year,
                'next_number' => 1,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

            $sql = 'SELECT id, next_number FROM ' . $this->db->escapeIdentifiers($this->db->prefixTable('cims_number_sequences'))
                . ' WHERE sequence_code = ? AND scope_year = ?';
            if ($this->db->DBDriver === 'MySQLi') {
                $sql .= ' FOR UPDATE';
            }
            $row = $this->db->query($sql, [$sequence, $year])->getRowArray();
            if ($row === null) {
                throw new RuntimeException('Unable to reserve a CIMS reference number.');
            }

            $number = (int) $row['next_number'];
            if ($number > 999999) {
                throw new RuntimeException('The configured CIMS yearly sequence has reached its six-digit limit.');
            }
            $this->db->table('cims_number_sequences')->where('id', $row['id'])->update([
                'next_number' => $number + 1,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

            if (! $this->db->transStatus()) {
                throw new RuntimeException('Unable to reserve a CIMS reference number.');
            }
            $this->db->transCommit();

            return sprintf('%s-%04d-%06d', strtoupper($prefix), $year, $number);
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
