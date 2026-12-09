<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class MeasureModel extends Model
{
    protected $table          = 'leg_measures';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'docket_no',
        'enacted_no',
        'type',
        'title',
        'status',
        'is_urgent',
        'urgency_cert_file',
        'is_appropriation',
        'is_penal',
        'is_tax',
        'clean_copy_at',
        'posting_start_date',
        'newspaper_name',
        'publication_date',
        'effectivity_date',
        'superseded_by_id',
        'verification_hash',
        'short_token',
        'created_by',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getListWithAuthor(?string $type = null, ?string $status = null, ?string $search = null): array
    {
        $builder = $this->select('leg_measures.*, u.fullname AS creator_name')
            ->join('users u', 'u.id = leg_measures.created_by', 'left');

        if ($type !== null && $type !== '') {
            $builder->where('leg_measures.type', $type);
        }
        if ($status !== null && $status !== '') {
            $builder->where('leg_measures.status', $status);
        }
        if ($search !== null && $search !== '') {
            $builder->groupStart()
                ->like('leg_measures.docket_no', $search)
                ->orLike('leg_measures.enacted_no', $search)
                ->orLike('leg_measures.title', $search)
                ->groupEnd();
        }

        return $builder->orderBy('leg_measures.id', 'DESC')->findAll();
    }

    public function findByShortToken(string $token): ?array
    {
        return $this->where('short_token', $token)->first();
    }
}
