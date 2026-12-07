<?php

namespace App\Libraries\Legislative;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class DocketGenerator
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Atomically generate the next docket number (ORD-YYYY-XXX or RES-YYYY-XXX)
     * using row-level locking (SELECT ... FOR UPDATE).
     */
    public function nextDocketNo(string $type, ?int $year = null): string
    {
        $year   = $year ?? (int) date('Y');
        $prefix = $type === 'Ordinance' ? 'ORD' : 'RES';
        $pattern = sprintf('%s-%d-%%', $prefix, $year);

        $row = $this->db->query(
            'SELECT docket_no FROM leg_measures WHERE docket_no LIKE ? ORDER BY docket_no DESC LIMIT 1 FOR UPDATE',
            [$pattern]
        )->getRowArray();

        $nextSeq = 1;
        if ($row && ! empty($row['docket_no'])) {
            $parts = explode('-', (string) $row['docket_no']);
            $last  = (int) end($parts);
            $nextSeq = $last + 1;
        }

        return sprintf('%s-%d-%03d', $prefix, $year, $nextSeq);
    }

    /**
     * Atomically generate the next enacted number (MO-YYYY-XXX or SB-RES-YYYY-XXX).
     */
    public function nextEnactedNo(string $type, ?int $year = null): string
    {
        $year   = $year ?? (int) date('Y');
        $prefix = $type === 'Ordinance' ? 'MO' : 'SB-RES';
        $pattern = sprintf('%s-%d-%%', $prefix, $year);

        $row = $this->db->query(
            'SELECT enacted_no FROM leg_measures WHERE enacted_no LIKE ? ORDER BY enacted_no DESC LIMIT 1 FOR UPDATE',
            [$pattern]
        )->getRowArray();

        $nextSeq = 1;
        if ($row && ! empty($row['enacted_no'])) {
            $parts = explode('-', (string) $row['enacted_no']);
            $last  = (int) end($parts);
            $nextSeq = $last + 1;
        }

        return sprintf('%s-%d-%03d', $prefix, $year, $nextSeq);
    }

    /**
     * Atomically generate the next committee report number (CR-{CODE}-YYYY-XXX).
     */
    public function nextCommitteeReportNo(string $committeeCode, ?int $year = null): string
    {
        $year    = $year ?? (int) date('Y');
        $code    = strtoupper(preg_replace('/[^A-Z0-9\-]/i', '', $committeeCode) ?: 'COM');
        $pattern = sprintf('CR-%s-%d-%%', $code, $year);

        $row = $this->db->query(
            'SELECT report_no FROM leg_committee_actions WHERE report_no LIKE ? ORDER BY report_no DESC LIMIT 1 FOR UPDATE',
            [$pattern]
        )->getRowArray();

        $nextSeq = 1;
        if ($row && ! empty($row['report_no'])) {
            $parts = explode('-', (string) $row['report_no']);
            $last  = (int) end($parts);
            $nextSeq = $last + 1;
        }

        return sprintf('CR-%s-%d-%03d', $code, $year, $nextSeq);
    }

    public function generateShortToken(int $length = 16): string
    {
        $bytes = random_bytes((int) ceil($length / 2));
        return substr(bin2hex($bytes), 0, $length);
    }

    /**
     * Compute HMAC-SHA256 verification hash for enacted measures or session minutes.
     *
     * @param array<string, mixed> $payload
     */
    public function computeVerificationHash(array $payload): string
    {
        $secret = (string) (config('Encryption')->key ?: env('encryption.key', 'paete-sb-ra7160-default-key'));
        if ($secret === '') {
            throw new RuntimeException('Encryption key is required for HMAC-SHA256 signing.');
        }

        ksort($payload);
        $canonical = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash_hmac('sha256', (string) $canonical, $secret);
    }
}
