<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class BeneficiaryModel extends Model
{
    protected $table = 'sw_beneficiaries';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'cims_citizen_id',
        'unique_id_no',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'birthdate',
        'sex',
        'civil_status',
        'contact_no',
        'barangay_id',
        'address_line',
        'occupation',
        'monthly_income',
        'vulnerability_tags',
        'created_by',
    ];

    /**
     * Find potential duplicate beneficiaries via exact ID match and fuzzy name + birthdate match.
     *
     * @return list<array<string, mixed>>
     */
    public function findPotentialDuplicates(
        string $firstName,
        string $lastName,
        string $birthdate,
        ?string $uniqueIdNo = null,
        ?int $excludeId = null
    ): array {
        $matches = [];
        $seenIds = [];

        $uniqueIdNo = trim((string) $uniqueIdNo);
        if ($uniqueIdNo !== '') {
            $builder = $this->db->table($this->table . ' b')
                ->select('b.*, cb.name AS barangay_name')
                ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
                ->where('b.unique_id_no', $uniqueIdNo);
            if ($excludeId !== null) {
                $builder->where('b.id !=', $excludeId);
            }
            foreach ($builder->get()->getResultArray() as $row) {
                $row['match_reason'] = 'Exact ID Number Match (' . $uniqueIdNo . ')';
                $matches[] = $row;
                $seenIds[(int) $row['id']] = true;
            }
        }

        $normFirst = self::normalizeName($firstName);
        $normLast = self::normalizeName($lastName);
        if ($normFirst !== '' && $normLast !== '' && $birthdate !== '') {
            $builder = $this->db->table($this->table . ' b')
                ->select('b.*, cb.name AS barangay_name')
                ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
                ->where('b.birthdate', $birthdate);
            if ($excludeId !== null) {
                $builder->where('b.id !=', $excludeId);
            }
            foreach ($builder->get()->getResultArray() as $row) {
                $id = (int) $row['id'];
                if (isset($seenIds[$id])) {
                    continue;
                }
                if (self::isFuzzyNameMatch($normFirst, $normLast, (string) $row['first_name'], (string) $row['last_name'])) {
                    $row['match_reason'] = 'Fuzzy Name + Birthdate Match';
                    $matches[] = $row;
                    $seenIds[$id] = true;
                }
            }
        }

        return $matches;
    }

    public static function isFuzzyNameMatch(string $normFirst, string $normLast, string $candFirst, string $candLast): bool
    {
        $cf = self::normalizeName($candFirst);
        $cl = self::normalizeName($candLast);
        if ($cf === '' || $cl === '') {
            return false;
        }
        if ($normFirst === $cf && $normLast === $cl) {
            return true;
        }
        $firstClose = levenshtein($normFirst, $cf) <= 2 || soundex($normFirst) === soundex($cf);
        $lastClose = levenshtein($normLast, $cl) <= 2 || soundex($normLast) === soundex($cl);
        return $firstClose && $lastClose;
    }

    public static function normalizeName(string $name): string
    {
        $clean = strtolower(trim($name));
        return preg_replace('/[^a-z0-9]/', '', $clean) ?? '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getWithBarangay(): array
    {
        return $this->db->table($this->table . ' b')
            ->select('b.*, cb.name AS barangay_name')
            ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
            ->orderBy('b.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}
