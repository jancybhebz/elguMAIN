<?php

namespace App\Models\Procurement;

use App\Filters\RoleFilter;
use CodeIgniter\Model;
use RuntimeException;

class PurchaseRequestModel extends Model
{
    protected $table            = 'purchase_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'pr_no',
        'pr_date',
        'fiscal_year',
        'office_id',
        'section',
        'ppmp_id',
        'sai_no',
        'sai_date',
        'obr_no',
        'source_of_funds',
        'purpose',
        'total_estimated_cost',
        'status',
        'requested_by_name',
        'requested_by_designation',
        'requested_date',
        'budget_certified_by',
        'budget_certified_date',
        'cash_verified_by',
        'cash_verified_date',
        'approved_by_name',
        'approved_date',
        'remarks',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'pr_date'         => 'required|valid_date',
        'fiscal_year'     => 'required|integer|greater_than_equal_to[2024]|less_than_equal_to[2100]',
        'office_id'       => 'required|is_natural_no_zero',
        'ppmp_id'         => 'required|is_natural_no_zero',
        'source_of_funds' => 'required|max_length[150]',
        'purpose'         => 'required|string',
        'status'          => 'permit_empty|in_list[draft,submitted,budget_certified,cash_verified,approved,returned,cancelled,po_issued]',
    ];

    /**
     * Generates a unique PR number: e.g. PR-2026-MTO-0001.
     */
    public function generatePrNumber(int $fiscalYear, int $officeId): string
    {
        $office = $this->db->table('offices')->where('id', $officeId)->get()->getRowArray();
        $code = strtoupper(trim((string) ($office['office_code'] ?? '')));
        if ($code === '') {
            $words = preg_split('/\s+/', trim((string) ($office['office_name'] ?? 'OFF'))) ?: ['OFF'];
            $code = '';
            foreach ($words as $word) {
                if (strlen($word) > 2 || count($words) <= 2) {
                    $code .= strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $word) ?? '', 0, 1));
                }
            }
            $code = $code !== '' ? substr($code, 0, 8) : ('OFF' . $officeId);
        }

        $prefix = sprintf('PR-%d-%s-', $fiscalYear, $code);
        $count = $this->withDeleted(true)
            ->like('pr_no', $prefix, 'after')
            ->countAllResults();

        $seq = $count + 1;
        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $exists = $this->withDeleted(true)
                ->where('pr_no', $candidate)
                ->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Validates linked PPMP status and per-item remaining PPMP balance, computes
     * total_estimated_cost, and saves the PR header and items inside a transaction.
     *
     * @param array<string, mixed>       $headerData
     * @param list<array<string, mixed>> $itemsData
     *
     * @return int|bool
     */
    public function saveWithItems(array $headerData, array $itemsData, ?int $prId = null): int|bool
    {
        if ($itemsData === []) {
            throw new RuntimeException('At least one Purchase Request line item is required.');
        }

        $ppmpId = (int) ($headerData['ppmp_id'] ?? 0);
        if ($ppmpId <= 0) {
            throw new RuntimeException('A linked PPMP is required.');
        }

        $ppmp = $this->db->table('ppmps')->where('id', $ppmpId)->get()->getRowArray();
        if ($ppmp === null) {
            throw new RuntimeException('Selected PPMP record does not exist.');
        }
        if (! in_array((string) $ppmp['status'], ['approved', 'consolidated'], true)) {
            throw new RuntimeException('Purchase Requests can only reference an Approved or Consolidated PPMP.');
        }

        $itemModel = new PurchaseRequestItemModel();
        $ppmpItemRows = $this->db->table('ppmp_items')
            ->where('ppmp_id', $ppmpId)
            ->get()
            ->getResultArray();

        $validPpmpItems = [];
        foreach ($ppmpItemRows as $row) {
            $validPpmpItems[(int) $row['id']] = $row;
        }

        $requestedByPpmpItem = [];
        $preparedItems = [];
        $totalEstimatedCost = 0.0;

        foreach ($itemsData as $index => $item) {
            $ppmpItemId = (int) ($item['ppmp_item_id'] ?? 0);
            if (! isset($validPpmpItems[$ppmpItemId])) {
                throw new RuntimeException('Line item #' . ($index + 1) . ' does not belong to the selected PPMP.');
            }

            $quantity = round((float) ($item['quantity'] ?? 0), 2);
            $unitCost = round((float) ($item['unit_cost'] ?? 0), 2);
            if ($quantity <= 0 || $unitCost <= 0) {
                throw new RuntimeException('Line item #' . ($index + 1) . ' must have a quantity and unit cost greater than zero.');
            }

            $lineTotal = round($quantity * $unitCost, 2);
            $requestedByPpmpItem[$ppmpItemId] = ($requestedByPpmpItem[$ppmpItemId] ?? 0.0) + $lineTotal;

            $remainingBalance = $itemModel->getRemainingPpmpItemBalance($ppmpItemId, $prId);
            if ($requestedByPpmpItem[$ppmpItemId] - $remainingBalance > 0.009) {
                $desc = (string) ($validPpmpItems[$ppmpItemId]['project_description'] ?? ('PPMP Item #' . $ppmpItemId));
                throw new RuntimeException(sprintf(
                    'Line item "%s" exceeds remaining PPMP ABC balance (Requested: ₱%s, Remaining: ₱%s).',
                    mb_substr($desc, 0, 60),
                    number_format($requestedByPpmpItem[$ppmpItemId], 2),
                    number_format($remainingBalance, 2)
                ));
            }

            $totalEstimatedCost += $lineTotal;
            $preparedItems[] = [
                'ppmp_item_id'      => $ppmpItemId,
                'stock_property_no' => trim((string) ($item['stock_property_no'] ?? '')) ?: null,
                'unit'              => trim((string) ($item['unit'] ?? '')),
                'item_description'  => trim((string) ($item['item_description'] ?? '')),
                'quantity'          => number_format($quantity, 2, '.', ''),
                'unit_cost'         => number_format($unitCost, 2, '.', ''),
                'total_cost'        => number_format($lineTotal, 2, '.', ''),
            ];
        }

        $headerData['total_estimated_cost'] = number_format($totalEstimatedCost, 2, '.', '');

        $this->db->transStart();

        if ($prId === null) {
            if (empty($headerData['pr_no'])) {
                $headerData['pr_no'] = $this->generatePrNumber(
                    (int) $headerData['fiscal_year'],
                    (int) $headerData['office_id']
                );
            }
            $headerData['status'] = $headerData['status'] ?? 'draft';

            if (! $this->insert($headerData)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors() ?: ['Failed to save Purchase Request header.']));
            }
            $prId = (int) $this->getInsertID();
        } else {
            if (! $this->update($prId, $headerData)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors() ?: ['Failed to update Purchase Request header.']));
            }
            $this->db->table('purchase_request_items')->where('pr_id', $prId)->delete();
        }

        foreach ($preparedItems as $preparedItem) {
            $preparedItem['pr_id'] = $prId;
            if (! $itemModel->insert($preparedItem)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $itemModel->errors() ?: ['Failed to save Purchase Request line item.']));
            }
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return false;
        }

        return $prId;
    }

    /**
     * Checks whether a PR can transition from its current status to $targetStatus
     * for the given normalized role slug.
     *
     * @param array<string, mixed> $pr
     *
     * @return array{allowed: bool, reason: string}
     */
    public function canTransitionTo(array $pr, string $targetStatus, string $userRole): array
    {
        $currentStatus = (string) ($pr['status'] ?? 'draft');
        $role = RoleFilter::normalizeRole($userRole);
        $isAdmin = $role === 'administrator';

        $allowedMap = [
            'submitted' => [
                'from'  => ['draft', 'returned'],
                'roles' => ['dept_head'],
                'label' => 'Department Head',
            ],
            'budget_certified' => [
                'from'  => ['submitted'],
                'roles' => ['budget_officer'],
                'label' => 'Budget Officer',
            ],
            'cash_verified' => [
                'from'  => ['budget_certified'],
                'roles' => ['treasurer'],
                'label' => 'Treasurer',
            ],
            'approved' => [
                'from'  => ['cash_verified'],
                'roles' => ['hope'],
                'label' => 'HoPE',
            ],
            'returned' => [
                'from'  => ['submitted', 'budget_certified', 'cash_verified'],
                'roles' => ['budget_officer', 'treasurer', 'hope'],
                'label' => 'Budget Officer, Treasurer, or HoPE',
            ],
            'cancelled' => [
                'from'  => ['draft', 'returned'],
                'roles' => ['dept_head', 'end_user'],
                'label' => 'End-User or Department Head',
            ],
        ];

        if (! isset($allowedMap[$targetStatus])) {
            return [
                'allowed' => false,
                'reason'  => 'Unsupported target status "' . $targetStatus . '".',
            ];
        }

        $rule = $allowedMap[$targetStatus];
        if (! in_array($currentStatus, $rule['from'], true)) {
            return [
                'allowed' => false,
                'reason'  => sprintf(
                    'Cannot transition from "%s" to "%s".',
                    str_replace('_', ' ', $currentStatus),
                    str_replace('_', ' ', $targetStatus)
                ),
            ];
        }

        if (! $isAdmin && ! in_array($role, $rule['roles'], true)) {
            return [
                'allowed' => false,
                'reason'  => sprintf(
                    'Only %s can transition a Purchase Request to "%s".',
                    $rule['label'],
                    str_replace('_', ' ', $targetStatus)
                ),
            ];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Returns filtered Purchase Request rows joined with office and PPMP metadata.
     *
     * @param array<string, mixed> $filters
     *
     * @return list<array<string, mixed>>
     */
    public function getFilteredList(array $filters = []): array
    {
        $builder = $this->db->table('purchase_requests pr')
            ->select('pr.*, o.office_name, o.office_code, p.ppmp_no')
            ->join('offices o', 'o.id = pr.office_id', 'left')
            ->join('ppmps p', 'p.id = pr.ppmp_id', 'left')
            ->where('pr.deleted_at IS NULL', null, false);

        if (! empty($filters['fiscal_year'])) {
            $builder->where('pr.fiscal_year', (int) $filters['fiscal_year']);
        }
        if (! empty($filters['office_id'])) {
            $builder->where('pr.office_id', (int) $filters['office_id']);
        }
        if (! empty($filters['ppmp_no'])) {
            $builder->like('p.ppmp_no', trim((string) $filters['ppmp_no']));
        }
        if (! empty($filters['status'])) {
            $builder->where('pr.status', (string) $filters['status']);
        }

        return $builder->orderBy('pr.pr_date', 'DESC')
            ->orderBy('pr.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Finds a Purchase Request with office, PPMP details, and line items.
     *
     * @return array<string, mixed>|null
     */
    public function findWithDetails(int $id): ?array
    {
        $pr = $this->db->table('purchase_requests pr')
            ->select('pr.*, o.office_name, o.office_code, o.department_head_name, p.ppmp_no, p.plan_type, p.fiscal_year AS ppmp_fiscal_year, p.status AS ppmp_status')
            ->join('offices o', 'o.id = pr.office_id', 'left')
            ->join('ppmps p', 'p.id = pr.ppmp_id', 'left')
            ->where('pr.id', $id)
            ->where('pr.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($pr === null) {
            return null;
        }

        $itemModel = new PurchaseRequestItemModel();
        $pr['items'] = $itemModel->getByPrId($id);

        return $pr;
    }
}
