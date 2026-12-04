<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class MeasureModel extends Model
{
    protected $table          = 'legis_measures';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'tracking_no',
        'measure_no',
        'type',
        'is_appropriation',
        'is_urgent',
        'title',
        'content_body',
        'attachment_path',
        'author_id',
        'co_authors',
        'status',
        'transmitted_mayor_at',
        'mayor_acted_at',
        'vetoed_at',
        'veto_reason',
        'enacted_date',
        'transmitted_sp_at',
        'sp_acted_at',
        'sp_remarks',
        'qr_hash',
        'final_pdf_path',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getListWithAuthor(?string $type = null, ?string $status = null): array
    {
        $builder = $this->db->table('legis_measures m')
            ->select('m.*, u.fullname AS author_name')
            ->join('users u', 'u.id = m.author_id', 'left')
            ->orderBy('m.id', 'DESC');

        if ($type !== null && $type !== '') {
            $builder->where('m.type', $type);
        }
        if ($status !== null && $status !== '') {
            $builder->where('m.status', $status);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDetail(int $id): ?array
    {
        $row = $this->db->table('legis_measures m')
            ->select('m.*, u.fullname AS author_name')
            ->join('users u', 'u.id = m.author_id', 'left')
            ->where('m.id', $id)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return null;
        }

        $coAuthorIds = json_decode((string) ($row['co_authors'] ?? '[]'), true);
        $row['co_author_names'] = [];
        if (is_array($coAuthorIds) && $coAuthorIds !== []) {
            $users = $this->db->table('users')
                ->select('id, fullname')
                ->whereIn('id', array_map('intval', $coAuthorIds))
                ->get()
                ->getResultArray();
            $row['co_author_names'] = array_column($users, 'fullname');
        }

        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByQrHash(string $qrHash): ?array
    {
        $row = $this->db->table('legis_measures m')
            ->select('m.*, u.fullname AS author_name')
            ->join('users u', 'u.id = m.author_id', 'left')
            ->where('m.qr_hash', $qrHash)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}
