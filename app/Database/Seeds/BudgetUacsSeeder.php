<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BudgetUacsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $accounts = [
            // Personal Services (PS: 5-01-*)
            ['5-01-01-010', 'Salaries and Wages - Regular', 'PS', 'Salaries and Wages', 0, 0, 1],
            ['5-01-01-020', 'Salaries and Wages - Casual/Contractual', 'PS', 'Salaries and Wages', 0, 0, 1],
            ['5-01-02-010', 'Personal Economic Relief Allowance (PERA)', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-020', 'Representation Allowance (RA)', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-030', 'Transportation Allowance (TA)', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-040', 'Clothing/Uniform Allowance', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-140', 'Year End Bonus', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-150', 'Cash Gift', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-160', 'Mid-Year Bonus', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-02-990', 'Productivity Enhancement Incentive (PEI)', 'PS', 'Other Compensation', 0, 0, 1],
            ['5-01-03-010', 'Retirement and Life Insurance Premiums (GSIS)', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['5-01-03-020', 'Pag-IBIG Contributions', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['5-01-03-030', 'PhilHealth Contributions', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['5-01-03-040', 'Employees Compensation Insurance Premiums (ECC)', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['5-01-04-030', 'Terminal Leave Benefits', 'PS', 'Other Personnel Benefits', 0, 1, 1],
            ['5-01-02-110', 'Hazard Pay (Magna Carta for Public Health/Social Workers)', 'PS', 'Other Compensation', 0, 1, 1],

            // Maintenance and Other Operating Expenses (MOOE: 5-02-*)
            ['5-02-01-010', 'Traveling Expenses - Local', 'MOOE', 'Traveling Expenses', 0, 0, 1],
            ['5-02-02-010', 'Training Expenses', 'MOOE', 'Training and Scholarship Expenses', 1, 0, 0],
            ['5-02-03-010', 'Office Supplies Expenses', 'MOOE', 'Supplies and Materials Expenses', 0, 0, 1],
            ['5-02-03-070', 'Drugs and Medicines Expenses', 'MOOE', 'Supplies and Materials Expenses', 1, 0, 0],
            ['5-02-03-090', 'Fuel, Oil and Lubricants Expenses', 'MOOE', 'Supplies and Materials Expenses', 0, 0, 1],
            ['5-02-03-210', 'Semi-Expendable Machinery and Equipment Expenses', 'MOOE', 'Supplies and Materials Expenses', 1, 0, 0],
            ['5-02-03-220', 'Semi-Expendable Furniture, Fixtures and Books Expenses', 'MOOE', 'Supplies and Materials Expenses', 1, 0, 0],
            ['5-02-04-010', 'Water Expenses', 'MOOE', 'Utility Expenses', 0, 0, 1],
            ['5-02-04-020', 'Electricity Expenses', 'MOOE', 'Utility Expenses', 0, 0, 1],
            ['5-02-05-020', 'Telephone Expenses', 'MOOE', 'Communication Expenses', 0, 0, 1],
            ['5-02-05-030', 'Internet Subscription Expenses', 'MOOE', 'Communication Expenses', 0, 0, 1],
            ['5-02-10-030', 'Confidential/Intelligence & Discretionary Expenses', 'MOOE', 'Confidential, Intelligence and Extraordinary Expenses', 0, 0, 1],
            ['5-02-12-990', 'Other General Services', 'MOOE', 'General Services', 0, 0, 1],
            ['5-02-13-030', 'Repairs and Maintenance - Infrastructure Assets', 'MOOE', 'Repairs and Maintenance', 1, 0, 0],
            ['5-02-13-040', 'Repairs and Maintenance - Buildings and Other Structures', 'MOOE', 'Repairs and Maintenance', 1, 0, 0],
            ['5-02-14-030', 'Subsidy to Local Government Units (Aid to Barangays)', 'MOOE', 'Financial Assistance/Subsidy', 1, 0, 0],
            ['5-02-99-080', 'Donations / Assistance (LDRRMF / Social Welfare)', 'MOOE', 'Other MOOE', 1, 0, 0],
            ['5-02-99-990', 'Other Maintenance and Operating Expenses', 'MOOE', 'Other MOOE', 1, 0, 0],

            // Capital Outlay (CO: 1-07-*)
            ['1-07-01-010', 'Land', 'CO', 'Property, Plant and Equipment', 1, 0, 0],
            ['1-07-03-010', 'Road Networks', 'CO', 'Infrastructure Assets', 1, 0, 0],
            ['1-07-03-020', 'Flood Control Systems', 'CO', 'Infrastructure Assets', 1, 0, 0],
            ['1-07-03-040', 'Water Supply Systems', 'CO', 'Infrastructure Assets', 1, 0, 0],
            ['1-07-04-010', 'Buildings', 'CO', 'Buildings and Other Structures', 1, 0, 0],
            ['1-07-04-020', 'School Buildings', 'CO', 'Buildings and Other Structures', 1, 0, 0],
            ['1-07-04-030', 'Hospitals and Health Centers', 'CO', 'Buildings and Other Structures', 1, 0, 0],
            ['1-07-05-020', 'Office Equipment', 'CO', 'Machinery and Equipment', 0, 0, 0],
            ['1-07-05-030', 'Information and Communication Technology Equipment', 'CO', 'Machinery and Equipment', 0, 0, 0],
            ['1-07-05-090', 'Disaster Response and Rescue Equipment', 'CO', 'Machinery and Equipment', 1, 0, 0],
            ['1-07-06-010', 'Motor Vehicles', 'CO', 'Transportation Equipment', 0, 0, 0],
            ['1-07-07-010', 'Furniture and Fixtures', 'CO', 'Furniture, Fixtures and Books', 0, 0, 0],

            // Financial Expenses (FE: 5-03-*)
            ['5-03-01-020', 'Interest Expenses (Loans)', 'FE', 'Financial Expenses', 1, 0, 0],
            ['5-03-01-040', 'Bank Charges', 'FE', 'Financial Expenses', 0, 0, 1],
            ['2-01-02-040', 'Loans Payable - Domestic (Principal Amortization)', 'FE', 'Debt Service Principal', 1, 0, 0],
        ];

        $table = $this->db->table('budget_account_codes');
        foreach ($accounts as [$code, $title, $class, $group, $spa, $waivedPs, $prohibited20Df]) {
            $exists = $table->where('uacs_object_code', $code)->get()->getRowArray();
            $payload = [
                'uacs_object_code'    => $code,
                'account_title'       => $title,
                'expense_class'       => $class,
                'major_account_group' => $group,
                'is_spa_eligible'     => $spa,
                'is_waived_ps'        => $waivedPs,
                'is_20df_prohibited'  => $prohibited20Df,
                'is_active'           => 1,
                'updated_at'          => $now,
            ];
            if ($exists === null) {
                $payload['created_at'] = $now;
                $table->insert($payload);
            } else {
                $table->where('id', $exists['id'])->update($payload);
            }
        }
    }
}
