<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BudgetDefaultsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Default FY 2027 Paete configuration
        $fyTable = $this->db->table('budget_fiscal_years');
        $fy = $fyTable->where('fiscal_year', 2027)->get()->getRowArray();
        if ($fy === null) {
            $fyTable->insert([
                'fiscal_year'               => 2027,
                'municipality_name'         => 'Municipality of Paete',
                'province_name'             => 'Province of Laguna',
                'income_class'              => '4th',
                'prior_year_regular_income' => '185000000.00',
                'prior_year_actual_rpt'     => '12500000.00',
                'nta_share_amount'          => '155000000.00',
                'barangay_count'            => 9,
                'current_stage'             => 'Preparation',
                'sp_action_status'          => 'Pending',
                'is_locked'                 => 0,
                'created_at'                => $now,
                'updated_at'                => $now,
            ]);
            $fyId = (int) $this->db->insertID();
        } else {
            $fyId = (int) $fy['id'];
        }

        // Global statutory cap & floor defaults (fiscal_year_id = null)
        $caps = [
            ['PS_CAP_1_3', 'Personal Services Cap (1st-3rd Class)', 'CEILING', '45.0000', 'Sec. 325(a), RA 7160'],
            ['PS_CAP_4_6', 'Personal Services Cap (4th-6th Class)', 'CEILING', '55.0000', 'Sec. 325(a), RA 7160'],
            ['DF_20', '20% Development Fund Floor', 'FLOOR', '20.0000', 'Sec. 287, RA 7160'],
            ['LDRRMF_5', '5% Local Disaster Risk Reduction & Management Fund', 'FLOOR', '5.0000', 'RA 10121'],
            ['LDRRMF_QRF_30', 'LDRRMF Quick Response Fund Minimum Split', 'FLOOR', '30.0000', 'RA 10121 / NDRRMC-DBM-DILG JMC 2013-1'],
            ['LDRRMF_MIT_70', 'LDRRMF Prevention & Mitigation Maximum Split', 'CEILING', '70.0000', 'RA 10121 / NDRRMC-DBM-DILG JMC 2013-1'],
            ['GAD_5', '5% Gender and Development (GAD) Budget', 'FLOOR', '5.0000', 'RA 9710 / PCW-DILG-DBM-NEDA JMC 2013-01'],
            ['SC_PWD_1', '1% Senior Citizens & PWD Budget', 'FLOOR', '1.0000', 'RA 9994 / RA 7277 / DBM-DSWD JMC'],
            ['LCPC_1', '1% Local Council for the Protection of Children', 'FLOOR', '1.0000', 'Sec. 15, RA 9344'],
            ['AID_BARANGAY', 'Aid to Barangays (Minimum per Barangay)', 'FIXED_PER_UNIT', '1000.0000', 'Sec. 324(c), RA 7160'],
            ['DEBT_SERVICE_20', 'Debt Service Ceiling', 'CEILING', '20.0000', 'Sec. 324(b), RA 7160'],
            ['DISCRETIONARY_2', 'Mayor Discretionary Fund Ceiling', 'CEILING', '2.0000', 'Sec. 325(h), RA 7160'],
        ];

        $capTable = $this->db->table('budget_cap_settings');
        foreach ($caps as [$code, $name, $type, $val, $basis]) {
            $exists = $capTable->where('fiscal_year_id', null)->where('cap_code', $code)->get()->getRowArray();
            $payload = [
                'fiscal_year_id'  => null,
                'cap_code'        => $code,
                'cap_name'        => $name,
                'rule_type'       => $type,
                'threshold_value' => $val,
                'legal_basis'     => $basis,
                'is_active'       => 1,
                'updated_at'      => $now,
            ];
            if ($exists === null) {
                $payload['created_at'] = $now;
                $capTable->insert($payload);
            } else {
                $capTable->where('id', $exists['id'])->update($payload);
            }
        }

        // Seed CAFOA sequences for the default FY across Fund Clusters 100, 200, 300
        $seqTable = $this->db->table('budget_cafoa_sequences');
        foreach (['100', '200', '300'] as $cluster) {
            if ($seqTable->where(['fiscal_year' => 2027, 'fund_cluster' => $cluster])->countAllResults() === 0) {
                $seqTable->insert([
                    'fiscal_year'  => 2027,
                    'fund_cluster' => $cluster,
                    'last_series'  => 0,
                    'updated_at'   => $now,
                ]);
            }
        }
    }
}
