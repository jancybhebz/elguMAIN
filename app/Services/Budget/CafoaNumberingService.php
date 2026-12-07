<?php

namespace App\Services\Budget;

class CafoaNumberingService
{
    public function generateDraftRefNo(int $fiscalYear): string
    {
        return sprintf('TMP-%d-%s', $fiscalYear, strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)));
    }

    /**
     * Atomically reserves and formats the next official COA CAFOA serial:
     * [FUND]-[EXPENSE_CLASS]-[YYYY]-[MM]-[SERIES] (e.g., 100-MOOE-2026-12-0148).
     * Must be called inside an active database transaction.
     */
    public function issueOfficialCafoaNo(int $fiscalYear, string $fundCluster, string $expenseClass, ?int $month = null): string
    {
        $db = db_connect();
        $month = $month ?? (int) date('m');

        $seq = $db->query(
            'SELECT id, last_series FROM budget_cafoa_sequences WHERE fiscal_year = ? AND fund_cluster = ? FOR UPDATE',
            [$fiscalYear, $fundCluster]
        )->getRowArray();

        $now = date('Y-m-d H:i:s');
        if ($seq === null) {
            $nextSeries = 1;
            $db->table('budget_cafoa_sequences')->insert([
                'fiscal_year'  => $fiscalYear,
                'fund_cluster' => $fundCluster,
                'last_series'  => $nextSeries,
                'updated_at'   => $now,
            ]);
        } else {
            $nextSeries = ((int) $seq['last_series']) + 1;
            $db->table('budget_cafoa_sequences')
                ->where('id', (int) $seq['id'])
                ->update([
                    'last_series' => $nextSeries,
                    'updated_at'  => $now,
                ]);
        }

        return sprintf(
            '%s-%s-%04d-%02d-%04d',
            $fundCluster,
            strtoupper($expenseClass),
            $fiscalYear,
            $month,
            $nextSeries
        );
    }
}
