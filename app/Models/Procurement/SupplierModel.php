<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;

class SupplierModel extends Model
{
    protected $table            = 'suppliers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $allowedFields = [
        'supplier_name',
        'trade_name',
        'philgeps_reg_no',
        'philgeps_membership_type',
        'tin',
        'mayors_permit_no',
        'address',
        'contact_person',
        'contact_designation',
        'contact_no',
        'email',
        'is_blacklisted',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'supplier_name'            => 'required|max_length[200]',
        'trade_name'               => 'permit_empty|max_length[200]',
        'philgeps_reg_no'          => 'permit_empty|max_length[80]',
        'philgeps_membership_type' => 'required|in_list[Platinum,Red]',
        'tin'                      => 'permit_empty|max_length[50]',
        'mayors_permit_no'         => 'permit_empty|max_length[80]',
        'contact_person'           => 'permit_empty|max_length[150]',
        'contact_designation'      => 'permit_empty|max_length[150]',
        'contact_no'               => 'permit_empty|max_length[60]',
        'email'                    => 'permit_empty|valid_email|max_length[150]',
        'is_blacklisted'           => 'permit_empty|in_list[0,1]',
    ];

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getFilteredList(array $filters = []): array
    {
        $builder = $this->builder();

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('supplier_name', $term)
                ->orLike('trade_name', $term)
                ->orLike('philgeps_reg_no', $term)
                ->orLike('tin', $term)
                ->groupEnd();
        }

        if (! empty($filters['membership'])) {
            $builder->where('philgeps_membership_type', (string) $filters['membership']);
        }

        if (isset($filters['blacklisted']) && $filters['blacklisted'] !== '') {
            $builder->where('is_blacklisted', (int) $filters['blacklisted']);
        }

        return $builder->orderBy('supplier_name', 'ASC')->get()->getResultArray();
    }

    /**
     * Returns active, non-blacklisted suppliers with a PhilGEPS registration number.
     *
     * @return list<array<string, mixed>>
     */
    public function getEligibleSuppliers(): array
    {
        return $this->where('is_blacklisted', 0)
            ->where('philgeps_reg_no IS NOT NULL', null, false)
            ->where("TRIM(philgeps_reg_no) != ''", null, false)
            ->orderBy('supplier_name', 'ASC')
            ->findAll();
    }
}
