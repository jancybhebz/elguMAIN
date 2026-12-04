<?php

namespace App\Models\SocialWelfare;

use CodeIgniter\Model;

class CaseLogModel extends Model
{
    protected $table = 'sw_case_logs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'case_id',
        'author_id',
        'activity_type',
        'notes',
        'attachments',
        'logged_at',
        'created_at',
    ];
}
