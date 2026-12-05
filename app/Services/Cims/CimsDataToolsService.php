<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class CimsDataToolsService
{
    private int $invalidFileReferences = 0;
    /** @var array<string, list<string>> */
    private const GROUPS = [
        'Citizens and households' => [
            'cims_citizens', 'cims_citizen_contacts', 'cims_citizen_addresses', 'cims_citizen_classifications',
            'cims_households', 'cims_household_members', 'cims_household_profiles', 'cims_household_history',
            'cims_household_locations', 'cims_addresses',
        ],
        'Identity and verification' => [
            'cims_citizen_merges', 'cims_citizen_aliases', 'cims_duplicate_cases', 'cims_citizen_relationships',
            'cims_citizen_identifications', 'cims_documents', 'cims_verification_requests',
        ],
        'Citizen services' => [
            'cims_appointment_history', 'cims_appointments', 'cims_appointment_slots', 'cims_certificate_verification_logs',
            'cims_certificates', 'cims_certificate_requests', 'cims_qr_verification_logs', 'cims_qr_credentials',
            'cims_notification_attempts', 'cims_notification_queue', 'cims_notification_preferences',
            'cims_portal_data_requests', 'cims_portal_profile_requests', 'cims_portal_link_requests',
            'cims_portal_links', 'cims_portal_email_verifications',
        ],
        'CBMS, surveys, and assistance' => [
            'cims_cbms_household_links', 'cims_cbms_observations', 'cims_cbms_rounds', 'cims_survey_reviews', 'cims_survey_answers',
            'cims_survey_responses', 'cims_survey_assignments', 'cims_assistance_releases',
            'cims_assistance_approvals', 'cims_assistance_reviews', 'cims_assistance_applications',
        ],
        'Imports, integrations, and history' => [
            'cims_import_rows', 'cims_import_batches', 'cims_external_links', 'cims_integration_events',
            'cims_module_sync_links', 'cims_audit_logs',
        ],
        'Waterworks citizen links' => ['waterworks_citizen_links'],
    ];

    /** Child tables are listed before their referenced operational tables. */
    private const DELETE_ORDER = [
        'cims_notification_attempts', 'cims_notification_queue', 'cims_notification_preferences',
        'cims_certificate_verification_logs', 'cims_certificates', 'cims_certificate_requests',
        'cims_appointment_history', 'cims_appointments', 'cims_appointment_slots',
        'cims_qr_verification_logs', 'cims_qr_credentials',
        'cims_portal_data_requests', 'cims_portal_profile_requests', 'cims_portal_link_requests',
        'cims_portal_links', 'cims_portal_email_verifications',
        'cims_citizen_merges', 'cims_citizen_relationships', 'cims_citizen_identifications',
        'cims_citizen_aliases', 'cims_duplicate_cases', 'cims_documents', 'cims_verification_requests',
        'cims_survey_reviews', 'cims_survey_answers', 'cims_survey_responses', 'cims_survey_assignments',
        'cims_assistance_releases', 'cims_assistance_approvals', 'cims_assistance_reviews', 'cims_assistance_applications',
        'cims_household_locations', 'cims_external_links', 'cims_integration_events',
        'cims_cbms_household_links', 'cims_cbms_observations', 'cims_import_rows', 'cims_import_batches', 'cims_module_sync_links',
        'waterworks_citizen_links', 'cims_citizen_classifications', 'cims_household_history',
        'cims_household_profiles', 'cims_household_members', 'cims_households', 'cims_citizen_contacts',
        'cims_citizen_addresses', 'cims_citizens', 'cims_addresses', 'cims_audit_logs',
    ];

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function preview(): array
    {
        $counts = [];
        $groups = [];
        foreach (self::GROUPS as $label => $tables) {
            $groups[$label] = 0;
            foreach ($tables as $table) {
                $count = $this->db->tableExists($table) ? $this->db->table($table)->countAllResults() : 0;
                $counts[$table] = $count;
                $groups[$label] += $count;
            }
        }
        return ['groups' => $groups, 'tables' => $counts, 'total' => array_sum($counts)];
    }

    public function purge(int $actorId): array
    {
        $storageRoot = rtrim((string) env('CIMS_PRIVATE_STORAGE_PATH', WRITEPATH . 'cims-private'), "\\/");
        $files = [];
        $this->db->transBegin();
        try {
            $summary = $this->preview();
            $files = $this->trackedFiles();
            foreach (self::DELETE_ORDER as $table) {
                if (! $this->db->tableExists($table)) continue;
                $tableName = $this->db->escapeIdentifiers($this->db->prefixTable($table));
                $this->db->query('DELETE FROM ' . $tableName);
                if (! $this->db->transStatus()) throw new RuntimeException('A CIMS table could not be cleared.');
            }
            (new CimsAuditService($this->db))->record($actorId, 'cims.records_purged', 'system', null, [
                'counts' => $summary['tables'], 'total_records' => $summary['total'],
            ]);
            if (! $this->db->transStatus()) throw new RuntimeException('The purge audit event could not be saved.');
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            log_message('error', 'CIMS records purge rolled back: {message}', ['message' => $exception->getMessage()]);
            throw new RuntimeException('The purge failed. No CIMS database records were removed. Check the application log.', 0, $exception);
        }

        $deletedFiles = 0;
        $failedFiles = $this->invalidFileReferences;
        foreach ($files as $path) {
            if (! is_file($path)) continue;
            if (@unlink($path)) $deletedFiles++;
            else {
                $failedFiles++;
                log_message('error', 'CIMS purge could not remove tracked private file: {path}', ['path' => $path]);
            }
        }
        $certificateDirectory = $storageRoot . DIRECTORY_SEPARATOR . 'certificates';
        if (is_dir($certificateDirectory)) @rmdir($certificateDirectory);

        return $summary + ['files_deleted' => $deletedFiles, 'file_failures' => $failedFiles];
    }

    private function trackedFiles(): array
    {
        $this->invalidFileReferences = 0;
        $root = rtrim((string) env('CIMS_PRIVATE_STORAGE_PATH', WRITEPATH . 'cims-private'), "\\/");
        $realRoot = realpath($root);

        $keys = [];
        if ($this->db->tableExists('cims_documents')) {
            foreach ($this->db->table('cims_documents')->select('storage_key')->get()->getResultArray() as $row) {
                $key = (string) ($row['storage_key'] ?? '');
                if (preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/', $key) === 1) $keys[] = $key;
                else $this->invalidFileReferences++;
            }
        }
        if ($this->db->tableExists('cims_certificates')) {
            foreach ($this->db->table('cims_certificates')->select('document_key')->get()->getResultArray() as $row) {
                $key = (string) ($row['document_key'] ?? '');
                if (preg_match('~^certificates/cert-[a-f0-9]{48}\.pdf$~', $key) === 1) $keys[] = $key;
                else $this->invalidFileReferences++;
            }
        }

        if ($realRoot === false) {
            if ($keys !== []) {
                $this->invalidFileReferences += count($keys);
                log_message('error', 'CIMS purge could not resolve the configured private storage directory.');
            }
            return [];
        }

        $paths = [];
        $prefix = rtrim($realRoot, "\\/") . DIRECTORY_SEPARATOR;
        foreach (array_unique($keys) as $key) {
            $path = realpath($realRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $key));
            if ($path === false) continue;
            if (! str_starts_with(strtolower($path), strtolower($prefix))) {
                $this->invalidFileReferences++;
                log_message('error', 'CIMS purge skipped a private file reference outside the configured storage root.');
                continue;
            }
            if (is_file($path)) $paths[] = $path;
        }
        return $paths;
    }
}
