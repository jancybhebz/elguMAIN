<?php

namespace App\Services\Tdms;

use CodeIgniter\Database\BaseConnection;

class NumberSequenceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Generate the next TXN-YYYY-DEPT-000000 or DOC-YYYY-DEPT-000000 number atomically.
     */
    public function nextNumber(string $type, ?int $officeId = null, ?int $year = null): string
    {
        $type = strtolower($type) === 'doc' ? 'doc' : 'txn';
        $year ??= (int) date('Y');
        $prefixTag = $type === 'doc' ? 'DOC' : 'TXN';
        $deptAbbr = 'GEN';
        $resolvedOfficeId = (int) ($officeId ?? 0);

        if ($resolvedOfficeId > 0) {
            $office = $this->db->table('offices')->where('id', $resolvedOfficeId)->get()->getRowArray();
            if ($office !== null) {
                $abbr = strtoupper(trim((string) ($office['department_abbreviation'] ?? '')));
                if ($abbr !== '') {
                    $deptAbbr = $abbr;
                }
            } else {
                $resolvedOfficeId = 0;
            }
        }

        if ($resolvedOfficeId === 0) {
            $firstOffice = $this->db->table('offices')->orderBy('id', 'ASC')->get()->getRowArray();
            $resolvedOfficeId = (int) ($firstOffice['id'] ?? 1);
        }

        $this->db->transBegin();
        try {
            $row = $this->db->query(
                'SELECT id, last_number FROM office_sequences WHERE office_id = ? AND sequence_type = ? AND seq_year = ? FOR UPDATE',
                [$resolvedOfficeId, $type, $year]
            )->getRowArray();

            $now = gmdate('Y-m-d H:i:s');
            if ($row === null) {
                $next = 1;
                $this->db->table('office_sequences')->insert([
                    'office_id'     => $resolvedOfficeId,
                    'sequence_type' => $type,
                    'seq_year'      => $year,
                    'last_number'   => $next,
                    'updated_at'    => $now,
                ]);
            } else {
                $next = ((int) $row['last_number']) + 1;
                $this->db->table('office_sequences')->where('id', $row['id'])->update([
                    'last_number' => $next,
                    'updated_at'  => $now,
                ]);
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $next = (int) (microtime(true) * 100) % 999999;
        }

        return sprintf('%s-%04d-%s-%06d', $prefixTag, $year, $deptAbbr, $next);
    }
}
