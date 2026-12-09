<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;
use DateTimeImmutable;
use RuntimeException;

class NoticeToProceedModel extends Model
{
    protected $table            = 'notice_to_proceeds';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $allowedFields = [
        'ntp_no',
        'ntp_date',
        'po_id',
        'supplier_id',
        'contract_duration_days',
        'issued_by_hope_name',
        'conformed_by_name',
        'supplier_receipt_date',
        'expected_completion_date',
        'ntp_file',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'ntp_date'               => 'required|valid_date',
        'po_id'                  => 'required|is_natural_no_zero',
        'supplier_id'            => 'required|is_natural_no_zero',
        'contract_duration_days' => 'required|is_natural_no_zero',
    ];

    public function generateNtpNumber(int $fiscalYear, int $officeId): string
    {
        $office = $this->db->table('offices')->where('id', $officeId)->get()->getRowArray();
        $code = strtoupper(trim((string) ($office['office_code'] ?? '')));
        if ($code === '') {
            $code = 'LGU';
        }

        $prefix = sprintf('NTP-%d-%s-', $fiscalYear, $code);
        $count = $this->like('ntp_no', $prefix, 'after')->countAllResults();

        $seq = $count + 1;
        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $exists = $this->where('ntp_no', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public static function computeExpectedCompletionDate(string $receiptDate, int $durationDays): string
    {
        $date = new DateTimeImmutable($receiptDate);
        return $date->modify('+' . max(1, $durationDays) . ' days')->format('Y-m-d');
    }

    /**
     * Issues a Notice to Proceed inside a transaction and updates purchase_orders.status = 'ntp_issued'.
     *
     * @param array<string, mixed> $data
     */
    public function issueNtp(array $data): int
    {
        $poId = (int) ($data['po_id'] ?? 0);
        $po   = $this->db->table('purchase_orders')
            ->where('id', $poId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($po === null) {
            throw new RuntimeException('Linked Purchase Order does not exist.');
        }

        if (! in_array((string) $po['status'], ['approved', 'conformed'], true)) {
            throw new RuntimeException('Notice to Proceed can only be issued for an Approved or Conformed Purchase Order.');
        }

        if ($this->where('po_id', $poId)->countAllResults() > 0) {
            throw new RuntimeException('A Notice to Proceed already exists for this Purchase Order.');
        }

        $pr = $this->db->table('purchase_requests')->where('id', (int) $po['pr_id'])->get()->getRowArray();
        $fiscalYear = (int) ($pr['fiscal_year'] ?? date('Y'));
        $durationDays = max(1, (int) ($data['contract_duration_days'] ?? 15));

        $payload = [
            'ntp_no'                 => $this->generateNtpNumber($fiscalYear, (int) $po['office_id']),
            'ntp_date'               => (string) $data['ntp_date'],
            'po_id'                  => $poId,
            'supplier_id'            => (int) $po['supplier_id'],
            'contract_duration_days' => $durationDays,
            'issued_by_hope_name'    => trim((string) ($data['issued_by_hope_name'] ?? '')),
            'conformed_by_name'      => trim((string) ($data['conformed_by_name'] ?? '')) ?: null,
            'supplier_receipt_date'  => ! empty($data['supplier_receipt_date']) ? (string) $data['supplier_receipt_date'] : null,
            'ntp_file'               => $data['ntp_file'] ?? null,
        ];

        if ($payload['supplier_receipt_date'] !== null) {
            $payload['expected_completion_date'] = self::computeExpectedCompletionDate(
                $payload['supplier_receipt_date'],
                $durationDays
            );
        }

        $this->db->transStart();

        $insertedId = $this->insert($payload, true);
        if ($insertedId === false) {
            $this->db->transRollback();
            throw new RuntimeException(implode(' ', $this->errors()) ?: 'Failed to issue Notice to Proceed.');
        }

        $this->db->table('purchase_orders')
            ->where('id', $poId)
            ->update(['status' => 'ntp_issued', 'updated_at' => date('Y-m-d H:i:s')]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new RuntimeException('Database transaction failed while issuing Notice to Proceed.');
        }

        return (int) $insertedId;
    }

    /**
     * Logs supplier receipt on an existing NTP, auto-computes expected_completion_date,
     * and ensures purchase_orders.status = 'ntp_issued'.
     */
    public function logSupplierReceipt(int $ntpId, string $conformedByName, string $receiptDate, ?string $ntpFile = null): void
    {
        $ntp = $this->find($ntpId);
        if ($ntp === null) {
            throw new RuntimeException('Notice to Proceed not found.');
        }

        $expectedCompletion = self::computeExpectedCompletionDate($receiptDate, (int) $ntp['contract_duration_days']);

        $updateData = [
            'conformed_by_name'        => trim($conformedByName),
            'supplier_receipt_date'    => $receiptDate,
            'expected_completion_date' => $expectedCompletion,
        ];
        if ($ntpFile !== null && $ntpFile !== '') {
            $updateData['ntp_file'] = $ntpFile;
        }

        $this->db->transStart();

        $this->update($ntpId, $updateData);
        $this->db->table('purchase_orders')
            ->where('id', (int) $ntp['po_id'])
            ->update(['status' => 'ntp_issued', 'updated_at' => date('Y-m-d H:i:s')]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new RuntimeException('Failed to log supplier receipt on Notice to Proceed.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithDetails(int $id): ?array
    {
        $row = $this->db->table($this->table . ' ntp')
            ->select('ntp.*, po.po_no, po.po_date, po.total_amount, po.amount_in_words, po.place_of_delivery, po.delivery_term, po.payment_term, po.procurement_mode, po.status AS po_status, noa.noa_no, pr.pr_no, pr.purpose, o.office_name, o.office_code, s.supplier_name, s.trade_name, s.address AS supplier_address, s.contact_person, s.contact_designation, s.contact_no, s.email')
            ->join('purchase_orders po', 'po.id = ntp.po_id', 'left')
            ->join('notice_of_awards noa', 'noa.id = po.noa_id', 'left')
            ->join('purchase_requests pr', 'pr.id = po.pr_id', 'left')
            ->join('offices o', 'o.id = po.office_id', 'left')
            ->join('suppliers s', 's.id = ntp.supplier_id', 'left')
            ->where('ntp.id', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getFilteredList(array $filters = []): array
    {
        $builder = $this->db->table($this->table . ' ntp')
            ->select('ntp.*, po.po_no, po.total_amount, po.status AS po_status, o.office_code, o.office_name, s.supplier_name')
            ->join('purchase_orders po', 'po.id = ntp.po_id', 'left')
            ->join('offices o', 'o.id = po.office_id', 'left')
            ->join('suppliers s', 's.id = ntp.supplier_id', 'left');

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('ntp.ntp_no', $term)
                ->orLike('po.po_no', $term)
                ->orLike('s.supplier_name', $term)
                ->groupEnd();
        }

        return $builder->orderBy('ntp.id', 'DESC')->get()->getResultArray();
    }
}
