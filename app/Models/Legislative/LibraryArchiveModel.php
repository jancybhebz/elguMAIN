<?php

namespace App\Models\Legislative;

use InvalidArgumentException;
use CodeIgniter\Model;

class LibraryArchiveModel extends Model
{
    protected $table          = 'leg_library_archives';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $deletedField   = 'deleted_at';
    protected $allowedFields  = [
        'archive_no', 'document_type', 'title', 'fulltext_body', 'pdf_path',
        'created_by', 'updated_by', 'deleted_at',
    ];

    public static function formatArchiveNumber(int $id): string
    {
        if ($id < 1 || $id > 9999999) throw new InvalidArgumentException('Library archive numbering has reached its capacity.');
        return 'LA' . str_pad((string) $id, 7, '0', STR_PAD_LEFT);
    }

    /** @return array{total:int,filtered:int,rows:list<array<string,mixed>>} */
    public function dataTable(int $start, int $length, string $search, int $orderColumn, string $orderDirection): array
    {
        $columns = ['archive_no', 'document_type', 'title', 'created_at'];
        $column  = $columns[$orderColumn] ?? 'created_at';
        $direction = strtoupper($orderDirection) === 'ASC' ? 'ASC' : 'DESC';

        $base = fn () => db_connect()->table($this->table)->where('deleted_at', null);
        $total = (clone $base())->countAllResults();
        $query = $base();
        if ($search !== '') {
            $query->groupStart()
                ->like('archive_no', $search)
                ->orLike('document_type', $search)
                ->orLike('title', $search)
                ->orLike('fulltext_body', $search)
                ->groupEnd();
        }
        $filtered = (clone $query)->countAllResults();
        $rows = $query->select('id, archive_no, document_type, title, created_at')
            ->orderBy($column, $direction)->limit($length, $start)->get()->getResultArray();

        return ['total' => $total, 'filtered' => $filtered, 'rows' => $rows];
    }

    public function activeEntry(int $id): ?array
    {
        return $this->where('id', $id)->where('deleted_at', null)->first();
    }
}
