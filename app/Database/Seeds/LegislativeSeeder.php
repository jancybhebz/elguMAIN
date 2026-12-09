<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LegislativeSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Ensure the 6 RA 7160 legislative roles exist in user_role using canonical names
        $roles = [
            'SB Secretary',
            'Municipal Vice Mayor',
            'SB Member',
            'Committee Staff',
            'Municipal Mayor',
            'SP Liaison',
        ];

        if ($this->db->tableExists('user_role')) {
            foreach ($roles as $roleName) {
                $exists = $this->db->table('user_role')
                    ->where('role_name', $roleName)
                    ->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('user_role')->insert([
                        'role_name' => $roleName,
                    ]);
                }
            }
        }

        // 2. Seed mandatory RA 7160 Sangguniang Bayan committees
        $committees = [
            ['code' => 'FIN-APP', 'name' => 'Finance & Appropriations', 'is_mandatory' => 1],
            ['code' => 'WAY-MNS', 'name' => 'Ways & Means', 'is_mandatory' => 1],
            ['code' => 'RUL-PRV', 'name' => 'Rules & Privileges', 'is_mandatory' => 1],
            ['code' => 'PCE-ORD', 'name' => 'Peace & Order', 'is_mandatory' => 1],
            ['code' => 'HLT-SAN', 'name' => 'Health & Sanitation', 'is_mandatory' => 1],
            ['code' => 'EDU-CUL', 'name' => 'Education & Culture', 'is_mandatory' => 1],
            ['code' => 'INF-PWK', 'name' => 'Infrastructure & Public Works', 'is_mandatory' => 1],
            ['code' => 'AGR-ENV', 'name' => 'Agriculture & Environment', 'is_mandatory' => 1],
        ];

        foreach ($committees as $committee) {
            $exists = $this->db->table('leg_committees')
                ->where('code', $committee['code'])
                ->countAllResults() > 0;

            if (! $exists) {
                $this->db->table('leg_committees')->insert([
                    'code'               => $committee['code'],
                    'name'               => $committee['name'],
                    'chair_user_id'      => null,
                    'vice_chair_user_id' => null,
                    'is_mandatory'       => $committee['is_mandatory'],
                    'is_active'          => 1,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }
        }
    }
}
