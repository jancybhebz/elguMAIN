<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;

class CimsReportService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function summary(?int $barangayId = null): array
    {
        $citizens = $this->citizenBaseQuery($barangayId)
            ->select('c.id, c.sex, c.civil_status, c.residency_status, c.verification_status, c.birth_date, b.name AS barangay_name')
            ->get()
            ->getResultArray();

        $totalCitizens = count($citizens);
        $verified = 0;
        $byBarangay = [];
        $bySex = [];
        $byCivilStatus = [];
        $byResidency = [];
        $byVerification = [];
        $ageBrackets = [
            '0–17 (Minor)' => 0,
            '18–35 (Youth)' => 0,
            '36–59 (Adult)' => 0,
            '60+ (Senior)' => 0,
            'Unspecified' => 0,
        ];

        $today = new \DateTimeImmutable('today');
        foreach ($citizens as $row) {
            if (($row['verification_status'] ?? '') === 'verified') {
                $verified++;
            }
            $barangay = trim((string) ($row['barangay_name'] ?? '')) ?: 'Unassigned';
            $byBarangay[$barangay] = ($byBarangay[$barangay] ?? 0) + 1;

            $sex = trim((string) ($row['sex'] ?? '')) ?: 'Unspecified';
            $bySex[$sex] = ($bySex[$sex] ?? 0) + 1;

            $civil = trim((string) ($row['civil_status'] ?? '')) ?: 'Unspecified';
            $byCivilStatus[$civil] = ($byCivilStatus[$civil] ?? 0) + 1;

            $residency = ucfirst(str_replace('_', ' ', trim((string) ($row['residency_status'] ?? '')) ?: 'unspecified'));
            $byResidency[$residency] = ($byResidency[$residency] ?? 0) + 1;

            $verification = ucfirst(trim((string) ($row['verification_status'] ?? '')) ?: 'unverified');
            $byVerification[$verification] = ($byVerification[$verification] ?? 0) + 1;

            if (! empty($row['birth_date'])) {
                try {
                    $age = (new \DateTimeImmutable((string) $row['birth_date']))->diff($today)->y;
                    if ($age < 18) {
                        $ageBrackets['0–17 (Minor)']++;
                    } elseif ($age <= 35) {
                        $ageBrackets['18–35 (Youth)']++;
                    } elseif ($age <= 59) {
                        $ageBrackets['36–59 (Adult)']++;
                    } else {
                        $ageBrackets['60+ (Senior)']++;
                    }
                } catch (\Throwable $e) {
                    $ageBrackets['Unspecified']++;
                }
            } else {
                $ageBrackets['Unspecified']++;
            }
        }

        ksort($byBarangay);
        arsort($bySex);
        arsort($byCivilStatus);
        arsort($byResidency);
        arsort($byVerification);

        $householdBuilder = $this->db->table('cims_households h')
            ->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
            ->where('h.status', 'active');
        if ($barangayId !== null && $barangayId > 0) {
            $householdBuilder->where('a.barangay_id', $barangayId);
        }
        $totalHouseholds = $householdBuilder->countAllResults();

        $classificationBuilder = $this->db->table('cims_citizen_classifications cc')
            ->select('g.name AS group_name, x.name AS classification_name, COUNT(DISTINCT cc.citizen_id) AS total')
            ->join('cims_classifications x', 'x.id = cc.classification_id')
            ->join('cims_classification_groups g', 'g.id = x.group_id')
            ->join('cims_citizens c', 'c.id = cc.citizen_id')
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')
            ->where('c.record_status', 'active');
        if ($barangayId !== null && $barangayId > 0) {
            $classificationBuilder->where('a.barangay_id', $barangayId);
        }
        $classifications = $classificationBuilder
            ->groupBy('g.name, x.name')
            ->orderBy('g.name')
            ->orderBy('total', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'totals' => [
                'citizens' => $totalCitizens,
                'verified' => $verified,
                'unverified' => $totalCitizens - $verified,
                'households' => $totalHouseholds,
            ],
            'by_barangay' => $byBarangay,
            'age_brackets' => $ageBrackets,
            'by_sex' => $bySex,
            'by_civil_status' => $byCivilStatus,
            'by_residency' => $byResidency,
            'by_verification' => $byVerification,
            'classifications' => $classifications,
        ];
    }

    public function exportCsvRows(?int $barangayId = null): array
    {
        $summary = $this->summary($barangayId);
        $rows = [['Category', 'Label', 'Count']];
        foreach ($summary['by_barangay'] as $label => $count) {
            $rows[] = ['Barangay', $label, $count];
        }
        foreach ($summary['age_brackets'] as $label => $count) {
            $rows[] = ['Age Bracket', $label, $count];
        }
        foreach ($summary['by_sex'] as $label => $count) {
            $rows[] = ['Sex', $label, $count];
        }
        foreach ($summary['by_civil_status'] as $label => $count) {
            $rows[] = ['Civil Status', $label, $count];
        }
        foreach ($summary['by_residency'] as $label => $count) {
            $rows[] = ['Residency', $label, $count];
        }
        foreach ($summary['by_verification'] as $label => $count) {
            $rows[] = ['Verification', $label, $count];
        }
        foreach ($summary['classifications'] as $item) {
            $rows[] = ['Classification (' . $item['group_name'] . ')', $item['classification_name'], (int) $item['total']];
        }
        return $rows;
    }

    private function citizenBaseQuery(?int $barangayId)
    {
        $builder = $this->db->table('cims_citizens c')
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')
            ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->where('c.record_status', 'active');
        if ($barangayId !== null && $barangayId > 0) {
            $builder->where('a.barangay_id', $barangayId);
        }
        return $builder;
    }
}
