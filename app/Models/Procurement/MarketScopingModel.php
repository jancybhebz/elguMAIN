<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;

class MarketScopingModel extends Model
{
    protected $table            = 'ppmp_market_scopings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $allowedFields = [
        'ppmp_id',
        'scoping_code',
        'scoping_title',
        'scoping_date',
        'doc_type',
        'estimated_market_price',
        'suppliers_consulted',
        'attachment_file',
        'notes',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'scoping_code'           => 'required|max_length[60]',
        'scoping_title'          => 'required|max_length[255]',
        'scoping_date'           => 'required|valid_date[Y-m-d]',
        'doc_type'               => 'required|max_length[100]',
        'estimated_market_price' => 'permit_empty|decimal|greater_than_equal_to[0]',
    ];

    public function generateScopingCode(int $fiscalYear = 0): string
    {
        $year   = $fiscalYear > 0 ? $fiscalYear : (int) date('Y');
        $prefix = 'MS-' . $year . '-';
        $count  = $this->like('scoping_code', $prefix, 'after')->countAllResults();
        $seq    = $count + 1;

        do {
            $candidate = sprintf('%s%03d', $prefix, $seq);
            $exists    = $this->where('scoping_code', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public function getRecentList(?int $ppmpId = null, int $limit = 50): array
    {
        $builder = $this->orderBy('id', 'DESC');
        if ($ppmpId !== null && $ppmpId > 0) {
            $builder->groupStart()
                ->where('ppmp_id', $ppmpId)
                ->orWhere('ppmp_id', null)
                ->groupEnd();
        }
        return $builder->findAll($limit);
    }
}
