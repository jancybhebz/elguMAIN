<?php

namespace App\Services\Budget;

use App\Models\Budget\AdjustmentModel;
use App\Models\Budget\AllotmentModel;
use App\Models\Budget\DisbursementLinkModel;
use App\Models\Budget\FiscalYearModel;
use App\Models\Budget\LineItemModel;
use App\Models\Budget\ObligationAdjustmentModel;
use App\Models\Budget\ObligationItemModel;
use App\Models\Budget\ObligationModel;

class ObligationExecutionService
{
    public function __construct(
        private readonly CafoaNumberingService $numbering = new CafoaNumberingService(),
        private readonly BudgetPolicyService $policy = new BudgetPolicyService(),
        private readonly BudgetAuditService $audit = new BudgetAuditService()
    ) {
    }

    /**
     * Releases an Allotment Release Order (ARO) for an operative, non-disallowed line item.
     */
    public function releaseAllotment(int $fiscalYearId, int $lineItemId, string $aroNo, string $releaseType, float $amount, int $userId): int
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Allotment release amount must be greater than zero.');
        }

        $lineItem = (new LineItemModel())->find($lineItemId);
        if ($lineItem === null) {
            throw new \RuntimeException('Line item not found.');
        }
        if ((int) ($lineItem['is_sp_disallowed'] ?? 0) === 1) {
            throw new \RuntimeException('Cannot release allotment for an SP-disallowed line item.');
        }

        $db = db_connect();
        $releasedSum = (float) ($db->table('budget_allotments')
            ->selectSum('released_amount', 'total_released')
            ->where('line_item_id', $lineItemId)
            ->get()
            ->getRowArray()['total_released'] ?? 0);

        $approvedCeiling = (float) ($lineItem['sb_approved'] > 0 ? $lineItem['sb_approved'] : $lineItem['lfc_recommended']);
        if (($releasedSum + $amount) > $approvedCeiling) {
            throw new \RuntimeException(sprintf(
                'Allotment release ₱%s exceeds remaining appropriation balance ₱%s.',
                number_format($amount, 2),
                number_format(max(0, $approvedCeiling - $releasedSum), 2)
            ));
        }

        $db->transException(true)->transStart();

        $allotmentModel = new AllotmentModel();
        $id = $allotmentModel->insert([
            'fiscal_year_id'   => $fiscalYearId,
            'line_item_id'     => $lineItemId,
            'aro_no'           => $aroNo,
            'release_type'     => $releaseType,
            'released_amount'  => $amount,
            'earmarked_amount' => 0.00,
            'obligated_amount' => 0.00,
            'disbursed_amount' => 0.00,
            'released_by'      => $userId,
            'approved_by'      => $userId,
            'released_at'      => date('Y-m-d H:i:s'),
        ], true);

        $this->audit->log($fiscalYearId, 'RELEASE_ARO', 'budget_allotments', (int) $id, null, ['aro_no' => $aroNo, 'amount' => $amount], $userId);

        $db->transComplete();

        return (int) $id;
    }

    /**
     * Creates a Draft CAFOA obligation with allotment balance validation.
     *
     * @param list<array{allotment_id: int, amount: float}> $items
     */
    public function createDraftCafoa(array $header, array $items, int $userId): int
    {
        if ($items === []) {
            throw new \InvalidArgumentException('CAFOA must contain at least one allotment line item.');
        }

        $fy = (new FiscalYearModel())->find((int) $header['fiscal_year_id']);
        if ($fy === null) {
            throw new \RuntimeException('Fiscal year not found.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $allotmentModel = new AllotmentModel();
        $totalObligated = 0.0;
        $resolvedItems = [];

        foreach ($items as $item) {
            $allotmentId = (int) $item['allotment_id'];
            $amt = round((float) $item['amount'], 2);
            if ($amt <= 0) {
                throw new \InvalidArgumentException('Obligation item amount must be positive.');
            }

            $allotment = $db->query(
                'SELECT a.*, li.aip_item_id, li.account_code_id, aip.aip_reference_code, ac.uacs_object_code
                 FROM budget_allotments a
                 JOIN budget_line_items li ON li.id = a.line_item_id
                 LEFT JOIN budget_aip_items aip ON aip.id = li.aip_item_id
                 JOIN budget_account_codes ac ON ac.id = li.account_code_id
                 WHERE a.id = ? FOR UPDATE',
                [$allotmentId]
            )->getRowArray();

            if ($allotment === null) {
                throw new \RuntimeException("Allotment #{$allotmentId} not found.");
            }

            $unobligated = $allotmentModel->getUnobligatedBalance($allotment);
            if ($amt > $unobligated) {
                throw new \RuntimeException(sprintf(
                    'Insufficient unobligated allotment on %s (Available: ₱%s, Requested: ₱%s).',
                    $allotment['aro_no'],
                    number_format($unobligated, 2),
                    number_format($amt, 2)
                ));
            }

            $totalObligated += $amt;
            $resolvedItems[] = [
                'allotment_id'         => $allotmentId,
                'line_item_id'         => (int) $allotment['line_item_id'],
                'aip_reference_code'   => (string) ($allotment['aip_reference_code'] ?? 'SPA'),
                'uacs_object_code'     => (string) $allotment['uacs_object_code'],
                'original_amount'      => $amt,
                'adjusted_amount'      => 0.00,
                'net_obligated_amount' => $amt,
                'disbursed_amount'     => 0.00,
            ];
        }

        $obModel = new ObligationModel();
        $obId = $obModel->insert([
            'fiscal_year_id'         => (int) $header['fiscal_year_id'],
            'fund_cluster'           => (string) ($header['fund_cluster'] ?? '100'),
            'draft_ref_no'           => $this->numbering->generateDraftRefNo((int) $fy['fiscal_year']),
            'cafoa_no'               => null,
            'department_id'          => (int) $header['department_id'],
            'source_module'          => (string) ($header['source_module'] ?? 'STANDALONE'),
            'source_reference_id'    => $header['source_reference_id'] ?? null,
            'payee_name'             => (string) $header['payee_name'],
            'payee_tin'              => $header['payee_tin'] ?? null,
            'payee_address'          => $header['payee_address'] ?? null,
            'particulars'            => (string) $header['particulars'],
            'total_obligated_amount' => round($totalObligated, 2),
            'total_disbursed_amount' => 0.00,
            'unliquidated_balance'   => round($totalObligated, 2),
            'status'                 => 'Draft',
            'is_continuing_ap'       => 0,
        ], true);

        $itemModel = new ObligationItemModel();
        foreach ($resolvedItems as $row) {
            $row['obligation_id'] = (int) $obId;
            $itemModel->insert($row);
        }

        $this->audit->log((int) $header['fiscal_year_id'], 'CREATE_CAFOA_DRAFT', 'budget_obligations', (int) $obId, null, ['total' => $totalObligated], $userId);

        $db->transComplete();

        return (int) $obId;
    }

    /**
     * Box A Sign-off (Requesting Office / Mayor / Vice Mayor).
     */
    public function signBoxA(int $obligationId, int $userId): void
    {
        $obModel = new ObligationModel();
        $ob = $obModel->find($obligationId);
        if ($ob === null || $ob['status'] !== 'Draft') {
            throw new \RuntimeException('CAFOA must be in Draft status for Box A sign-off.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $obModel->update($obligationId, [
            'status'          => 'BoxA_Signed',
            'box_a_signed_by' => $userId,
            'box_a_signed_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log((int) $ob['fiscal_year_id'], 'CAFOA_BOX_A_SIGNED', 'budget_obligations', $obligationId, $ob, ['status' => 'BoxA_Signed'], $userId);

        $db->transComplete();
    }

    /**
     * Box B Certification (Budget Officer): Enforces SoD, locks allotments, deducts unobligated balance, and issues official CAFOA serial.
     */
    public function certifyBoxB(int $obligationId, int $userId, array $roles = []): string
    {
        $obModel = new ObligationModel();
        $ob = $obModel->find($obligationId);
        if ($ob === null) {
            throw new \RuntimeException('CAFOA not found.');
        }
        if (! $this->policy->canCertifyBoxB($userId, $ob, $roles)) {
            throw new \RuntimeException('Segregation of Duties / Status violation: cannot certify Box B.');
        }

        $fy = (new FiscalYearModel())->find((int) $ob['fiscal_year_id']);
        $items = (new ObligationItemModel())->where('obligation_id', $obligationId)->findAll();
        if ($items === []) {
            throw new \RuntimeException('CAFOA has no obligation items.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $allotmentModel = new AllotmentModel();
        $primaryExpenseClass = 'MOOE';

        foreach ($items as $idx => $item) {
            $allotment = $db->query(
                'SELECT a.*, ac.expense_class
                 FROM budget_allotments a
                 JOIN budget_line_items li ON li.id = a.line_item_id
                 JOIN budget_account_codes ac ON ac.id = li.account_code_id
                 WHERE a.id = ? FOR UPDATE',
                [(int) $item['allotment_id']]
            )->getRowArray();

            if ($idx === 0 && ! empty($allotment['expense_class'])) {
                $primaryExpenseClass = (string) $allotment['expense_class'];
            }

            $unobligated = $allotmentModel->getUnobligatedBalance($allotment);
            $needed = (float) $item['net_obligated_amount'];
            if ($needed > $unobligated) {
                throw new \RuntimeException(sprintf(
                    'Allotment %s balance insufficient at Box B certification (Available: ₱%s, Needed: ₱%s).',
                    $allotment['aro_no'],
                    number_format($unobligated, 2),
                    number_format($needed, 2)
                ));
            }

            $allotmentModel->update((int) $allotment['id'], [
                'obligated_amount' => round((float) $allotment['obligated_amount'] + $needed, 2),
            ]);
        }

        $cafoaNo = $this->numbering->issueOfficialCafoaNo(
            (int) $fy['fiscal_year'],
            (string) $ob['fund_cluster'],
            $primaryExpenseClass
        );

        $obModel->update($obligationId, [
            'cafoa_no'           => $cafoaNo,
            'status'             => 'BoxB_Certified',
            'box_b_certified_by' => $userId,
            'box_b_certified_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log((int) $ob['fiscal_year_id'], 'CAFOA_BOX_B_CERTIFIED', 'budget_obligations', $obligationId, $ob, ['cafoa_no' => $cafoaNo, 'status' => 'BoxB_Certified'], $userId);

        $db->transComplete();

        return $cafoaNo;
    }

    /**
     * Box C Verification (Accountant).
     */
    public function verifyBoxC(int $obligationId, int $userId, array $roles = []): void
    {
        $obModel = new ObligationModel();
        $ob = $obModel->find($obligationId);
        if ($ob === null) {
            throw new \RuntimeException('CAFOA not found.');
        }
        if (! $this->policy->canVerifyBoxC($userId, $ob, $roles)) {
            throw new \RuntimeException('Segregation of Duties / Status violation: cannot verify Box C.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $obModel->update($obligationId, [
            'status'            => 'BoxC_Verified',
            'box_c_verified_by' => $userId,
            'box_c_verified_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log((int) $ob['fiscal_year_id'], 'CAFOA_BOX_C_VERIFIED', 'budget_obligations', $obligationId, $ob, ['status' => 'BoxC_Verified'], $userId);

        $db->transComplete();
    }

    /**
     * Posts a Disbursement Voucher (DV) against a certified CAFOA item, supporting partial liquidations
     * and automatic deobligation when release_remaining_obligation = true on final payment.
     */
    public function postDisbursement(array $dvPayload, int $userId): int
    {
        $obId = (int) $dvPayload['obligation_id'];
        $obItemId = (int) $dvPayload['obligation_item_id'];
        $gross = round((float) $dvPayload['gross_dv_amount'], 2);
        $tax = round((float) ($dvPayload['withholding_tax_amount'] ?? 0), 2);
        $other = round((float) ($dvPayload['other_deductions'] ?? 0), 2);
        $net = round($gross - $tax - $other, 2);
        $releaseRemaining = ! empty($dvPayload['release_remaining_obligation']);

        if ($gross <= 0) {
            throw new \InvalidArgumentException('Gross DV amount must be positive.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $ob = $db->query('SELECT * FROM budget_obligations WHERE id = ? FOR UPDATE', [$obId])->getRowArray();
        $obItem = $db->query('SELECT * FROM budget_obligation_items WHERE id = ? AND obligation_id = ? FOR UPDATE', [$obItemId, $obId])->getRowArray();

        if ($ob === null || $obItem === null) {
            throw new \RuntimeException('CAFOA or obligation item not found.');
        }
        if (! in_array($ob['status'], ['BoxB_Certified', 'BoxC_Verified', 'Partially_Disbursed'], true)) {
            throw new \RuntimeException('Disbursements require a certified CAFOA.');
        }

        $itemRemaining = round((float) $obItem['net_obligated_amount'] - (float) $obItem['disbursed_amount'], 2);
        if ($gross > $itemRemaining || $gross > (float) $ob['unliquidated_balance']) {
            throw new \RuntimeException(sprintf(
                'DV amount ₱%s exceeds unliquidated obligation balance ₱%s.',
                number_format($gross, 2),
                number_format(min($itemRemaining, (float) $ob['unliquidated_balance']), 2)
            ));
        }

        $dvModel = new DisbursementLinkModel();
        $dvId = $dvModel->insert([
            'obligation_id'                => $obId,
            'obligation_item_id'           => $obItemId,
            'dv_number'                    => (string) $dvPayload['dv_number'],
            'dv_date'                      => (string) ($dvPayload['dv_date'] ?? date('Y-m-d')),
            'payment_type'                 => (string) ($dvPayload['payment_type'] ?? 'FINAL_PAYMENT'),
            'gross_dv_amount'              => $gross,
            'withholding_tax_amount'       => $tax,
            'other_deductions'             => $other,
            'net_amount_paid'              => $net,
            'check_or_ada_no'              => $dvPayload['check_or_ada_no'] ?? null,
            'payment_date'                 => $dvPayload['payment_date'] ?? null,
            'dv_status'                    => (string) ($dvPayload['dv_status'] ?? 'Paid_Released'),
            'release_remaining_obligation' => $releaseRemaining ? 1 : 0,
        ], true);

        $newItemDisbursed = round((float) $obItem['disbursed_amount'] + $gross, 2);
        $newTotalDisbursed = round((float) $ob['total_disbursed_amount'] + $gross, 2);
        $newTotalObligated = (float) $ob['total_obligated_amount'];
        $newItemNet = (float) $obItem['net_obligated_amount'];

        // Update allotment disbursed_amount
        $allotment = $db->query('SELECT * FROM budget_allotments WHERE id = ? FOR UPDATE', [(int) $obItem['allotment_id']])->getRowArray();
        $newAllotDisbursed = round((float) $allotment['disbursed_amount'] + $gross, 2);
        $newAllotObligated = (float) $allotment['obligated_amount'];

        // Auto-deobligation if final payment releases remaining balance
        $remainingAfterDv = round($newItemNet - $newItemDisbursed, 2);
        if ($releaseRemaining && $remainingAfterDv > 0) {
            (new ObligationAdjustmentModel())->insert([
                'obligation_id'      => $obId,
                'obligation_item_id' => $obItemId,
                'adjustment_type'    => 'DECREASE_DEOBLIGATE',
                'adjustment_amount'  => $remainingAfterDv,
                'reference_doc_no'   => (string) $dvPayload['dv_number'],
                'reason'             => 'Auto-deobligation of unused balance upon final DV liquidation.',
                'certified_by'       => $userId,
                'certified_at'       => date('Y-m-d H:i:s'),
                'created_at'         => date('Y-m-d H:i:s'),
            ]);
            $newItemNet = $newItemDisbursed;
            $newTotalObligated = round($newTotalObligated - $remainingAfterDv, 2);
            $newAllotObligated = round(max(0.0, $newAllotObligated - $remainingAfterDv), 2);
        }

        (new ObligationItemModel())->update($obItemId, [
            'disbursed_amount'     => $newItemDisbursed,
            'net_obligated_amount' => $newItemNet,
            'adjusted_amount'      => round($newItemNet - (float) $obItem['original_amount'], 2),
        ]);

        (new AllotmentModel())->update((int) $allotment['id'], [
            'disbursed_amount' => $newAllotDisbursed,
            'obligated_amount' => $newAllotObligated,
        ]);

        $newUnliquidated = round(max(0.0, $newTotalObligated - $newTotalDisbursed), 2);
        $newStatus = $newUnliquidated <= 0.00 ? 'Fully_Liquidated' : 'Partially_Disbursed';

        (new ObligationModel())->update($obId, [
            'total_obligated_amount' => $newTotalObligated,
            'total_disbursed_amount' => $newTotalDisbursed,
            'unliquidated_balance'   => $newUnliquidated,
            'status'                 => $newStatus,
        ]);

        $this->audit->log((int) $ob['fiscal_year_id'], 'POST_DISBURSEMENT_DV', 'budget_disbursement_links', (int) $dvId, $ob, [
            'dv_number' => $dvPayload['dv_number'],
            'gross'     => $gross,
            'status'    => $newStatus,
        ], $userId);

        $db->transComplete();

        return (int) $dvId;
    }

    /**
     * Sec. 336 RA 7160 Realignment: strictly within the same expense class (PS-to-PS, MOOE-to-MOOE, CO-to-CO).
     */
    public function executeRealignment(int $fiscalYearId, int $sourceLineId, int $targetLineId, float $amount, string $authorityNo, string $reason, int $userId): int
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Realignment amount must be positive.');
        }

        $db = db_connect();
        $src = $db->table('budget_line_items li')
            ->select('li.*, ac.expense_class')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->where('li.id', $sourceLineId)
            ->get()
            ->getRowArray();
        $tgt = $db->table('budget_line_items li')
            ->select('li.*, ac.expense_class')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->where('li.id', $targetLineId)
            ->get()
            ->getRowArray();

        if ($src === null || $tgt === null) {
            throw new \RuntimeException('Source or target line item not found.');
        }
        if ($src['expense_class'] !== $tgt['expense_class']) {
            throw new \RuntimeException(sprintf(
                'Sec. 336 RA 7160 Violation: Realignment must be strictly within the same expense class (%s -> %s is prohibited).',
                $src['expense_class'],
                $tgt['expense_class']
            ));
        }

        $db->transException(true)->transStart();

        $adjId = (new AdjustmentModel())->insert([
            'fiscal_year_id'            => $fiscalYearId,
            'adjustment_type'           => 'REALIGNMENT',
            'source_line_item_id'       => $sourceLineId,
            'target_line_item_id'       => $targetLineId,
            'expense_class'             => $src['expense_class'],
            'amount'                    => $amount,
            'ordinance_or_authority_no' => $authorityNo,
            'reason'                    => $reason,
            'status'                    => 'Approved',
            'requested_by'              => $userId,
            'approved_by'               => $userId,
            'approved_at'               => date('Y-m-d H:i:s'),
        ], true);

        $this->audit->log($fiscalYearId, 'EXECUTE_REALIGNMENT', 'budget_adjustments', (int) $adjId, null, [
            'source' => $sourceLineId,
            'target' => $targetLineId,
            'class'  => $src['expense_class'],
            'amount' => $amount,
        ], $userId);

        $db->transComplete();

        return (int) $adjId;
    }
}
