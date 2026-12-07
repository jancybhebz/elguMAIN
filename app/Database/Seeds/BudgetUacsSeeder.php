<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BudgetUacsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $accounts = [
            // Personal Services (PS: 501*)
            ['50101010', 'Salaries and Wages - Regular', 'PS', 'Salaries and Wages', 0, 0, 1],
            ['50101020', 'Salaries and Wages - Casual/Contractual', 'PS', 'Salaries and Wages', 0, 0, 1],
            ['50102010', 'Personal Economic Relief Allowance (PERA)', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102020', 'Representation Allowance (RA)', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102030', 'Transportation Allowance (TA)', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102040', 'Clothing/Uniform Allowance', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102140', 'Year End Bonus', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102150', 'Cash Gift', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102160', 'Mid-Year Bonus', 'PS', 'Other Compensation', 0, 0, 1],
            ['50102990', 'Productivity Enhancement Incentive (PEI)', 'PS', 'Other Compensation', 0, 0, 1],
            ['50103010', 'Retirement and Life Insurance Premiums (GSIS)', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['50103020', 'Pag-IBIG Contributions', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['50103030', 'PhilHealth Contributions', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['50103040', 'Employees Compensation Insurance Premiums (ECC)', 'PS', 'Personnel Benefit Contributions', 0, 0, 1],
            ['50104030', 'Terminal Leave Benefits', 'PS', 'Other Personnel Benefits', 0, 1, 1],
            ['50102110', 'Hazard Pay (Magna Carta for Public Health/Social Workers)', 'PS', 'Other Compensation', 0, 1, 1],

            // Maintenance and Other Operating Expenses (MOOE: 502*)
            ['50201010', 'Traveling Expenses - Local', 'MOOE', 'Traveling Expenses', 0, 0, 1],
            ['50202010', 'Training Expenses', 'MOOE', 'Training and Scholarship Expenses', 1, 0, 0],
            ['50203010', 'Office Supplies Expenses', 'MOOE', 'Supplies and Materials Expenses', 0, 0, 1],
            ['50203070', 'Drugs and Medicines Expenses', 'MOOE', 'Supplies and Materials Expenses', 1, 0, 0],
            ['50203090', 'Fuel, Oil and Lubricants Expenses', 'MOOE', 'Supplies and Materials Expenses', 0, 0, 1],
            ['50203210', 'Semi-Expendable Machinery and Equipment Expenses', 'MOOE', 'Supplies and Materials Expenses', 1, 0, 0],
            ['50203220', 'Semi-Expendable Furniture, Fixtures and Books Expenses', 'MOOE', 'Supplies and Materials Expenses', 1, 0, 0],
            ['50204010', 'Water Expenses', 'MOOE', 'Utility Expenses', 0, 0, 1],
            ['50204020', 'Electricity Expenses', 'MOOE', 'Utility Expenses', 0, 0, 1],
            ['50205020', 'Telephone Expenses', 'MOOE', 'Communication Expenses', 0, 0, 1],
            ['50205030', 'Internet Subscription Expenses', 'MOOE', 'Communication Expenses', 0, 0, 1],
            ['50210030', 'Confidential/Intelligence & Discretionary Expenses', 'MOOE', 'Confidential, Intelligence and Extraordinary Expenses', 0, 0, 1],
            ['50212990', 'Other General Services', 'MOOE', 'General Services', 0, 0, 1],
            ['50213030', 'Repairs and Maintenance - Infrastructure Assets', 'MOOE', 'Repairs and Maintenance', 1, 0, 0],
            ['50213040', 'Repairs and Maintenance - Buildings and Other Structures', 'MOOE', 'Repairs and Maintenance', 1, 0, 0],
            ['50214030', 'Subsidy to Local Government Units (Aid to Barangays)', 'MOOE', 'Financial Assistance/Subsidy', 1, 0, 0],
            ['50299080', 'Donations / Assistance (LDRRMF / Social Welfare)', 'MOOE', 'Other MOOE', 1, 0, 0],
            ['50299990', 'Other Maintenance and Operating Expenses', 'MOOE', 'Other MOOE', 1, 0, 0],

            // Capital Outlay (CO: 107*)
            ['10701010', 'Land', 'CO', 'Property, Plant and Equipment', 1, 0, 0],
            ['10703010', 'Road Networks', 'CO', 'Infrastructure Assets', 1, 0, 0],
            ['10703020', 'Flood Control Systems', 'CO', 'Infrastructure Assets', 1, 0, 0],
            ['10703040', 'Water Supply Systems', 'CO', 'Infrastructure Assets', 1, 0, 0],
            ['10704010', 'Buildings', 'CO', 'Buildings and Other Structures', 1, 0, 0],
            ['10704020', 'School Buildings', 'CO', 'Buildings and Other Structures', 1, 0, 0],
            ['10704030', 'Hospitals and Health Centers', 'CO', 'Buildings and Other Structures', 1, 0, 0],
            ['10705020', 'Office Equipment', 'CO', 'Machinery and Equipment', 0, 0, 0],
            ['10705030', 'Information and Communication Technology Equipment', 'CO', 'Machinery and Equipment', 0, 0, 0],
            ['10705090', 'Disaster Response and Rescue Equipment', 'CO', 'Machinery and Equipment', 1, 0, 0],
            ['10706010', 'Motor Vehicles', 'CO', 'Transportation Equipment', 0, 0, 0],
            ['10707010', 'Furniture and Fixtures', 'CO', 'Furniture, Fixtures and Books', 0, 0, 0],

            // Financial Expenses (FE: 503*)
            ['50301020', 'Interest Expenses (Loans)', 'FE', 'Financial Expenses', 1, 0, 0],
            ['50301040', 'Bank Charges', 'FE', 'Financial Expenses', 0, 0, 1],
            ['20102040', 'Loans Payable - Domestic (Principal Amortization)', 'FE', 'Debt Service Principal', 1, 0, 0],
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
