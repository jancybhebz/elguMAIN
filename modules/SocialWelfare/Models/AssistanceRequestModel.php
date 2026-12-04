<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class AssistanceRequestModel extends Model
{
    protected $table = 'sw_assistance_requests';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'control_no',
        'beneficiary_id',
        'assistance_type',
        'client_is_beneficiary',
        'client_name',
        'client_relationship',
        'mode_of_admission',
        'checklist_items',
        'amount_requested',
        'amount_approved',
        'fund_source',
        'cash_advance_dv_no',
        'or_refund_no',
        'voucher_no',
        'status',
        'purpose_remarks',
        'assessment_notes',
        'scsr_narrative',
        'cooldown_overridden',
        'cooldown_override_reason',
        'cooldown_overridden_by',
        'data_privacy_consented',
        'verification_hash',
        'intake_by',
        'assessed_by',
        'assessed_at',
        'approved_by',
        'approved_at',
        'disbursed_by',
        'disbursed_at',
        'rejected_by',
        'rejected_reason',
    ];

    /**
     * Check whether a beneficiary (or matching household member) received a disbursed payout within $days.
     *
     * @return array{eligible: bool, last_disbursed_at: ?string, last_control_no: ?string, days_since: ?int, reason: ?string}
     */
    public function checkCooldownEligibility(int $beneficiaryId, int $days = 90, ?int $excludeRequestId = null): array
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * 86400));

        $builder = $this->db->table($this->table)
            ->select('id, control_no, disbursed_at, assistance_type')
            ->where('beneficiary_id', $beneficiaryId)
            ->where('status', 'Disbursed')
            ->where('disbursed_at >=', $cutoff)
            ->orderBy('disbursed_at', 'DESC');

        if ($excludeRequestId !== null) {
            $builder->where('id !=', $excludeRequestId);
        }

        $recent = $builder->get()->getRowArray();
        if ($recent !== null) {
            $daysSince = (int) floor((time() - strtotime((string) $recent['disbursed_at'])) / 86400);
            return [
                'eligible' => false,
                'last_disbursed_at' => (string) $recent['disbursed_at'],
                'last_control_no' => (string) $recent['control_no'],
                'days_since' => $daysSince,
                'reason' => sprintf(
                    'Beneficiary received %s aid (%s) %d day(s) ago on %s. Cooldown is %d days.',
                    $recent['assistance_type'],
                    $recent['control_no'],
                    $daysSince,
                    substr((string) $recent['disbursed_at'], 0, 10),
                    $days
                ),
            ];
        }

        // Cross-check if the beneficiary's name appears as a household member of another beneficiary with a recent payout
        $beneficiary = $this->db->table('sw_beneficiaries')->where('id', $beneficiaryId)->get()->getRowArray();
        if ($beneficiary !== null) {
            $fullName = trim($beneficiary['first_name'] . ' ' . $beneficiary['last_name']);
            $householdPayout = $this->db->table('sw_household_members hm')
                ->select('ar.control_no, ar.disbursed_at, ar.assistance_type')
                ->join('sw_assistance_requests ar', 'ar.beneficiary_id = hm.beneficiary_id')
                ->where('hm.beneficiary_id !=', $beneficiaryId)
                ->like('hm.full_name', $fullName)
                ->where('ar.status', 'Disbursed')
                ->where('ar.disbursed_at >=', $cutoff)
                ->orderBy('ar.disbursed_at', 'DESC')
                ->get()
                ->getRowArray();

            if ($householdPayout !== null) {
                $daysSince = (int) floor((time() - strtotime((string) $householdPayout['disbursed_at'])) / 86400);
                return [
                    'eligible' => false,
                    'last_disbursed_at' => (string) $householdPayout['disbursed_at'],
                    'last_control_no' => (string) $householdPayout['control_no'],
                    'days_since' => $daysSince,
                    'reason' => sprintf(
                        'Household member link detected: %s received aid (%s) %d day(s) ago.',
                        $householdPayout['assistance_type'],
                        $householdPayout['control_no'],
                        $daysSince
                    ),
                ];
            }
        }

        return [
            'eligible' => true,
            'last_disbursed_at' => null,
            'last_control_no' => null,
            'days_since' => null,
            'reason' => null,
        ];
    }

    /**
     * Format: [YEAR]-[MONTH]-[PROGRAM]-[SEQUENCE] (e.g. 2026-12-AICS-00001).
     */
    public function generateControlNumber(string $program = 'AICS', ?string $yearMonth = null): string
    {
        $ym = $yearMonth ?? date('Y-m');
        $prefix = strtoupper($ym . '-' . preg_replace('/[^A-Z0-9]/i', '', $program)) . '-';

        $last = $this->db->table($this->table)
            ->select('control_no')
            ->like('control_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $nextSeq = 1;
        if ($last !== null && preg_match('/(\d+)$/', (string) $last['control_no'], $m) === 1) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getListWithBeneficiary(): array
    {
        return $this->db->table($this->table . ' ar')
            ->select('ar.*, b.first_name, b.middle_name, b.last_name, b.suffix, b.unique_id_no, b.birthdate, cb.name AS barangay_name')
            ->join('sw_beneficiaries b', 'b.id = ar.beneficiary_id')
            ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
            ->orderBy('ar.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getFullDetail(int $id): ?array
    {
        $row = $this->db->table($this->table . ' ar')
            ->select('ar.*, b.first_name, b.middle_name, b.last_name, b.suffix, b.unique_id_no, b.birthdate, b.sex, b.civil_status, b.contact_no, b.address_line, b.occupation, b.monthly_income, b.vulnerability_tags, cb.name AS barangay_name')
            ->join('sw_beneficiaries b', 'b.id = ar.beneficiary_id')
            ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
            ->where('ar.id', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}
