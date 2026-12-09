<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;
use RuntimeException;

class NoticeOfAwardModel extends Model
{
    protected $table            = 'notice_of_awards';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $allowedFields = [
        'noa_no',
        'noa_date',
        'pr_id',
        'supplier_id',
        'bac_resolution_no',
        'bac_resolution_date',
        'procurement_mode',
        'philgeps_ref_no',
        'contract_amount',
        'performance_security_required',
        'performance_security_form',
        'performance_security_ref',
        'performance_security_amount',
        'status',
        'issued_by_hope_name',
        'conformed_by_name',
        'conformed_date',
        'noa_file',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'noa_date'                      => 'required|valid_date',
        'pr_id'                         => 'required|is_natural_no_zero',
        'supplier_id'                   => 'required|is_natural_no_zero',
        'bac_resolution_no'             => 'required|max_length[80]',
        'bac_resolution_date'           => 'required|valid_date',
        'procurement_mode'              => 'required|max_length[120]',
        'philgeps_ref_no'               => 'permit_empty|max_length[80]',
        'contract_amount'               => 'required|decimal|greater_than[0]',
        'performance_security_required' => 'permit_empty|in_list[0,1]',
        'status'                        => 'permit_empty|in_list[issued,conformed,po_created,cancelled]',
    ];

    /**
     * Generates a unique NOA number: e.g. NOA-2026-MTO-0001.
     */
    public function generateNoaNumber(int $fiscalYear, int $officeId): string
    {
        $office = $this->db->table('offices')->where('id', $officeId)->get()->getRowArray();
        $code = strtoupper(trim((string) ($office['office_code'] ?? '')));
        if ($code === '') {
            $code = 'LGU';
        }

        $prefix = sprintf('NOA-%d-%s-', $fiscalYear, $code);
        $count = $this->like('noa_no', $prefix, 'after')->countAllResults();

        $seq = $count + 1;
        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $exists = $this->where('noa_no', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Validates statutory NGPA guards before issuing or updating a Notice of Award.
     *
     * @param array<string, mixed> $data
     */
    public function validateStatutoryGuards(array $data, ?int $ignoreNoaId = null): void
    {
        $prId         = (int) ($data['pr_id'] ?? 0);
        $supplierId   = (int) ($data['supplier_id'] ?? 0);
        $contractAmt  = round((float) ($data['contract_amount'] ?? 0), 2);

        $pr = $this->db->table('purchase_requests')
            ->where('id', $prId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($pr === null) {
            throw new RuntimeException('Selected Purchase Request does not exist.');
        }

        if ((string) $pr['status'] !== 'approved') {
            throw new RuntimeException('Notice of Award can only be issued for an Approved Purchase Request.');
        }

        $existingBuilder = $this->db->table($this->table)
            ->where('pr_id', $prId)
            ->where('status !=', 'cancelled');
        if ($ignoreNoaId !== null) {
            $existingBuilder->where('id !=', $ignoreNoaId);
        }
        if ($existingBuilder->countAllResults() > 0) {
            throw new RuntimeException('An active Notice of Award already exists for this Purchase Request.');
        }

        $supplier = $this->db->table('suppliers')->where('id', $supplierId)->get()->getRowArray();
        if ($supplier === null) {
            throw new RuntimeException('Selected Supplier does not exist.');
        }

        if ((int) ($supplier['is_blacklisted'] ?? 0) === 1) {
            throw new RuntimeException('Cannot award contract to a blacklisted supplier.');
        }

        if (trim((string) ($supplier['philgeps_reg_no'] ?? '')) === '') {
            throw new RuntimeException('Supplier must have a valid PhilGEPS Registration Number before award.');
        }

        $abcTotal = round((float) ($pr['total_estimated_cost'] ?? 0), 2);
        if ($contractAmt <= 0) {
            throw new RuntimeException('Contract amount must be greater than zero.');
        }
        if ($contractAmt > $abcTotal) {
            throw new RuntimeException(
                sprintf(
                    'Contract amount (PhP %s) cannot exceed the PR Approved Budget for the Contract (PhP %s).',
                    number_format($contractAmt, 2),
                    number_format($abcTotal, 2)
                )
            );
        }
    }

    /**
     * Saves a Notice of Award after enforcing statutory guards.
     *
     * @param array<string, mixed> $data
     */
    public function saveAward(array $data, ?int $noaId = null): int
    {
        $this->validateStatutoryGuards($data, $noaId);

        $pr = $this->db->table('purchase_requests')->where('id', (int) $data['pr_id'])->get()->getRowArray();

        $this->db->transStart();

        if ($noaId === null) {
            $data['noa_no'] = $this->generateNoaNumber((int) $pr['fiscal_year'], (int) $pr['office_id']);
            $data['status'] = $data['status'] ?? 'issued';
            $insertedId = $this->insert($data, true);
            if ($insertedId === false) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors()) ?: 'Failed to create Notice of Award.');
            }
            $resultId = (int) $insertedId;
        } else {
            if (! $this->update($noaId, $data)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors()) ?: 'Failed to update Notice of Award.');
            }
            $resultId = $noaId;
        }

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new RuntimeException('Database transaction failed while saving Notice of Award.');
        }

        return $resultId;
    }

    /**
     * Logs supplier conforme and optional performance security details.
     *
     * @param array<string, mixed> $perfSecData
     */
    public function logConforme(int $noaId, string $conformedByName, string $conformedDate, array $perfSecData = []): void
    {
        $noa = $this->find($noaId);
        if ($noa === null) {
            throw new RuntimeException('Notice of Award not found.');
        }
        if ((string) $noa['status'] !== 'issued') {
            throw new RuntimeException('Only an Issued Notice of Award can be conformed.');
        }

        $updateData = [
            'status'            => 'conformed',
            'conformed_by_name' => trim($conformedByName),
            'conformed_date'    => $conformedDate,
        ];

        if ((int) ($noa['performance_security_required'] ?? 0) === 1) {
            $ref = trim((string) ($perfSecData['performance_security_ref'] ?? $noa['performance_security_ref'] ?? ''));
            $amt = (float) ($perfSecData['performance_security_amount'] ?? $noa['performance_security_amount'] ?? 0);
            $form = trim((string) ($perfSecData['performance_security_form'] ?? $noa['performance_security_form'] ?? ''));

            if ($ref === '' || $amt <= 0) {
                throw new RuntimeException('Performance Security Reference and Amount are required when Performance Security is required.');
            }

            $updateData['performance_security_form']   = $form;
            $updateData['performance_security_ref']    = $ref;
            $updateData['performance_security_amount'] = round($amt, 2);
        }

        $this->db->transStart();
        $this->update($noaId, $updateData);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Failed to log Notice of Award conforme.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithDetails(int $id): ?array
    {
        $row = $this->db->table($this->table . ' n')
            ->select('n.*, pr.pr_no, pr.pr_date, pr.fiscal_year, pr.purpose, pr.total_estimated_cost, pr.obr_no, pr.office_id, o.office_name, o.office_code, s.supplier_name, s.trade_name, s.philgeps_reg_no, s.philgeps_membership_type, s.tin, s.address AS supplier_address, s.contact_person, s.contact_designation, s.contact_no, s.email')
            ->join('purchase_requests pr', 'pr.id = n.pr_id', 'left')
            ->join('offices o', 'o.id = pr.office_id', 'left')
            ->join('suppliers s', 's.id = n.supplier_id', 'left')
            ->where('n.id', $id)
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
        $builder = $this->db->table($this->table . ' n')
            ->select('n.*, pr.pr_no, pr.fiscal_year, o.office_code, o.office_name, s.supplier_name, s.philgeps_reg_no')
            ->join('purchase_requests pr', 'pr.id = n.pr_id', 'left')
            ->join('offices o', 'o.id = pr.office_id', 'left')
            ->join('suppliers s', 's.id = n.supplier_id', 'left');

        if (! empty($filters['status'])) {
            $builder->where('n.status', (string) $filters['status']);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('n.noa_no', $term)
                ->orLike('pr.pr_no', $term)
                ->orLike('s.supplier_name', $term)
                ->groupEnd();
        }

        return $builder->orderBy('n.id', 'DESC')->get()->getResultArray();
    }
}
