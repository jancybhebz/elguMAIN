<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveDashesFromBudgetUacsCodes extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('budget_account_codes')) {
            return;
        }

        $rows = $this->db->table('budget_account_codes')
            ->like('uacs_object_code', '-')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $cleanCode = str_replace('-', '', (string) $row['uacs_object_code']);
            if ($cleanCode === '' || $cleanCode === $row['uacs_object_code']) {
                continue;
            }

            $duplicate = $this->db->table('budget_account_codes')
                ->where('uacs_object_code', $cleanCode)
                ->where('id !=', (int) $row['id'])
                ->get()
                ->getRowArray();

            if ($duplicate === null) {
                $this->db->table('budget_account_codes')
                    ->where('id', (int) $row['id'])
                    ->update(['uacs_object_code' => $cleanCode]);
            }
        }
    }

    public function down()
    {
        // Non-destructive data normalization; no automatic rollback needed.
    }
}
