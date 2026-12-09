<?php

namespace App\Models;

use CodeIgniter\Model;

class PbxDepartmentMappingModel extends Model
{
    protected $table         = 'lgu_pbx_department_mappings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'office_code',
        'office_name',
        'destination_type',
        'pbx_destination_number',
        'inbound_did',
        'failover_number',
        'auto_create_ticket',
        'is_active',
    ];

    /**
     * Resolves an office mapping by destination number or inbound DID.
     */
    public function resolveByNumber(string $number): ?array
    {
        $clean = trim($number);
        if ($clean === '') {
            return null;
        }

        $row = $this->where('is_active', 1)
            ->groupStart()
                ->where('pbx_destination_number', $clean)
                ->orWhere('inbound_did', $clean)
            ->groupEnd()
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Returns all active mappings ordered by office_code.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveMappings(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('office_code', 'ASC')
            ->findAll();
    }
}
