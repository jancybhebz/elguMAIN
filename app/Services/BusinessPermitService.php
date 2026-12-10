<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class BusinessPermitService
{
    public const FIELDS = [
        'business_identification_number' => 'Business Identification Number', 'permit_no' => 'Permit No.', 'business_name' => 'Business Name',
        'last_name' => 'Last Name', 'first_name' => 'First Name', 'middle_name' => 'Middle Name', 'extension_name' => 'Extension Name', 'sex' => 'Sex',
        'business_address' => 'Business Address', 'owner_address' => 'Address of the Owner', 'application_date' => 'Application Date',
        'application_type' => 'Type of Application', 'tax_year' => 'Tax Year', 'capital_investment' => 'Capital Investment', 'gross_sales' => 'Gross Sales',
        'mode_of_payment' => 'Mode of Payment', 'type_of_business' => 'Type of Business', 'total_amount_paid' => 'Total Amount Paid',
        'or_number' => 'O.R. Number', 'or_date' => 'O.R. Date', 'or_date_2' => 'O.R. Date 2', 'or_date_3' => 'O.R. Date 3', 'or_date_4' => 'O.R. Date 4', 'tin' => 'TIN', 'registration_no' => 'Registration No.',
        'male_employees' => 'No of Male Employee', 'female_employees' => 'No of Female Employee', 'employee_count' => 'No of Employee',
        'contact_number' => 'Contact Number', 'email_address' => 'Email Address', 'nature_of_business' => 'Nature of Business', 'remarks' => 'Remarks',
        'plate_no' => 'Plate No.', 'application_method' => 'Application Method', 'date_issued' => 'Date Issued',
        'business_barangay' => 'Barangay (Business Address)', 'online_payment' => 'Online Payment', 'business_area' => 'Business Area',
        'floor_area' => 'Floor Area', 'capital_investment_breakdown' => 'Capital Investment Breakdown', 'gross_sales_essential' => 'Gross Sales Essential',
        'gross_sales_non_essential' => 'Gross Sales Non-Essential', 'surcharge' => 'Surcharge', 'interest' => 'Interest',
        'valid_until' => 'Valid Until', 'trade_name' => 'Trade Name',
    ];
    private const NUMERIC = ['capital_investment', 'gross_sales', 'total_amount_paid', 'male_employees', 'female_employees', 'employee_count', 'business_area', 'floor_area', 'gross_sales_essential', 'gross_sales_non_essential', 'surcharge', 'interest'];
    private const DATE_FIELDS = ['application_date', 'or_date', 'or_date_2', 'or_date_3', 'or_date_4', 'date_issued', 'valid_until'];
    private const TYPES = ['compliance', 'case', 'notice', 'issuance'];
    public const ISSUANCE_TYPES = ['permit' => 'Business Permit', 'certification' => 'Certification'];
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null) { $this->db = $db ?? db_connect(); }

    public function dashboard(): array
    {
        $today = date('Y-m-d');
        return [
            'establishments' => $this->db->table('business_establishments')->countAllResults(),
            'active_permits' => $this->db->table('business_establishments')->where('valid_until >=', $today)->countAllResults(),
            'expired_permits' => $this->db->table('business_establishments')->where('valid_until <', $today)->where('valid_until IS NOT NULL', null, false)->countAllResults(),
            'open_cases' => $this->db->table('business_records')->where(['record_type' => 'case', 'status' => 'open'])->countAllResults(),
            'open_compliance' => $this->db->table('business_records')->where(['record_type' => 'compliance', 'status' => 'open'])->countAllResults(),
            'pending_imports' => $this->db->table('business_import_batches')->where('status', 'staged')->countAllResults(),
        ];
    }

    public function establishments(string $query = ''): array
    {
        $builder = $this->db->table('business_establishments')
            ->select('id, business_identification_number, permit_no, business_name, trade_name, first_name, middle_name, last_name, extension_name, business_address, barangay, tax_year, date_issued, valid_until, email_address, contact_number, nature_of_business')
            ->orderBy('business_name');
        if (trim($query) !== '') $builder->groupStart()->like('business_name', trim($query))->orLike('trade_name', trim($query))->orLike('business_identification_number', trim($query))->orLike('permit_no', trim($query))->orLike('last_name', trim($query))->orLike('barangay', trim($query))->groupEnd();
        return $builder->limit(2000)->get()->getResultArray();
    }

    public function expiringEstablishments(int $days = 60, int $limit = 8): array
    {
        $cutoff = date('Y-m-d', strtotime('+' . $days . ' days'));
        return $this->db->table('business_establishments')
            ->select('id, business_identification_number, permit_no, business_name, trade_name, barangay, valid_until')
            ->where('valid_until IS NOT NULL', null, false)
            ->where('valid_until <=', $cutoff)
            ->orderBy('valid_until', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function establishmentOptions(int $limit = 500): array
    {
        return $this->db->table('business_establishments')
            ->select('id, business_name, business_identification_number, permit_no')
            ->orderBy('business_name', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function establishmentsData(array $request): array
    {
        $draw = max(0, (int) ($request['draw'] ?? 0));
        $start = max(0, (int) ($request['start'] ?? 0));
        $length = min(100, max(1, (int) ($request['length'] ?? 50)));
        $total = $this->db->table('business_establishments')->countAllResults();
        $builder = $this->db->table('business_establishments')->select('id, business_identification_number, permit_no, business_name, trade_name, first_name, last_name, barangay, tax_year, valid_until, raw_data_json');
        $search = trim((string) ($request['search']['value'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()->like('business_name', $search)->orLike('trade_name', $search)
                ->orLike('business_identification_number', $search)->orLike('permit_no', $search)
                ->orLike('last_name', $search)->orLike('barangay', $search)->groupEnd();
        }
        $filtered = (clone $builder)->countAllResults(false);
        $columns = [0 => 'business_name', 1 => 'business_identification_number', 2 => 'permit_no', 3 => 'last_name', 4 => 'barangay', 5 => 'tax_year', 6 => 'valid_until'];
        $order = $request['order'][0] ?? [];
        $column = (int) ($order['column'] ?? 0);
        $direction = strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $builder->orderBy($columns[$column] ?? 'business_name', $direction)->orderBy('id', 'ASC');
        $rows = $builder->limit($length, $start)->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['data'] = json_decode((string) $row['raw_data_json'], true) ?: [];
            unset($row['raw_data_json']);
        }
        unset($row);
        return ['draw' => $draw, 'recordsTotal' => $total, 'recordsFiltered' => (int) $filtered, 'data' => $rows];
    }

    public function establishment(int $id): ?array
    {
        $row = $this->db->table('business_establishments')->where('id', $id)->get()->getRowArray();
        if ($row !== null) $row['data'] = json_decode($row['raw_data_json'], true) ?: [];
        return $row;
    }

    public function saveEstablishment(array $input, int $actor, ?int $id = null): int
    {
        $bin = trim((string) ($input['business_identification_number'] ?? ''));
        $name = trim((string) ($input['business_name'] ?? ''));
        if ($bin === '' || $name === '') throw new InvalidArgumentException('Business Identification Number and Business Name are required.');
        $data = [];
        if ($id !== null) {
            $old = $this->establishment($id);
            if ($old === null) throw new DomainException('Establishment not found.');
            $data = $old['data'];
        }
        foreach (self::FIELDS as $key => $label) if (array_key_exists($key, $input)) $data[$key] = trim((string) $input[$key]); else $data[$key] ??= '';
        $errors = $this->validateRow($data);
        if ($errors !== []) throw new InvalidArgumentException(implode(' ', $errors));
        $dbData = $this->establishmentColumns($data) + ['raw_data_json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_by' => $actor, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if ($id === null) {
            $dbData['created_by'] = $actor; $dbData['created_at'] = gmdate('Y-m-d H:i:s'); $this->db->table('business_establishments')->insert($dbData); return (int) $this->db->insertID();
        }
        if ($this->db->table('business_establishments')->where('id', $id)->countAllResults() === 0) throw new DomainException('Establishment not found.');
        $duplicate = $this->db->table('business_establishments')->where('business_identification_number', $bin)->where('id !=', $id)->countAllResults();
        if ($duplicate > 0) throw new InvalidArgumentException('That Business Identification Number already exists.');
        $this->db->table('business_establishments')->where('id', $id)->update($dbData); return $id;
    }

    public function stage(string $path, string $name, int $actor): int
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $rows = $extension === 'csv' ? $this->readCsv($path) : ($extension === 'xlsx' ? $this->readXlsx($path) : throw new InvalidArgumentException('Upload a CSV or XLSX file.'));
        if ($rows === []) throw new InvalidArgumentException('The file contains no establishment rows.');
        if (count($rows) > 10000) throw new InvalidArgumentException('The file exceeds the 10,000 row limit.');
        $bins = array_values(array_unique(array_filter(array_map(static fn ($row) => trim((string) ($row['business_identification_number'] ?? '')), $rows))));
        $existing = [];
        foreach (array_chunk($bins, 500) as $chunk) foreach ($this->db->table('business_establishments')->select('business_identification_number')->whereIn('business_identification_number', $chunk)->get()->getResultArray() as $found) $existing[mb_strtolower($found['business_identification_number'])] = true;
        $seen = []; $staged = []; $valid = 0;
        foreach ($rows as $index => $row) {
            $errors = $this->validateRow($row);
            $bin = mb_strtolower(trim((string) ($row['business_identification_number'] ?? '')));
            if ($bin !== '' && isset($seen[$bin])) $errors[] = 'Duplicate Business Identification Number in row ' . $seen[$bin] . '.';
            elseif ($bin !== '') $seen[$bin] = $index + 2;
            if ($bin !== '' && isset($existing[$bin])) $errors[] = 'Business Identification Number already exists in the establishment list.';
            $valid += $errors === [] ? 1 : 0;
            $staged[] = ['row_number' => $index + 2, 'row_json' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'status' => $errors === [] ? 'valid' : 'invalid', 'error_message' => $errors === [] ? null : mb_substr(implode(' ', $errors), 0, 500)];
        }
        $now = gmdate('Y-m-d H:i:s'); $this->db->transBegin();
        try {
            $this->db->table('business_import_batches')->insert(['original_name' => basename($name), 'sha256' => hash_file('sha256', $path), 'status' => 'staged', 'row_count' => count($staged), 'valid_count' => $valid, 'invalid_count' => count($staged) - $valid, 'created_by' => $actor, 'created_at' => $now]);
            $id = (int) $this->db->insertID();
            $stagedRows = array_map(
                static fn (array $item): array => ['batch_id' => $id] + $item + ['created_at' => $now],
                $staged
            );
            if ($this->db->table('business_import_rows')->insertBatch($stagedRows, null, 500) === false) {
                throw new RuntimeException('The import preview rows could not be saved.');
            }
            if (! $this->db->transStatus()) throw new RuntimeException('The import preview could not be saved.');
            $this->db->transCommit(); return $id;
        } catch (\Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    public function batch(int $id, int $page = 1): ?array
    {
        $batch = $this->db->table('business_import_batches')->where('id', $id)->get()->getRowArray();
        if ($batch === null) return null;
        $batch['page_size'] = 50;
        $batch['page_count'] = max(1, (int) ceil((int) $batch['row_count'] / $batch['page_size']));
        $batch['page'] = min(max(1, $page), $batch['page_count']);
        $batch['rows'] = $this->db->table('business_import_rows')->select('row_number, row_json, status, error_message')->where('batch_id', $id)->orderBy('row_number')->limit($batch['page_size'], ($batch['page'] - 1) * $batch['page_size'])->get()->getResultArray();
        foreach ($batch['rows'] as &$row) {
            $data = json_decode($row['row_json'], true) ?: [];
            $row['business_identification_number'] = $data['business_identification_number'] ?? '';
            $row['business_name'] = $data['business_name'] ?? '';
            $row['permit_no'] = $data['permit_no'] ?? '';
            unset($row['row_json']);
        }
        return $batch;
    }

    public function batches(): array { return $this->db->table('business_import_batches')->orderBy('created_at', 'DESC')->limit(100)->get()->getResultArray(); }

    public function postBatch(int $id): int
    {
        $batch = $this->db->table('business_import_batches')->where('id', $id)->get()->getRowArray();
        if ($batch === null || $batch['status'] !== 'staged') throw new DomainException('Only a staged import can be posted.');
        if ((int) $batch['invalid_count'] > 0 || (int) $batch['valid_count'] !== (int) $batch['row_count']) throw new DomainException('This batch has invalid rows. Correct the source file and stage it again; no records were imported.');
        $rows = $this->db->table('business_import_rows')->where(['batch_id' => $id, 'status' => 'valid'])->orderBy('row_number')->get()->getResultArray();
        $this->db->transBegin();
        try {
            foreach (array_chunk($rows, 250) as $rowChunk) {
                $establishments = [];
                $importRowIdsByBin = [];
                foreach ($rowChunk as $row) {
                    $data = json_decode($row['row_json'], true) ?: [];
                    $bin = mb_strtolower(trim((string) ($data['business_identification_number'] ?? '')));
                    if ($bin === '' || isset($importRowIdsByBin[$bin])) {
                        throw new DomainException('The staged batch contains a missing or duplicate Business Identification Number.');
                    }

                    $columns = $this->establishmentColumns($data);
                    $columns += [
                        'raw_data_json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'source_batch_id' => $id,
                        'created_by' => $batch['created_by'],
                        'created_at' => gmdate('Y-m-d H:i:s'),
                    ];
                    $establishments[] = $columns;
                    $importRowIdsByBin[$bin] = (int) $row['id'];
                }

                if ($establishments === []) {
                    continue;
                }

                if ($this->db->table('business_establishments')->insertBatch($establishments, null, 250) === false) {
                    throw new RuntimeException('The establishment records could not be posted.');
                }

                // Resolve generated IDs through the unique BIN key; do not assume auto-increment IDs are contiguous.
                $establishmentIdsByBin = [];
                foreach (array_chunk(array_keys($importRowIdsByBin), 250) as $binChunk) {
                    $insertedRows = $this->db->table('business_establishments')
                        ->select('id, business_identification_number')
                        ->whereIn('business_identification_number', $binChunk)
                        ->get()
                        ->getResultArray();
                    foreach ($insertedRows as $insertedRow) {
                        $establishmentIdsByBin[mb_strtolower(trim((string) $insertedRow['business_identification_number']))] = (int) $insertedRow['id'];
                    }
                }

                $rowUpdates = [];
                foreach ($importRowIdsByBin as $bin => $importRowId) {
                    if (! isset($establishmentIdsByBin[$bin])) {
                        throw new RuntimeException('A posted establishment could not be linked to its import row.');
                    }
                    $rowUpdates[] = [
                        'id' => $importRowId,
                        'status' => 'posted',
                        'establishment_id' => $establishmentIdsByBin[$bin],
                    ];
                }

                if ($this->db->table('business_import_rows')->updateBatch($rowUpdates, 'id', 250) === false) {
                    throw new RuntimeException('The import rows could not be linked to their posted establishments.');
                }
            }
            $this->db->table('business_import_batches')->where('id', $id)->update(['status' => 'posted', 'posted_at' => gmdate('Y-m-d H:i:s')]);
            if (! $this->db->transStatus()) throw new RuntimeException('The import could not be posted.');
            $this->db->transCommit(); return count($rows);
        } catch (\Throwable $e) { $this->db->transRollback(); throw new DomainException('The import was rolled back: ' . $e->getMessage(), 0, $e); }
    }

    public function cancelBatch(int $id): void
    {
        $batch = $this->db->table('business_import_batches')->where('id', $id)->get()->getRowArray();
        if ($batch === null || $batch['status'] !== 'staged') throw new DomainException('Only staged imports can be cancelled.');
        $this->db->table('business_import_batches')->where('id', $id)->update(['status' => 'cancelled']);
    }

    public function records(string $type): array
    {
        if (! in_array($type, self::TYPES, true)) throw new InvalidArgumentException('Unknown record type.');
        $rows = $this->db->table('business_records r')
            ->select('r.*, e.business_name, e.business_identification_number, e.permit_no, e.first_name, e.middle_name, e.last_name, e.extension_name')
            ->join('business_establishments e', 'e.id = r.establishment_id')
            ->where('r.record_type', $type)
            ->orderBy('r.created_at', 'DESC')
            ->limit(2000)
            ->get()
            ->getResultArray();

        if ($type === 'case' && $rows !== [] && $this->db->tableExists('business_record_attachments')) {
            $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $byRecord = [];
            foreach ($this->db->table('business_record_attachments')
                ->select('id, record_id, original_name, mime_type, file_size, created_at')
                ->whereIn('record_id', $ids)
                ->orderBy('created_at', 'ASC')
                ->get()
                ->getResultArray() as $att) {
                $byRecord[(int) $att['record_id']][] = $att;
            }
            foreach ($rows as &$row) {
                $row['attachments'] = $byRecord[(int) $row['id']] ?? [];
            }
            unset($row);
        }

        return $rows;
    }

    public static function formatRecordNumber(string $type, int $sequence): string
    {
        $prefix = match ($type) {
            'case' => 'C',
            'notice' => 'N',
            default => '',
        };
        if ($prefix === '') {
            return '';
        }
        return $prefix . str_pad((string) max(1, $sequence), 8, '0', STR_PAD_LEFT);
    }

    public function nextRecordNumber(string $type): string
    {
        $prefix = match ($type) {
            'case' => 'C',
            'notice' => 'N',
            default => '',
        };
        if ($prefix === '') {
            return '';
        }
        $max = 0;
        $rows = $this->db->table('business_records')
            ->select('reference_no')
            ->where('record_type', $type)
            ->like('reference_no', $prefix, 'after')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $ref = trim((string) ($row['reference_no'] ?? ''));
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d{8})$/', $ref, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }
        return self::formatRecordNumber($type, $max + 1);
    }

    public static function ownerFullName(array $establishment): string
    {
        $raw = $establishment['data'] ?? json_decode((string) ($establishment['raw_data_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        $parts = array_filter([
            trim((string) ($establishment['first_name'] ?? $raw['first_name'] ?? '')),
            trim((string) ($establishment['middle_name'] ?? $raw['middle_name'] ?? '')),
            trim((string) ($establishment['last_name'] ?? $raw['last_name'] ?? '')),
            trim((string) ($establishment['extension_name'] ?? $raw['extension_name'] ?? '')),
        ], static fn (string $part): bool => $part !== '');
        return implode(' ', $parts);
    }

    public static function ownerEmail(array $establishment): string
    {
        $raw = $establishment['data'] ?? json_decode((string) ($establishment['raw_data_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        return trim((string) ($establishment['email_address'] ?? $raw['email_address'] ?? ''));
    }

    public function sendNoticeEmail(array $input, array $preferences = []): string
    {
        $establishmentId = (int) ($input['establishment_id'] ?? 0);
        $title = trim((string) ($input['title'] ?? ''));
        if ($establishmentId < 1 || $title === '') {
            throw new InvalidArgumentException('Select a business and enter a notice title before sending.');
        }

        $establishment = $this->establishment($establishmentId);
        if ($establishment === null) {
            throw new InvalidArgumentException('The selected business was not found.');
        }

        $email = self::ownerEmail($establishment);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('The selected business owner does not have a valid email address.');
        }

        $settings = (new SystemMessagingSettings())->get('email');
        if (empty($settings['provider']) || empty($settings['host']) || empty($settings['from_email'])) {
            throw new RuntimeException('Email delivery is not configured in System Preferences.');
        }

        $templateService = new BusinessPermitTemplateService($this->db);
        $templateId = (int) ($input['template_id'] ?? 0);
        $template = $templateId > 0 ? $templateService->template($templateId) : $templateService->defaultTemplate('notice');
        if ($templateId > 0 && ($template === null || $template['template_type'] !== 'notice')) {
            throw new InvalidArgumentException('Choose a valid notice template.');
        }

        $referenceNo = trim((string) ($input['reference_no'] ?? '')) ?: $this->nextRecordNumber('notice');
        $bodyHtml = trim((string) ($input['notes'] ?? ''));
        if ($bodyHtml === '' && $template !== null) {
            $rendered = $templateService->render((int) $template['id'], [
                'title' => $title,
                'status' => trim((string) ($input['status'] ?? 'draft')),
                'reference_no' => $referenceNo,
                'recipient' => self::ownerFullName($establishment),
                'start_date' => trim((string) ($input['start_date'] ?? '')),
                'due_date' => trim((string) ($input['due_date'] ?? '')),
                'closed_date' => trim((string) ($input['closed_date'] ?? '')),
                'notes' => '',
            ], $establishment, $preferences);
            $bodyHtml = $rendered['html'];
        }
        if ($bodyHtml === '') {
            throw new InvalidArgumentException('Notice Contents cannot be empty.');
        }

        $bodyHtml = $this->sanitizeNoticeHtml($bodyHtml);
        $css = (string) ($template['content_css'] ?? '');
        $fullHtml = '<!doctype html><html lang="en"><head><meta charset="utf-8"><style>' . $css . '</style></head><body>' . $bodyHtml . '</body></html>';

        $pdfBytes = $this->renderHtmlToPdf($fullHtml);
        $safeNumber = preg_replace('/[^A-Za-z0-9_-]/', '', $referenceNo) ?: 'notice';
        $subject = '[' . $referenceNo . '] ' . $title;

        (new SmtpDeliveryService())->send(
            $settings,
            $email,
            $subject,
            $fullHtml,
            true,
            [[
                'content' => $pdfBytes,
                'filename' => $safeNumber . '.pdf',
                'mime' => 'application/pdf',
            ]]
        );

        return $email;
    }

    private function renderHtmlToPdf(string $html): string
    {
        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(WRITEPATH);
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    }

    public function establishmentRecordStatus(int $establishmentId): array
    {
        $summary = [];
        foreach (self::TYPES as $type) {
            $summary[$type] = ['total' => 0, 'statuses' => []];
        }
        foreach ($this->db->table('business_records')
            ->select('record_type, status, COUNT(*) AS total')
            ->where('establishment_id', $establishmentId)
            ->groupBy(['record_type', 'status'])
            ->get()->getResultArray() as $row) {
            $type = (string) $row['record_type'];
            $status = (string) $row['status'];
            if (! isset($summary[$type])) continue;
            $count = (int) $row['total'];
            $summary[$type]['statuses'][$status] = $count;
            $summary[$type]['total'] += $count;
        }
        return $summary;
    }

    public function saveRecord(string $type, array $input, int $actor, ?int $id = null, array $attachments = []): int
    {
        if (! in_array($type, self::TYPES, true)) throw new InvalidArgumentException('Unknown record type.');
        $establishmentId = (int) ($input['establishment_id'] ?? 0); $title = trim((string) ($input['title'] ?? ''));
        if ($establishmentId < 1 || $title === '') throw new InvalidArgumentException('Select a business and enter a record title.');
        $establishment = $this->establishment($establishmentId);
        if ($establishment === null) throw new InvalidArgumentException('The selected business was not found.');
        $allowed = match ($type) { 'compliance' => ['open', 'compliant', 'non_compliant', 'follow_up'], 'case' => ['open', 'under_review', 'resolved', 'closed'], 'notice' => ['draft', 'issued', 'served', 'cancelled'], default => ['draft', 'issued', 'active', 'revoked'] };
        $status = trim((string) ($input['status'] ?? ($type === 'notice' || $type === 'issuance' ? 'draft' : 'open')));
        if (! in_array($status, $allowed, true)) throw new InvalidArgumentException('Choose a valid status.');
        $issuanceType = null;
        if ($type === 'issuance') {
            $issuanceType = trim((string) ($input['issuance_type'] ?? 'permit'));
            if ($issuanceType === '') {
                $issuanceType = 'permit';
            }
            if (! array_key_exists($issuanceType, self::ISSUANCE_TYPES)) {
                throw new InvalidArgumentException('Choose a valid issuance type.');
            }
        }

        $existing = null;
        if ($id !== null) {
            $existing = $this->db->table('business_records')->where(['id' => $id, 'record_type' => $type])->get()->getRowArray();
            if ($existing === null) throw new DomainException('Record not found.');
        }

        $usesOwnerRecipient = in_array($type, ['case', 'notice'], true);
        $recipient = $usesOwnerRecipient
            ? (self::ownerFullName($establishment) ?: null)
            : (trim((string) ($input['recipient'] ?? '')) ?: null);

        if ($usesOwnerRecipient) {
            $referenceNo = $existing !== null
                ? (trim((string) ($existing['reference_no'] ?? '')) ?: $this->nextRecordNumber($type))
                : $this->nextRecordNumber($type);
        } else {
            $referenceNo = trim((string) ($input['reference_no'] ?? '')) ?: null;
        }

        $notes = trim((string) ($input['notes'] ?? ''));
        if ($type === 'notice' && $notes !== '') {
            $notes = $this->sanitizeNoticeHtml($notes);
        }

        $row = [
            'establishment_id' => $establishmentId,
            'issuance_type' => $issuanceType,
            'title' => $title,
            'status' => $status,
            'start_date' => $this->nullableDate($input['start_date'] ?? ''),
            'due_date' => $this->nullableDate($input['due_date'] ?? ''),
            'closed_date' => $this->nullableDate($input['closed_date'] ?? ''),
            'recipient' => $recipient,
            'reference_no' => $referenceNo,
            'notes' => $notes !== '' ? $notes : null,
            'updated_by' => $actor,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];

        if ($this->db->fieldExists('template_id', 'business_records')) {
            $templateId = $type === 'notice' ? ((int) ($input['template_id'] ?? 0) ?: null) : null;
            if ($templateId !== null) {
                $validTemplate = $this->db->table('business_templates')
                    ->where(['id' => $templateId, 'template_type' => 'notice'])
                    ->countAllResults() > 0;
                if (! $validTemplate) {
                    throw new InvalidArgumentException('Choose a valid notice template.');
                }
            }
            $row['template_id'] = $templateId;
        }

        if ($id !== null) {
            $this->db->table('business_records')->where('id', $id)->update($row);
            $recordId = $id;
        } else {
            $row['record_type'] = $type;
            $row['created_by'] = $actor;
            $row['created_at'] = gmdate('Y-m-d H:i:s');
            $this->db->table('business_records')->insert($row);
            $recordId = (int) $this->db->insertID();
        }

        if ($type === 'case' && $attachments !== []) {
            $files = array_values(array_filter(
                $attachments,
                static fn ($file): bool => $file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE
            ));
            if (count($files) > 10) {
                throw new InvalidArgumentException('Attach no more than 10 files at once.');
            }
            foreach ($files as $file) {
                $this->storeRecordAttachment($recordId, $actor, $file);
            }
        }

        return $recordId;
    }

    public function recordAttachments(int $recordId): array
    {
        if (! $this->db->tableExists('business_record_attachments')) {
            return [];
        }
        return $this->db->table('business_record_attachments')
            ->where('record_id', $recordId)
            ->orderBy('created_at', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function attachmentPath(int $attachmentId): ?array
    {
        if (! $this->db->tableExists('business_record_attachments')) {
            return null;
        }
        $doc = $this->db->table('business_record_attachments')->where('id', $attachmentId)->get()->getRowArray();
        if ($doc === null || preg_match('/^[a-f0-9]{48}\.[a-z0-9]+$/', (string) $doc['storage_key']) !== 1) {
            return null;
        }
        $path = $this->attachmentDirectory() . DIRECTORY_SEPARATOR . $doc['storage_key'];
        if (! is_file($path) || ! hash_equals((string) $doc['checksum'], (string) hash_file('sha256', $path))) {
            return null;
        }
        $doc['absolute_path'] = $path;
        return $doc;
    }

    private function storeRecordAttachment(int $recordId, int $actor, UploadedFile $file): int
    {
        if (! $this->db->tableExists('business_record_attachments')) {
            throw new RuntimeException('Case attachments table is not migrated yet.');
        }
        if (! $file->isValid() || $file->hasMoved()) {
            throw new InvalidArgumentException('One of the selected attachment files is invalid.');
        }
        $maximum = 10 * 1024 * 1024;
        if ($file->getSize() < 1 || $file->getSize() > $maximum) {
            throw new InvalidArgumentException('Each attachment must be between 1 byte and 10 MB.');
        }
        $original = mb_substr(basename((string) $file->getClientName()), 0, 180);
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
        if (! in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('Unsupported attachment file type: ' . $original);
        }

        $tmp = $file->getTempName();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: ($file->getClientMimeType() ?: 'application/octet-stream');
        $directory = $this->attachmentDirectory();
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Attachment storage directory is unavailable.');
        }
        $public = realpath(FCPATH);
        $resolvedDirectory = realpath($directory);
        if ($public !== false && $resolvedDirectory !== false && str_starts_with(strtolower(rtrim($resolvedDirectory, "\\/") . DIRECTORY_SEPARATOR), strtolower(rtrim($public, "\\/") . DIRECTORY_SEPARATOR))) {
            throw new DomainException('Case attachments must be stored outside the public web directory.');
        }
        @chmod($directory, 0700);
        $key = bin2hex(random_bytes(24)) . '.' . $extension;
        $file->move($directory, $key, false);
        $path = $directory . DIRECTORY_SEPARATOR . $key;
        @chmod($path, 0600);
        try {
            $this->db->table('business_record_attachments')->insert([
                'record_id' => $recordId,
                'original_name' => $original,
                'storage_key' => $key,
                'mime_type' => mb_substr($mime, 0, 120),
                'file_size' => (int) filesize($path),
                'checksum' => hash_file('sha256', $path),
                'uploaded_by' => $actor > 0 ? $actor : null,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            return (int) $this->db->insertID();
        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        }
    }

    private function attachmentDirectory(): string
    {
        return rtrim(WRITEPATH . 'business-permits-attachments', "\\/");
    }

    private function sanitizeNoticeHtml(string $html): string
    {
        if (
            preg_match('/<\s*(script|iframe|object|embed|form|svg|style|link|meta|base)\b|\son[a-z]+\s*=|javascript\s*:/i', $html) === 1
        ) {
            throw new DomainException('Scripts, embedded content, event handlers, and unsafe URLs are not allowed in Notice Contents.');
        }
        return $html;
    }

    public function record(string $type, int $id): ?array { return $this->db->table('business_records')->where(['id' => $id, 'record_type' => $type])->get()->getRowArray(); }

    private function readCsv(string $path): array
    {
        $stream = fopen($path, 'rb'); if ($stream === false) throw new InvalidArgumentException('The CSV file could not be read.');
        try {
            $headers = fgetcsv($stream); if (! is_array($headers)) throw new InvalidArgumentException('The CSV file is empty.');
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]); $mapped = $this->mapHeaders($headers); $rows = [];
            while (($values = fgetcsv($stream)) !== false) { if ($values === [null] || $values === []) continue; $rows[] = $this->mapValues($mapped, $values); }
            return $rows;
        } finally { fclose($stream); }
    }

    private function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) throw new RuntimeException('XLSX support requires the PHP zip extension.');
        $zip = new ZipArchive(); if ($zip->open($path) !== true) throw new InvalidArgumentException('The XLSX workbook could not be opened.');
        try {
            $strings = [];
            if (($shared = $zip->getFromName('xl/sharedStrings.xml')) !== false) { $xml = simplexml_load_string($shared); if ($xml !== false) foreach ($xml->si as $si) { $si->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'); $parts = []; foreach ($si->xpath('.//a:t') ?: [] as $text) $parts[] = (string) $text; $strings[] = implode('', $parts); } }
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml'); if ($sheet === false) throw new InvalidArgumentException('The XLSX workbook has no first worksheet.');
            $xml = simplexml_load_string($sheet); if ($xml === false) throw new InvalidArgumentException('The XLSX worksheet is invalid.');
            $xml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'); $rows = [];
            foreach ($xml->xpath('//x:sheetData/x:row') ?: [] as $row) {
                $values = []; foreach ($row->c as $cell) { $ref = (string) $cell['r']; preg_match('/^[A-Z]+/', $ref, $m); $column = $this->columnIndex($m[0] ?? 'A'); $value = (string) ($cell->v ?? '');
                    if ((string) $cell['t'] === 's') $value = $strings[(int) $value] ?? ''; elseif ((string) $cell['t'] === 'inlineStr') { $cell->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'); $parts = []; foreach ($cell->xpath('.//x:t') ?: [] as $text) $parts[] = (string) $text; $value = implode('', $parts); }
                $values[$column] = $value;
                }
                if ($values !== []) { ksort($values); $rows[] = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values); }
            }
            if ($rows === []) throw new InvalidArgumentException('The XLSX workbook is empty.');
            $mapped = $this->mapHeaders(array_shift($rows)); $result = [];
            foreach ($rows as $row) $result[] = $this->mapValues($mapped, $row);
            return $result;
        } finally { $zip->close(); }
    }

    private function mapHeaders(array $headers): array
    {
        $lookup = []; foreach (self::FIELDS as $key => $label) { $lookup[$this->normalizeHeader($label)] = $key; $lookup[$this->normalizeHeader($key)] = $key; }
        $mapped = []; $orDateColumn = 0;
        foreach ($headers as $i => $header) {
            $normalized = $this->normalizeHeader((string) $header);
            if ($normalized === 'ordate') {
                $orDateColumn++;
                $mapped[$i] = $orDateColumn <= 4 ? ($orDateColumn === 1 ? 'or_date' : 'or_date_' . $orDateColumn) : 'or_date_overflow';
                continue;
            }
            if (preg_match('/^ordate([1-9][0-9]*)$/', $normalized, $match) === 1) {
                $number = (int) $match[1];
                $mapped[$i] = $number <= 4 ? ($number === 1 ? 'or_date' : 'or_date_' . $number) : 'or_date_overflow';
                continue;
            }
            if (isset($lookup[$normalized])) $mapped[$i] = $lookup[$normalized];
        }
        if (! in_array('business_identification_number', $mapped, true) || ! in_array('business_name', $mapped, true)) throw new InvalidArgumentException('The header row must include Business Identification Number and Business Name.');
        return $mapped;
    }
    private function mapValues(array $mapped, array $values): array
    {
        $row = array_fill_keys(array_keys(self::FIELDS), '');
        foreach ($mapped as $i => $key) {
            $value = trim((string) ($values[$i] ?? ''));
            if ($key === 'or_date' && preg_match('/[;|\r\n]/', $value) === 1) {
                $dates = array_values(array_filter(array_map('trim', preg_split('/[;|\r\n]+/', $value) ?: []), static fn ($date) => $date !== ''));
                foreach (array_slice($dates, 0, 4) as $dateIndex => $date) $row[$dateIndex === 0 ? 'or_date' : 'or_date_' . ($dateIndex + 1)] = $this->normalizeDate($date);
                if (count($dates) > 4) $row['or_date_overflow'] = (string) (count($dates) - 4);
                continue;
            }
            if ($key === 'or_date_overflow') { if ($value !== '') $row['or_date_overflow'] = $value; continue; }
            if ($value !== '' && in_array($key, self::DATE_FIELDS, true)) $value = $this->normalizeDate($value);
            $row[$key] = $value;
        }
        return $row;
    }
    private function validateRow(array &$row): array
    {
        $errors = []; if (trim((string) ($row['business_identification_number'] ?? '')) === '') $errors[] = 'Business Identification Number is required.';
        if (trim((string) ($row['business_name'] ?? '')) === '') $errors[] = 'Business Name is required.';
        foreach (self::NUMERIC as $field) { $value = trim((string) ($row[$field] ?? '')); if ($value === '') continue; $normalized = str_replace([',', '₱', ' '], '', $value); if (! is_numeric($normalized) || (float) $normalized < 0) $errors[] = self::FIELDS[$field] . ' must be a non-negative number.'; else $row[$field] = $normalized; }
        foreach (self::DATE_FIELDS as $field) { $value = trim((string) ($row[$field] ?? '')); if ($value === '') continue; $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value); if ($date === false || $date->format('Y-m-d') !== $value) $errors[] = self::FIELDS[$field] . ' must be a valid date (YYYY-MM-DD).'; }
        $orDates = array_filter(array_map(static fn ($field) => trim((string) ($row[$field] ?? '')), ['or_date', 'or_date_2', 'or_date_3', 'or_date_4']), static fn ($date) => $date !== '');
        $paymentMode = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', (string) ($row['mode_of_payment'] ?? '')));
        $maxOrDates = str_contains($paymentMode, 'quarter') ? 4 : ((str_contains($paymentMode, 'biannual') || str_contains($paymentMode, 'semiannual')) ? 2 : 1);
        if (isset($row['or_date_overflow']) || count($orDates) > $maxOrDates) $errors[] = match ($maxOrDates) { 4 => 'Quarterly mode supports up to four O.R. Dates.', 2 => 'Bi-annual mode supports up to two O.R. Dates.', default => 'Only one O.R. Date is allowed for this payment mode.' };
        foreach (['business_identification_number'=>100,'permit_no'=>100,'business_name'=>255,'last_name'=>120,'first_name'=>120,'middle_name'=>120,'extension_name'=>40,'sex'=>30,'business_address'=>500,'owner_address'=>500,'business_barangay'=>150,'application_type'=>100,'tax_year'=>10,'nature_of_business'=>2000,'contact_number'=>80,'email_address'=>180] as $field => $limit) if (mb_strlen(trim((string) ($row[$field] ?? ''))) > $limit) $errors[] = self::FIELDS[$field] . ' exceeds ' . $limit . ' characters.';
        $email = trim((string) ($row['email_address'] ?? '')); if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) $errors[] = 'Email Address must be valid.';
        return $errors;
    }
    private function establishmentColumns(array $data): array
    {
        return ['business_identification_number' => trim((string) ($data['business_identification_number'] ?? '')), 'permit_no' => $this->nullIfEmpty($data['permit_no'] ?? ''), 'business_name' => trim((string) ($data['business_name'] ?? '')), 'trade_name' => $this->nullIfEmpty($data['trade_name'] ?? ''), 'last_name' => $this->nullIfEmpty($data['last_name'] ?? ''), 'first_name' => $this->nullIfEmpty($data['first_name'] ?? ''), 'middle_name' => $this->nullIfEmpty($data['middle_name'] ?? ''), 'extension_name' => $this->nullIfEmpty($data['extension_name'] ?? ''), 'sex' => $this->nullIfEmpty($data['sex'] ?? ''), 'business_address' => $this->nullIfEmpty($data['business_address'] ?? ''), 'owner_address' => $this->nullIfEmpty($data['owner_address'] ?? ''), 'barangay' => $this->nullIfEmpty($data['business_barangay'] ?? ''), 'application_date' => $this->nullableDate($data['application_date'] ?? ''), 'application_type' => $this->nullIfEmpty($data['application_type'] ?? ''), 'tax_year' => $this->nullIfEmpty($data['tax_year'] ?? ''), 'nature_of_business' => $this->nullIfEmpty($data['nature_of_business'] ?? ''), 'date_issued' => $this->nullableDate($data['date_issued'] ?? ''), 'valid_until' => $this->nullableDate($data['valid_until'] ?? ''), 'contact_number' => $this->nullIfEmpty($data['contact_number'] ?? ''), 'email_address' => $this->nullIfEmpty($data['email_address'] ?? ''), 'total_amount_paid' => $this->numericOrNull($data['total_amount_paid'] ?? ''), 'source_batch_id' => null];
    }
    private function normalizeHeader(string $value): string { return strtolower((string) preg_replace('/[^a-z0-9]+/i', '', trim($value))); }
    private function columnIndex(string $letters): int { $n = 0; foreach (str_split($letters) as $letter) $n = $n * 26 + ord($letter) - 64; return max(0, $n - 1); }
    private function nullableDate(mixed $value): ?string { $value = trim((string) $value); if ($value === '') return null; $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value); if ($date === false || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Dates must be valid and use YYYY-MM-DD.'); return $value; }
    private function nullIfEmpty(mixed $value): ?string { $value = trim((string) $value); return $value === '' ? null : $value; }
    private function numericOrNull(mixed $value): ?string { $value = trim((string) $value); return $value === '' ? null : str_replace([',', '₱', ' '], '', $value); }
    private function normalizeDate(string $value): string
    {
        if (preg_match('/^\d{8}$/', $value) === 1) { $date = \DateTimeImmutable::createFromFormat('!Ymd', $value); if ($date !== false && $date->format('Ymd') === $value) return $date->format('Y-m-d'); }
        if (is_numeric($value) && (float) $value < 100000) return (new \DateTimeImmutable('1899-12-30'))->modify('+' . (int) floor((float) $value) . ' days')->format('Y-m-d');
        foreach (['!Y-m-d', '!m/d/Y', '!n/j/Y', '!d-m-Y', '!d/m/Y', '!j/n/Y', '!d-M-Y', '!M j, Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) return $date->format('Y-m-d');
        }
        return $value;
    }
}
