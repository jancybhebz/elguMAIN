<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;
use RuntimeException;

class PurchaseOrderModel extends Model
{
    protected $table            = 'purchase_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'po_no',
        'po_date',
        'noa_id',
        'pr_id',
        'supplier_id',
        'office_id',
        'procurement_mode',
        'place_of_delivery',
        'date_of_delivery',
        'delivery_term',
        'payment_term',
        'obr_no',
        'total_amount',
        'amount_in_words',
        'status',
        'accountant_certified_by',
        'accountant_certified_date',
        'approved_by_hope_name',
        'approved_date',
        'supplier_conforme_name',
        'supplier_conforme_date',
        'po_signed_file',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'po_date'           => 'required|valid_date',
        'noa_id'            => 'required|is_natural_no_zero',
        'pr_id'             => 'required|is_natural_no_zero',
        'supplier_id'       => 'required|is_natural_no_zero',
        'office_id'         => 'required|is_natural_no_zero',
        'procurement_mode'  => 'required|max_length[120]',
        'place_of_delivery' => 'required|max_length[255]',
        'delivery_term'     => 'required|max_length[150]',
        'payment_term'      => 'required|max_length[150]',
        'status'            => 'permit_empty|in_list[draft,funds_certified,approved,conformed,ntp_issued,partially_delivered,completed,cancelled]',
    ];

    /**
     * Generates a unique PO number: e.g. PO-2026-MTO-0001.
     */
    public function generatePoNumber(int $fiscalYear, int $officeId): string
    {
        $office = $this->db->table('offices')->where('id', $officeId)->get()->getRowArray();
        $code = strtoupper(trim((string) ($office['office_code'] ?? '')));
        if ($code === '') {
            $code = 'LGU';
        }

        $prefix = sprintf('PO-%d-%s-', $fiscalYear, $code);
        $count = $this->withDeleted(true)->like('po_no', $prefix, 'after')->countAllResults();

        $seq = $count + 1;
        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $exists = $this->withDeleted(true)->where('po_no', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Converts a numeric amount into Philippine Peso words.
     * Example: 45250.00 -> "Forty-Five Thousand Two Hundred Fifty Pesos Only"
     */
    public static function convertAmountToWords(float $amount): string
    {
        $amount   = round(max(0, $amount), 2);
        $pesos    = (int) floor($amount);
        $centavos = (int) round(($amount - $pesos) * 100);

        if ($centavos === 100) {
            $pesos++;
            $centavos = 0;
        }

        $pesoWords = self::numberToEnglishWords($pesos);
        $unitLabel = $pesos === 1 ? 'Peso' : 'Pesos';

        if ($centavos > 0) {
            $centavoWords = self::numberToEnglishWords($centavos);
            $centLabel    = $centavos === 1 ? 'Centavo' : 'Centavos';
            return sprintf('%s %s and %s %s Only', $pesoWords, $unitLabel, $centavoWords, $centLabel);
        }

        return sprintf('%s %s Only', $pesoWords, $unitLabel);
    }

    private static function numberToEnglishWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
        ];
        $scales = ['', 'Thousand', 'Million', 'Billion', 'Trillion'];

        $parts = [];
        $scaleIdx = 0;

        while ($number > 0) {
            $chunk = $number % 1000;
            if ($chunk > 0) {
                $chunkWords = [];
                $hundreds   = intdiv($chunk, 100);
                $remainder  = $chunk % 100;

                if ($hundreds > 0) {
                    $chunkWords[] = $ones[$hundreds] . ' Hundred';
                }

                if ($remainder > 0) {
                    if ($remainder < 20) {
                        $chunkWords[] = $ones[$remainder];
                    } else {
                        $tenDigit  = intdiv($remainder, 10);
                        $oneDigit  = $remainder % 10;
                        $chunkWords[] = $oneDigit > 0
                            ? ($tens[$tenDigit] . '-' . $ones[$oneDigit])
                            : $tens[$tenDigit];
                    }
                }

                $scaleWord = $scales[$scaleIdx] ?? '';
                if ($scaleWord !== '') {
                    $chunkWords[] = $scaleWord;
                }

                array_unshift($parts, implode(' ', $chunkWords));
            }

            $number = intdiv($number, 1000);
            $scaleIdx++;
        }

        return implode(' ', $parts);
    }

    /**
     * Validates statutory guards, saves PO header + items inside a transaction,
     * and updates notice_of_awards.status = 'po_created'.
     *
     * @param array<string, mixed>       $headerData
     * @param list<array<string, mixed>> $itemsData
     */
    public function saveWithItems(array $headerData, array $itemsData, ?int $poId = null): int
    {
        if ($itemsData === []) {
            throw new RuntimeException('At least one Purchase Order line item is required.');
        }

        $noaId = (int) ($headerData['noa_id'] ?? 0);
        $noa   = $this->db->table('notice_of_awards')->where('id', $noaId)->get()->getRowArray();
        if ($noa === null) {
            throw new RuntimeException('Linked Notice of Award does not exist.');
        }

        if ($poId === null && (string) $noa['status'] !== 'conformed') {
            throw new RuntimeException('Purchase Order can only be created from a Conformed Notice of Award.');
        }

        if ((int) ($noa['performance_security_required'] ?? 0) === 1) {
            if (trim((string) ($noa['performance_security_ref'] ?? '')) === '' || (float) ($noa['performance_security_amount'] ?? 0) <= 0) {
                throw new RuntimeException('NOA requires Performance Security reference and amount before a PO can be created.');
            }
        }

        $pr = $this->db->table('purchase_requests')->where('id', (int) $noa['pr_id'])->get()->getRowArray();
        if ($pr === null) {
            throw new RuntimeException('Linked Purchase Request does not exist.');
        }

        $prItemsRows = $this->db->table('purchase_request_items')
            ->where('pr_id', (int) $pr['id'])
            ->get()
            ->getResultArray();
        $validPrItems = [];
        foreach ($prItemsRows as $row) {
            $validPrItems[(int) $row['id']] = $row;
        }

        $preparedItems = [];
        $totalAmount   = 0.0;

        foreach ($itemsData as $index => $item) {
            $prItemId = (int) ($item['pr_item_id'] ?? 0);
            if (! isset($validPrItems[$prItemId])) {
                throw new RuntimeException('Line item #' . ($index + 1) . ' does not belong to the linked Purchase Request.');
            }

            $prItem   = $validPrItems[$prItemId];
            $qty      = round((float) ($item['quantity'] ?? 0), 2);
            $unitCost = round((float) ($item['unit_cost'] ?? 0), 2);
            $prUnitCost = round((float) $prItem['unit_cost'], 2);
            $prQty      = round((float) $prItem['quantity'], 2);

            if ($qty <= 0 || $unitCost <= 0) {
                throw new RuntimeException('Line item #' . ($index + 1) . ' must have quantity and unit cost greater than zero.');
            }

            if ($qty > $prQty) {
                throw new RuntimeException('Line item #' . ($index + 1) . ' quantity cannot exceed the PR quantity (' . number_format($prQty, 2) . ').');
            }

            if ($unitCost > $prUnitCost) {
                throw new RuntimeException('Line item #' . ($index + 1) . ' winning bid unit cost cannot exceed the PR ABC unit cost (PhP ' . number_format($prUnitCost, 2) . ').');
            }

            $lineTotal    = round($qty * $unitCost, 2);
            $totalAmount += $lineTotal;

            $preparedItems[] = [
                'pr_item_id'         => $prItemId,
                'stock_property_no'  => $item['stock_property_no'] ?? $prItem['stock_property_no'],
                'unit'               => (string) ($item['unit'] ?? $prItem['unit']),
                'item_description'   => (string) ($item['item_description'] ?? $prItem['item_description']),
                'quantity'           => $qty,
                'unit_cost'          => $unitCost,
                'total_cost'         => $lineTotal,
                'quantity_delivered' => 0.00,
            ];
        }

        $totalAmount = round($totalAmount, 2);
        $noaAmount   = round((float) ($noa['contract_amount'] ?? 0), 2);
        if ($totalAmount > $noaAmount) {
            throw new RuntimeException(
                sprintf(
                    'Purchase Order total (PhP %s) cannot exceed the NOA Contract Amount (PhP %s).',
                    number_format($totalAmount, 2),
                    number_format($noaAmount, 2)
                )
            );
        }

        $headerData['noa_id']           = $noaId;
        $headerData['pr_id']            = (int) $noa['pr_id'];
        $headerData['supplier_id']      = (int) $noa['supplier_id'];
        $headerData['office_id']        = (int) $pr['office_id'];
        $headerData['procurement_mode'] = (string) ($headerData['procurement_mode'] ?: $noa['procurement_mode']);
        $headerData['obr_no']           = $headerData['obr_no'] ?? ($pr['obr_no'] ?? null);
        $headerData['total_amount']     = $totalAmount;
        $headerData['amount_in_words']  = self::convertAmountToWords($totalAmount);

        $itemModel = new PurchaseOrderItemModel();

        $this->db->transStart();

        if ($poId === null) {
            $headerData['po_no']  = $this->generatePoNumber((int) $pr['fiscal_year'], (int) $pr['office_id']);
            $headerData['status'] = 'draft';
            $inserted = $this->insert($headerData, true);
            if ($inserted === false) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors()) ?: 'Failed to create Purchase Order.');
            }
            $resultPoId = (int) $inserted;
        } else {
            if (! $this->update($poId, $headerData)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors()) ?: 'Failed to update Purchase Order.');
            }
            $itemModel->where('po_id', $poId)->delete();
            $resultPoId = $poId;
        }

        foreach ($preparedItems as $itemRow) {
            $itemRow['po_id'] = $resultPoId;
            $itemModel->insert($itemRow);
        }

        $this->db->table('notice_of_awards')
            ->where('id', $noaId)
            ->update(['status' => 'po_created', 'updated_at' => date('Y-m-d H:i:s')]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new RuntimeException('Database transaction failed while saving Purchase Order.');
        }

        return $resultPoId;
    }

    /**
     * Municipal Accountant certifies funds availability (OBR).
     */
    public function certifyFunds(int $poId, string $accountantName, string $certifiedDate, ?string $obrNo = null): void
    {
        $po = $this->find($poId);
        if ($po === null) {
            throw new RuntimeException('Purchase Order not found.');
        }
        if ((string) $po['status'] !== 'draft') {
            throw new RuntimeException('Only Draft Purchase Orders can be certified for funds availability.');
        }

        $updateData = [
            'status'                    => 'funds_certified',
            'accountant_certified_by'   => trim($accountantName),
            'accountant_certified_date' => $certifiedDate,
        ];
        if ($obrNo !== null && trim($obrNo) !== '') {
            $updateData['obr_no'] = trim($obrNo);
        }

        $this->db->transStart();
        $this->update($poId, $updateData);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Failed to certify Purchase Order funds.');
        }
    }

    /**
     * HoPE approves the Purchase Order and updates NOA and PR statuses.
     */
    public function approveByHope(int $poId, string $hopeName, string $approvedDate): void
    {
        $po = $this->find($poId);
        if ($po === null) {
            throw new RuntimeException('Purchase Order not found.');
        }
        if ((string) $po['status'] !== 'funds_certified') {
            throw new RuntimeException('Purchase Order must be Funds Certified by the Accountant before HoPE approval.');
        }

        $this->db->transStart();

        $this->update($poId, [
            'status'                => 'approved',
            'approved_by_hope_name' => trim($hopeName),
            'approved_date'         => $approvedDate,
        ]);

        $this->db->table('notice_of_awards')
            ->where('id', (int) $po['noa_id'])
            ->update(['status' => 'po_created', 'updated_at' => date('Y-m-d H:i:s')]);

        $this->db->table('purchase_requests')
            ->where('id', (int) $po['pr_id'])
            ->update(['status' => 'po_issued', 'updated_at' => date('Y-m-d H:i:s')]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Failed to approve Purchase Order.');
        }
    }

    /**
     * Logs supplier conforme on the approved Purchase Order.
     */
    public function logSupplierConforme(int $poId, string $conformeName, string $conformeDate, ?string $signedFile = null): void
    {
        $po = $this->find($poId);
        if ($po === null) {
            throw new RuntimeException('Purchase Order not found.');
        }
        if ((string) $po['status'] !== 'approved') {
            throw new RuntimeException('Purchase Order must be Approved by HoPE before logging Supplier Conforme.');
        }

        $updateData = [
            'status'                 => 'conformed',
            'supplier_conforme_name' => trim($conformeName),
            'supplier_conforme_date' => $conformeDate,
        ];
        if ($signedFile !== null && $signedFile !== '') {
            $updateData['po_signed_file'] = $signedFile;
        }

        $this->db->transStart();
        $this->update($poId, $updateData);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Failed to log Purchase Order conforme.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithDetails(int $id): ?array
    {
        $po = $this->db->table($this->table . ' po')
            ->select('po.*, noa.noa_no, noa.noa_date, noa.bac_resolution_no, noa.philgeps_ref_no, pr.pr_no, pr.pr_date, pr.fiscal_year, pr.source_of_funds, pr.purpose, o.office_name, o.office_code, s.supplier_name, s.trade_name, s.philgeps_reg_no, s.tin, s.address AS supplier_address, s.contact_person, s.contact_no, s.email, ntp.id AS ntp_id, ntp.ntp_no, ntp.ntp_date, ntp.contract_duration_days, ntp.supplier_receipt_date, ntp.expected_completion_date')
            ->join('notice_of_awards noa', 'noa.id = po.noa_id', 'left')
            ->join('purchase_requests pr', 'pr.id = po.pr_id', 'left')
            ->join('offices o', 'o.id = po.office_id', 'left')
            ->join('suppliers s', 's.id = po.supplier_id', 'left')
            ->join('notice_to_proceeds ntp', 'ntp.po_id = po.id', 'left')
            ->where('po.id', $id)
            ->where('po.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($po === null) {
            return null;
        }

        $po['items'] = $this->db->table('purchase_order_items')
            ->where('po_id', $id)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $po;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getFilteredList(array $filters = []): array
    {
        $builder = $this->db->table($this->table . ' po')
            ->select('po.*, noa.noa_no, pr.pr_no, o.office_code, o.office_name, s.supplier_name, ntp.id AS ntp_id, ntp.ntp_no')
            ->join('notice_of_awards noa', 'noa.id = po.noa_id', 'left')
            ->join('purchase_requests pr', 'pr.id = po.pr_id', 'left')
            ->join('offices o', 'o.id = po.office_id', 'left')
            ->join('suppliers s', 's.id = po.supplier_id', 'left')
            ->join('notice_to_proceeds ntp', 'ntp.po_id = po.id', 'left')
            ->where('po.deleted_at IS NULL', null, false);

        if (! empty($filters['status'])) {
            $builder->where('po.status', (string) $filters['status']);
        }

        if (! empty($filters['office_id'])) {
            $builder->where('po.office_id', (int) $filters['office_id']);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('po.po_no', $term)
                ->orLike('noa.noa_no', $term)
                ->orLike('pr.pr_no', $term)
                ->orLike('s.supplier_name', $term)
                ->groupEnd();
        }

        return $builder->orderBy('po.id', 'DESC')->get()->getResultArray();
    }
}
