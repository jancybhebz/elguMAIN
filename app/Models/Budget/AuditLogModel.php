<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table          = 'budget_audit_logs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'fiscal_year_id',
        'user_id',
        'user_role',
        'action',
        'entity_type',
        'entity_id',
        'before_json',
        'after_json',
        'ip_address',
        'created_at',
    ];
}
