<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class MeasureVersionModel extends Model
{
    protected $table          = 'leg_measure_versions';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'measure_id',
        'version_no',
        'stage',
        'body_html',
        'file_path',
        'remarks',
        'created_by',
        'created_at',
    ];

    public function getLatestForMeasure(int $measureId, ?string $stage = null): ?array
    {
        $builder = $this->where('measure_id', $measureId);
        if ($stage !== null) {
            $builder->where('stage', $stage);
        }

        return $builder->orderBy('version_no', 'DESC')->first();
    }

    public function getNextVersionNo(int $measureId): int
    {
        $latest = $this->selectMax('version_no')
            ->where('measure_id', $measureId)
            ->first();

        return (int) ($latest['version_no'] ?? 0) + 1;
    }
}
