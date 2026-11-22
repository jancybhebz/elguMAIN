<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class CimsCitizenImportService
{
    private const HEADERS = ['first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'birth_place', 'sex', 'civil_status', 'nationality', 'occupation', 'educational_attainment', 'residency_status', 'barangay', 'purok', 'street', 'house_no', 'building', 'landmark', 'postal_code'];

    public function __construct(private ?BaseConnection $db = null, private ?CimsRegistryService $registry = null)
    {
        $this->db ??= db_connect();
        $this->registry ??= new CimsRegistryService($this->db);
    }

    public function stage(string $path, string $name, int $actorId): int
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) throw new InvalidArgumentException('The uploaded CSV could not be read.');
        try {
            $headers = fgetcsv($stream);
            if (! is_array($headers)) throw new InvalidArgumentException('The CSV file is empty.');
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(static fn ($v) => strtolower(trim((string) $v)), $headers);
            if (! in_array('first_name', $headers, true) || ! in_array('last_name', $headers, true)) {
                throw new InvalidArgumentException('CSV headers must include first_name and last_name.');
            }
            $rows = [];
            $seen = [];
            $line = 1;
            while (($values = fgetcsv($stream)) !== false) {
                $line++;
                if ($values === [null] || $values === []) continue;
                if (count($rows) >= 5000) throw new InvalidArgumentException('The CSV file exceeds the 5,000 row limit.');
                $row = [];
                foreach ($headers as $index => $header) if (in_array($header, self::HEADERS, true)) $row[$header] = trim((string) ($values[$index] ?? ''));
                $errors = $this->validate($row);
                $fingerprint = mb_strtolower(trim(implode('|', [
                    $row['first_name'] ?? '', $row['middle_name'] ?? '', $row['last_name'] ?? '', $row['birth_date'] ?? '',
                ])));
                if ($fingerprint !== '|||') {
                    if (isset($seen[$fingerprint])) $errors[] = 'This row duplicates row ' . $seen[$fingerprint] . ' in the same file.';
                    else $seen[$fingerprint] = $line;
                }
                $rows[] = ['row_number' => $line, 'row_json' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'status' => $errors === [] ? 'valid' : 'invalid', 'error_message' => $errors === [] ? null : implode(' ', $errors)];
            }
            if ($rows === []) throw new InvalidArgumentException('The CSV file has no citizen rows.');
            $now = gmdate('Y-m-d H:i:s');
            $this->db->transBegin();
            $this->db->table('cims_import_batches')->insert([
                'original_name' => basename($name), 'sha256' => hash_file('sha256', $path), 'status' => 'staged',
                'row_count' => count($rows), 'valid_count' => count(array_filter($rows, static fn ($r) => $r['status'] === 'valid')),
                'invalid_count' => count(array_filter($rows, static fn ($r) => $r['status'] === 'invalid')),
                'created_by' => $actorId, 'created_at' => $now,
            ]);
            $id = (int) $this->db->insertID();
            foreach ($rows as $row) $this->db->table('cims_import_rows')->insert(['batch_id' => $id] + $row + ['created_at' => $now]);
            if (! $this->db->transStatus()) throw new RuntimeException('The import preview could not be saved.');
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        } finally {
            fclose($stream);
        }
    }

    public function batch(int $id): ?array
    {
        $batch = $this->db->table('cims_import_batches')->where('id', $id)->get()->getRowArray();
        if ($batch === null) return null;
        $batch['rows'] = $this->db->table('cims_import_rows')->where('batch_id', $id)->orderBy('row_number')->limit(5000)->get()->getResultArray();
        foreach ($batch['rows'] as &$row) $row['data'] = json_decode($row['row_json'], true) ?: [];
        return $batch;
    }

    public function post(int $id, int $actorId): int
    {
        $batch = $this->db->table('cims_import_batches')->where('id', $id)->get()->getRowArray();
        if ($batch === null) throw new DomainException('Import batch was not found.');
        if ($batch['status'] !== 'staged') throw new DomainException('This import batch has already been posted or cancelled.');
        $rows = $this->db->table('cims_import_rows')->where(['batch_id' => $id, 'status' => 'valid'])->orderBy('row_number')->get()->getResultArray();
        $posted = 0;
        foreach ($rows as $row) {
            $data = json_decode($row['row_json'], true) ?: [];
            $barangay = trim((string) ($data['barangay'] ?? ''));
            unset($data['barangay']);
            $data['residency_status'] = in_array($data['residency_status'] ?? '', ['permanent', 'temporary', 'non_resident'], true) ? $data['residency_status'] : 'permanent';
            if ($barangay !== '') {
                $ref = $this->db->table('cims_barangays')->groupStart()->where('name', $barangay)->orWhere('official_code', $barangay)->groupEnd()->get()->getRowArray();
                if ($ref === null) {
                    $this->db->table('cims_import_rows')->where('id', $row['id'])->update(['status' => 'invalid', 'error_message' => 'Unknown barangay: ' . mb_substr($barangay, 0, 150)]);
                    continue;
                }
                $data['barangay_id'] = (int) $ref['id'];
            }
            try {
                $citizenId = $this->registry->registerCitizen($data, $actorId, 'import');
                $this->db->table('cims_import_rows')->where('id', $row['id'])->update(['status' => 'posted', 'citizen_id' => $citizenId, 'error_message' => null]);
                $posted++;
            } catch (\Throwable $exception) {
                $this->db->table('cims_import_rows')->where('id', $row['id'])->update(['status' => 'invalid', 'error_message' => mb_substr($exception->getMessage(), 0, 500)]);
            }
        }
        $invalid = $this->db->table('cims_import_rows')->where(['batch_id' => $id, 'status' => 'invalid'])->countAllResults();
        $this->db->table('cims_import_batches')->where('id', $id)->update(['status' => 'posted', 'invalid_count' => $invalid, 'posted_at' => gmdate('Y-m-d H:i:s')]);
        return $posted;
    }

    public function cancel(int $id): void
    {
        $batch = $this->db->table('cims_import_batches')->where('id', $id)->get()->getRowArray();
        if ($batch === null || $batch['status'] !== 'staged') throw new DomainException('Only a staged import can be cancelled.');
        $this->db->table('cims_import_batches')->where('id', $id)->update(['status' => 'cancelled']);
    }

    private function validate(array $row): array
    {
        $errors = [];
        foreach (['first_name' => 100, 'middle_name' => 100, 'last_name' => 100, 'suffix' => 30, 'birth_place' => 180, 'sex' => 30, 'civil_status' => 40, 'nationality' => 80, 'occupation' => 120, 'educational_attainment' => 120] as $field => $limit) {
            if (mb_strlen((string) ($row[$field] ?? '')) > $limit) $errors[] = $field . ' is too long.';
        }
        if (trim((string) ($row['first_name'] ?? '')) === '' || trim((string) ($row['last_name'] ?? '')) === '') $errors[] = 'First and last name are required.';
        if (trim((string) ($row['barangay'] ?? '')) === '') $errors[] = 'Barangay is required for the citizen address.';
        if (! empty($row['birth_date'])) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $row['birth_date']);
            if ($date === false || $date->format('Y-m-d') !== $row['birth_date'] || $date > new \DateTimeImmutable('today')) $errors[] = 'birth_date must be a valid non-future YYYY-MM-DD date.';
        }
        if (! empty($row['residency_status']) && ! in_array($row['residency_status'], ['permanent', 'temporary', 'non_resident'], true)) $errors[] = 'residency_status must be permanent, temporary, or non_resident.';
        if (! empty($row['barangay'])) {
            $exists = $this->db->table('cims_barangays')->groupStart()->where('name', trim($row['barangay']))->orWhere('official_code', trim($row['barangay']))->groupEnd()->where('active', 1)->countAllResults() > 0;
            if (! $exists) $errors[] = 'Unknown or inactive barangay: ' . mb_substr(trim($row['barangay']), 0, 100) . '.';
        }
        $citizens = $this->db->table('cims_citizens')->where(['record_status' => 'active', 'first_name' => trim((string) ($row['first_name'] ?? '')), 'last_name' => trim((string) ($row['last_name'] ?? ''))]);
        if (trim((string) ($row['middle_name'] ?? '')) === '') $citizens->where('middle_name', null);
        else $citizens->where('middle_name', trim($row['middle_name']));
        if (! empty($row['birth_date'])) $citizens->where('birth_date', $row['birth_date']);
        if ($citizens->countAllResults() > 0) $errors[] = 'A matching active citizen record already exists; review duplicates before importing.';
        return $errors;
    }
}
