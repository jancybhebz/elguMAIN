<?php

namespace App\Libraries\Wordpress;

use App\Models\Wordpress\WpConfigModel;
use Config\Database;
use Config\WordpressIntegration;

/**
 * Adapts the 5 canonical LGU modules into the standardized WordPress JSON
 * contract, computes deterministic payload/media SHA-256 hashes, and enforces
 * local MIME + file-size guardrails before HTTP dispatch.
 */
class PayloadMapper
{
    private WpConfigModel $configModel;
    private WordpressIntegration $cfg;

    public function __construct(?WpConfigModel $configModel = null)
    {
        $this->configModel = $configModel ?? new WpConfigModel();
        $this->cfg         = config(WordpressIntegration::class);
    }

    /**
     * Builds the standardized WordPress upsert payload and attachment descriptors.
     *
     * @param array<string, mixed> $context Optional pre-loaded record data from domain event.
     * @return array{
     *   payload: array<string, mixed>,
     *   payload_hash: string,
     *   media: list<array<string, mixed>>,
     *   media_hash: string
     * }
     */
    public function map(string $module, int $recordId, array $context = []): array
    {
        if (! in_array($module, $this->cfg->canonicalModules, true)) {
            throw new \InvalidArgumentException("Unsupported LGU module '{$module}'.");
        }

        $moduleCfg = $this->configModel->getModuleConfig($module);
        $record    = $context['record'] ?? $this->fetchRecordReadOnly($module, $recordId);

        if (! is_array($record) || $record === []) {
            throw new \RuntimeException("Record #{$recordId} in module '{$module}' was not found.");
        }

        $adapted = match ($module) {
            'ordinances'       => $this->adaptOrdinance($record, $moduleCfg),
            'resolutions'      => $this->adaptResolution($record, $moduleCfg),
            'bids_awards'      => $this->adaptBidNotice($record, $moduleCfg),
            'advisories'       => $this->adaptAdvisory($record, $moduleCfg),
            'citizen_services' => $this->adaptCitizenService($record, $moduleCfg),
        };

        $payload = [
            'lgu_module'       => $module,
            'lgu_record_id'    => $recordId,
            'wp_post_type'     => (string) ($moduleCfg['wp_post_type'] ?? 'post'),
            'post_status'      => (string) ($adapted['post_status'] ?? ($moduleCfg['default_post_status'] ?? 'publish')),
            'title'            => (string) ($adapted['title'] ?? ''),
            'content'          => (string) ($adapted['content'] ?? ''),
            'excerpt'          => (string) ($adapted['excerpt'] ?? ''),
            'slug'             => (string) ($adapted['slug'] ?? ''),
            'allow_auto_terms' => (bool) ($moduleCfg['allow_auto_terms'] ?? true),
            'taxonomies'       => $adapted['taxonomies'] ?? [],
            'meta'             => array_merge(
                [
                    '_lgu_module'     => $module,
                    '_lgu_record_id'  => (string) $recordId,
                    '_lgu_synced_at'  => $this->nowManila(),
                ],
                $adapted['meta'] ?? []
            ),
        ];

        $mediaDescriptors = $this->validateAndPrepareMedia(
            $adapted['files'] ?? [],
            $moduleCfg
        );

        $payloadHash = hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $mediaHashes = array_column($mediaDescriptors, 'sha256');
        sort($mediaHashes);
        $mediaHash   = hash('sha256', implode('|', $mediaHashes));

        return [
            'payload'      => $payload,
            'payload_hash' => $payloadHash,
            'media'        => $mediaDescriptors,
            'media_hash'   => $mediaHash,
        ];
    }

    /**
     * Read-only lookup against existing LGU module tables without modifying schemas.
     *
     * @return array<string, mixed>|null
     */
    private function fetchRecordReadOnly(string $module, int $recordId): ?array
    {
        $db = Database::connect();

        $candidateTables = match ($module) {
            'ordinances'       => ['leg_ordinances', 'ordinances'],
            'resolutions'      => ['leg_resolutions', 'resolutions'],
            'bids_awards'      => ['procurement_notices', 'bids_awards', 'procurement_projects'],
            'advisories'       => ['announcements', 'advisories'],
            'citizen_services' => ['cims_services', 'citizen_services', 'arta_services'],
        };

        foreach ($candidateTables as $table) {
            try {
                if ($db->tableExists($table)) {
                    $row = $db->table($table)->where('id', $recordId)->get()->getRowArray();
                    if (is_array($row)) {
                        return $row;
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function adaptOrdinance(array $row, array $cfg): array
    {
        $taxMap = $cfg['taxonomies'] ?? [];
        $number = (string) ($row['ordinance_number'] ?? $row['measure_number'] ?? $row['id'] ?? '');
        $year   = (string) ($row['series_year'] ?? $row['year'] ?? date('Y'));

        return [
            'title'       => (string) ($row['title'] ?? $row['subject'] ?? ('Municipal Ordinance ' . $number)),
            'content'     => (string) ($row['body'] ?? $row['description'] ?? $row['summary'] ?? ''),
            'excerpt'     => (string) ($row['summary'] ?? ''),
            'post_status' => $this->resolveStatus($row, $cfg),
            'taxonomies'  => array_filter([
                ($taxMap['category'] ?? 'ordinance_category') => (array) ($row['categories'] ?? [$row['category'] ?? 'General']),
                ($taxMap['year'] ?? 'ordinance_year')         => [$year],
            ]),
            'meta'        => [
                '_lgu_statutory_basis' => 'RA 7160',
                '_lgu_measure_number'  => $number,
                '_lgu_series_year'     => $year,
                '_lgu_effectivity_date'=> (string) ($row['effectivity_date'] ?? $row['enacted_at'] ?? ''),
                '_lgu_sponsor'         => (string) ($row['author'] ?? $row['sponsor'] ?? ''),
            ],
            'files'       => $this->extractFiles($row),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function adaptResolution(array $row, array $cfg): array
    {
        $taxMap = $cfg['taxonomies'] ?? [];
        $number = (string) ($row['resolution_number'] ?? $row['measure_number'] ?? $row['id'] ?? '');
        $year   = (string) ($row['series_year'] ?? $row['year'] ?? date('Y'));

        return [
            'title'       => (string) ($row['title'] ?? $row['subject'] ?? ('SB Resolution ' . $number)),
            'content'     => (string) ($row['body'] ?? $row['description'] ?? $row['summary'] ?? ''),
            'excerpt'     => (string) ($row['summary'] ?? ''),
            'post_status' => $this->resolveStatus($row, $cfg),
            'taxonomies'  => array_filter([
                ($taxMap['category'] ?? 'resolution_category') => (array) ($row['categories'] ?? [$row['category'] ?? 'General']),
                ($taxMap['year'] ?? 'resolution_year')         => [$year],
            ]),
            'meta'        => [
                '_lgu_statutory_basis' => 'RA 7160',
                '_lgu_measure_number'  => $number,
                '_lgu_series_year'     => $year,
                '_lgu_adopted_date'    => (string) ($row['adopted_at'] ?? $row['enacted_at'] ?? ''),
            ],
            'files'       => $this->extractFiles($row),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function adaptBidNotice(array $row, array $cfg): array
    {
        $taxMap = $cfg['taxonomies'] ?? [];
        $refNo  = (string) ($row['reference_number'] ?? $row['philgeps_ref'] ?? $row['id'] ?? '');

        return [
            'title'       => (string) ($row['title'] ?? $row['project_title'] ?? ('Invitation to Bid ' . $refNo)),
            'content'     => (string) ($row['description'] ?? $row['scope_of_work'] ?? ''),
            'excerpt'     => (string) ($row['summary'] ?? ''),
            'post_status' => $this->resolveStatus($row, $cfg),
            'taxonomies'  => array_filter([
                ($taxMap['category'] ?? 'procurement_mode') => [$row['procurement_mode'] ?? 'Public Bidding'],
                ($taxMap['status'] ?? 'bid_status')         => [$row['bid_status'] ?? 'Open'],
            ]),
            'meta'        => [
                '_lgu_statutory_basis' => 'RA 12009 / RA 9184',
                '_lgu_reference_no'    => $refNo,
                '_lgu_abc_amount'      => (string) ($row['abc_amount'] ?? $row['budget'] ?? ''),
                '_lgu_bid_closing_at'  => (string) ($row['closing_date'] ?? $row['bid_deadline'] ?? ''),
            ],
            'files'       => $this->extractFiles($row),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function adaptAdvisory(array $row, array $cfg): array
    {
        $taxMap = $cfg['taxonomies'] ?? [];

        return [
            'title'       => (string) ($row['title'] ?? $row['subject'] ?? 'Public Advisory'),
            'content'     => (string) ($row['content'] ?? $row['body'] ?? $row['message'] ?? ''),
            'excerpt'     => (string) ($row['excerpt'] ?? $row['summary'] ?? ''),
            'post_status' => $this->resolveStatus($row, $cfg),
            'taxonomies'  => array_filter([
                ($taxMap['category'] ?? 'advisory_category') => [$row['category'] ?? 'Public Notice'],
                ($taxMap['urgency'] ?? 'advisory_urgency')   => [$row['urgency'] ?? 'Normal'],
            ]),
            'meta'        => [
                '_lgu_is_pinned'    => ! empty($row['is_pinned']) ? '1' : '0',
                '_lgu_expires_at'   => (string) ($row['expires_at'] ?? ''),
                '_lgu_issuing_office'=> (string) ($row['office'] ?? 'Office of the Mayor'),
            ],
            'files'       => $this->extractFiles($row),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function adaptCitizenService(array $row, array $cfg): array
    {
        $taxMap = $cfg['taxonomies'] ?? [];

        return [
            'title'       => (string) ($row['service_name'] ?? $row['title'] ?? 'Citizen Service'),
            'content'     => (string) ($row['description'] ?? $row['requirements'] ?? ''),
            'excerpt'     => (string) ($row['summary'] ?? ''),
            'post_status' => $this->resolveStatus($row, $cfg),
            'taxonomies'  => array_filter([
                ($taxMap['office'] ?? 'service_office')     => [$row['office_name'] ?? 'Municipal Hall'],
                ($taxMap['category'] ?? 'service_category') => [$row['category'] ?? 'Frontline Service'],
            ]),
            'meta'        => [
                '_lgu_statutory_basis' => 'RA 11032',
                '_lgu_processing_time' => (string) ($row['processing_time'] ?? ''),
                '_lgu_fees'            => (string) ($row['fees'] ?? 'Free'),
                '_lgu_classification'  => (string) ($row['transaction_type'] ?? 'Simple'),
            ],
            'files'       => $this->extractFiles($row),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     */
    private function resolveStatus(array $row, array $cfg): string
    {
        $status = strtolower((string) ($row['wp_post_status'] ?? $row['publish_status'] ?? ''));
        if (in_array($status, ['publish', 'draft', 'pending', 'private'], true)) {
            return $status;
        }

        return (string) ($cfg['default_post_status'] ?? 'publish');
    }

    /**
     * @param array<string, mixed> $row
     * @return list<array{path: string, role: string}>
     */
    private function extractFiles(array $row): array
    {
        $files = [];
        $primary = $row['file_path'] ?? $row['pdf_path'] ?? $row['attachment_path'] ?? null;
        if (is_string($primary) && $primary !== '') {
            $files[] = ['path' => $primary, 'role' => 'primary'];
        }

        if (! empty($row['supporting_files']) && is_array($row['supporting_files'])) {
            foreach ($row['supporting_files'] as $path) {
                if (is_string($path) && $path !== '') {
                    $files[] = ['path' => $path, 'role' => 'supporting'];
                }
            }
        }

        return $files;
    }

    /**
     * Validates local files using finfo magic bytes and max_file_size_mb before HTTP dispatch.
     *
     * @param list<array{path: string, role: string}> $files
     * @param array<string, mixed> $moduleCfg
     * @return list<array<string, mixed>>
     */
    private function validateAndPrepareMedia(array $files, array $moduleCfg): array
    {
        $allowedMimes = (array) ($moduleCfg['allowed_mimes'] ?? ['application/pdf']);
        $maxBytes     = max(1, (int) ($moduleCfg['max_file_size_mb'] ?? 15)) * 1024 * 1024;
        $prepared     = [];

        foreach ($files as $file) {
            $path = $file['path'];
            if (! is_file($path) || ! is_readable($path)) {
                throw new \InvalidArgumentException("Attachment file is missing or unreadable: {$path}");
            }

            $size = filesize($path);
            if ($size === false || $size <= 0 || $size > $maxBytes) {
                throw new \InvalidArgumentException("Attachment '{$path}' exceeds max size limit ({$moduleCfg['max_file_size_mb']} MB).");
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime  = (string) $finfo->file($path);
            if (! in_array($mime, $allowedMimes, true)) {
                throw new \InvalidArgumentException("Disallowed MIME type '{$mime}' for '{$path}'.");
            }

            $binary = file_get_contents($path);
            if ($binary === false) {
                throw new \RuntimeException("Unable to read attachment '{$path}'.");
            }

            $prepared[] = [
                'role'           => $file['role'],
                'file_name'      => basename($path),
                'mime_type'      => $mime,
                'size_bytes'     => $size,
                'sha256'         => hash('sha256', $binary),
                'content_base64' => base64_encode($binary),
            ];
        }

        return $prepared;
    }

    private function nowManila(): string
    {
        $dt = new \DateTimeImmutable('now', new \DateTimeZone($this->cfg->displayTimezone));
        return $dt->format('Y-m-d H:i:s');
    }
}
