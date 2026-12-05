<?php

namespace App\Services\Cims;

use App\Models\HrSystemModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class CimsModuleSyncService
{
    private CimsRegistryService $registry;
    private HrSystemModel $hr;

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->registry = new CimsRegistryService($this->db);
        $this->hr = new HrSystemModel();
    }

    public function newSyncState(): array
    {
        $definitions = $this->sourceDefinitions();
        $results = [];
        $grandTotal = 0;
        foreach ($definitions as $source => $definition) {
            $total = $this->sourceTotal($source);
            $grandTotal += $total;
            $results[$source] = [
                'label' => $definition['label'],
                'total' => $total,
                'scanned' => 0,
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'failed' => 0,
                'status' => 'pending',
                'error' => null,
            ];
        }
        return ['source_index' => 0, 'cursor' => '', 'results' => $results, 'scanned' => 0, 'total' => $grandTotal];
    }

    public function syncChunk(array $state, int $actorId, int $limit = 50): array
    {
        $definitions = $this->sourceDefinitions();
        $keys = array_keys($definitions);
        $state['source_index'] = max(0, (int) ($state['source_index'] ?? 0));
        $state['cursor'] = (string) ($state['cursor'] ?? '');
        $state['scanned'] = (int) ($state['scanned'] ?? 0);
        $state['total'] = (int) ($state['total'] ?? 0);
        if (! isset($state['results']) || ! is_array($state['results'])) $state = $this->newSyncState();
        if ($state['source_index'] >= count($keys)) {
            return ['state' => $state, 'complete' => true, 'source' => null, 'chunk_count' => 0, 'percent' => 100];
        }

        $source = $keys[$state['source_index']];
        $definition = $definitions[$source];
        $result = &$state['results'][$source];
        $result['status'] = 'syncing';
        try {
            $rows = $this->sourceRowsPage($source, $state['cursor'], $limit);
            if ($rows === null) {
                $result['skipped']++;
                $result['status'] = 'unavailable';
                $result['error'] = 'Source module tables are unavailable.';
                $state['source_index']++;
                $state['cursor'] = '';
                $complete = $state['source_index'] >= count($keys);
                return ['state' => $state, 'complete' => $complete, 'source' => $source, 'chunk_count' => 0, 'percent' => $this->computePercent($state, $complete, count($keys))];
            }
            $classification = $this->classificationId($definition['classification']);
            foreach ($rows as $row) {
                $key = $this->sourceKey($source, $row);
                try {
                    $mapped = $this->mapRecord($source, $row);
                    $mapped['citizen'] = $this->sanitizeMappedPerson($mapped['citizen']);
                    if ($mapped['source_id'] === '' || $mapped['citizen']['first_name'] === '' || $mapped['citizen']['last_name'] === '') {
                        $result['skipped']++;
                    } else {
                        $created = $this->syncRecord($source, $mapped, $classification, $actorId);
                        $result[$created ? 'created' : 'updated']++;
                    }
                } catch (\Throwable $exception) {
                    $result['failed']++;
                    log_message('error', 'CIMS module sync failed for {source}: {message}', ['source' => $source, 'message' => $exception->getMessage()]);
                }
                $state['cursor'] = $key;
                $state['scanned']++;
                $result['scanned'] = (int) ($result['scanned'] ?? 0) + 1;
            }
            if (count($rows) < $limit) {
                $result['status'] = 'complete';
                $state['source_index']++;
                $state['cursor'] = '';
            }
        } catch (\Throwable $exception) {
            $result['status'] = 'error';
            $result['error'] = 'Source could not be processed. Check the application log.';
            log_message('error', 'CIMS module source {source} unavailable: {message}', ['source' => $source, 'message' => $exception->getMessage()]);
            $state['source_index']++;
            $state['cursor'] = '';
        }
        $complete = $state['source_index'] >= count($keys);
        return ['state' => $state, 'complete' => $complete, 'source' => $source, 'chunk_count' => count($rows ?? []), 'percent' => $this->computePercent($state, $complete, count($keys))];
    }

    private function computePercent(array $state, bool $complete, int $sourceCount): int
    {
        if ($complete) {
            return 100;
        }
        $total = (int) ($state['total'] ?? 0);
        if ($total > 0) {
            return min(99, max(0, (int) round(((int) ($state['scanned'] ?? 0) / $total) * 100)));
        }
        return min(99, max(0, (int) round(((int) ($state['source_index'] ?? 0) / max(1, $sourceCount)) * 100)));
    }

    private function sourceTotal(string $source): int
    {
        try {
            if ($source === 'waterworks') {
                return $this->db->tableExists('waterworks_customers')
                    ? (int) $this->db->table('waterworks_customers')->countAllResults()
                    : 0;
            }
            if ($source === 'business') {
                return $this->db->tableExists('business_establishments')
                    ? (int) $this->db->table('business_establishments')->countAllResults()
                    : 0;
            }
            if ($source === 'hr') {
                return $this->hr->hasEmployeeSchema() ? (int) ($this->hr->getSummary()['total'] ?? 0) : 0;
            }
        } catch (\Throwable) {
            return 0;
        }
        return 0;
    }

    private function sourceDefinitions(): array
    {
        return [
            'waterworks' => ['label' => 'Waterworks consumers', 'classification' => 'waterworks_consumer'],
            'business' => ['label' => 'Business establishment owners', 'classification' => 'business_establishment_owner'],
            'hr' => ['label' => 'HR employees', 'classification' => 'hr_employee'],
        ];
    }

    private function sourceRowsPage(string $source, string $cursor, int $limit): ?array
    {
        if ($source === 'waterworks') {
            if (! $this->db->tableExists('waterworks_customers')) return null;
            $builder = $this->db->table('waterworks_customers')->select('account_number, first_name, middle_name, last_name, civil_status, purok, barangay, contact_number');
            if ($cursor !== '') $builder->where('account_number >', $cursor);
            return $builder->orderBy('account_number', 'ASC')->limit(min(100, max(1, $limit)))->get()->getResultArray();
        }
        if ($source === 'business') {
            if (! $this->db->tableExists('business_establishments')) return null;
            $builder = $this->db->table('business_establishments')->select('id, first_name, middle_name, last_name, extension_name, sex, owner_address, contact_number');
            if ($cursor !== '') $builder->where('id >', (int) $cursor);
            return $builder->orderBy('id', 'ASC')->limit(min(100, max(1, $limit)))->get()->getResultArray();
        }
        if (! $this->hr->hasEmployeeSchema()) return null;
        return $this->hr->getEmployeesPage($cursor, min(100, max(1, $limit)));
    }

    private function sourceKey(string $source, array $row): string
    {
        return $source === 'waterworks' ? (string) ($row['account_number'] ?? '')
            : ($source === 'business' ? (string) ($row['id'] ?? '') : (string) ($row['empNumber'] ?? ''));
    }

    private function mapRecord(string $source, array $row): array
    {
        if ($source === 'waterworks') {
            $barangay = trim((string) ($row['barangay'] ?? ''));
            return ['source_id' => trim((string) ($row['account_number'] ?? '')), 'citizen' => [
                'first_name' => trim((string) ($row['first_name'] ?? '')), 'middle_name' => trim((string) ($row['middle_name'] ?? '')),
                'last_name' => trim((string) ($row['last_name'] ?? '')), 'civil_status' => trim((string) ($row['civil_status'] ?? '')),
                'contact_value' => trim((string) ($row['contact_number'] ?? '')), 'contact_type' => 'phone', 'barangay_name' => $barangay,
                'purok' => trim((string) ($row['purok'] ?? '')),
            ]];
        }
        if ($source === 'business') {
            return ['source_id' => (string) (int) ($row['id'] ?? 0), 'citizen' => [
                'first_name' => trim((string) ($row['first_name'] ?? '')), 'middle_name' => trim((string) ($row['middle_name'] ?? '')),
                'last_name' => trim((string) ($row['last_name'] ?? '')), 'suffix' => trim((string) ($row['extension_name'] ?? '')),
                'sex' => trim((string) ($row['sex'] ?? '')), 'contact_value' => trim((string) ($row['contact_number'] ?? '')),
                'contact_type' => 'phone', 'street' => trim((string) ($row['owner_address'] ?? '')),
            ]];
        }
        $phone = trim((string) ($row['Mobile'] ?? '')) ?: trim((string) ($row['telephone1'] ?? '')) ?: trim((string) ($row['telephone2'] ?? ''));
        $email = trim((string) ($row['email'] ?? ''));
        return ['source_id' => trim((string) ($row['empNumber'] ?? '')), 'citizen' => [
            'first_name' => trim((string) ($row['firstname'] ?? '')), 'middle_name' => trim((string) ($row['middlename'] ?? '')),
            'last_name' => trim((string) ($row['surname'] ?? '')), 'suffix' => trim((string) ($row['nameExtension'] ?? '')),
            'sex' => trim((string) ($row['sex'] ?? '')), 'occupation' => trim((string) ($row['positionDesc'] ?? '')),
            'contact_value' => $phone ?: $email, 'contact_type' => $phone ? 'phone' : 'email', 'secondary_email' => $email,
        ]];
    }

    private function sanitizeMappedPerson(array $person): array
    {
        foreach (['first_name' => 100, 'middle_name' => 100, 'last_name' => 100, 'suffix' => 30, 'sex' => 30, 'civil_status' => 40, 'occupation' => 120, 'purok' => 120, 'street' => 180] as $field => $limit) {
            if (isset($person[$field])) $person[$field] = mb_substr(trim((string) $person[$field]), 0, $limit);
        }
        if (! empty($person['contact_value'])) {
            $value = trim((string) $person['contact_value']);
            $valid = ($person['contact_type'] ?? 'phone') === 'email'
                ? filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                : preg_match('/^[+0-9 ()-]{7,30}$/', $value) === 1;
            if ($valid) $person['contact_value'] = $value;
            else unset($person['contact_value']);
        }
        if (! empty($person['secondary_email']) && filter_var($person['secondary_email'], FILTER_VALIDATE_EMAIL) === false) unset($person['secondary_email']);
        return $person;
    }

    private function syncRecord(string $source, array $mapped, int $classificationId, int $actorId): bool
    {
        $person = $mapped['citizen'];
        $this->db->transBegin();
        try {
            $link = $this->db->table('cims_module_sync_links')->where(['source_module' => $source, 'source_id' => $mapped['source_id']])->get()->getRowArray();
            if ($link === null) {
                if (! empty($person['barangay_name'])) {
                    $barangay = $this->db->table('cims_barangays')->where('active', 1)->groupStart()->where('name', $person['barangay_name'])->orWhere('official_code', $person['barangay_name'])->groupEnd()->get()->getRowArray();
                    if ($barangay !== null) $person['barangay_id'] = (int) $barangay['id'];
                }
                unset($person['barangay_name'], $person['secondary_email']);
                $citizenId = $this->registry->registerCitizen($person, $actorId, 'import');
                $now = gmdate('Y-m-d H:i:s');
                $this->db->table('cims_module_sync_links')->insert(['source_module' => $source, 'source_id' => $mapped['source_id'], 'citizen_id' => $citizenId, 'created_at' => $now]);
                if (! empty($mapped['citizen']['secondary_email'])) $this->registry->upsertSyncedContact($citizenId, 'email', $mapped['citizen']['secondary_email']);
                $this->assignSourceClassification($citizenId, $classificationId, $now);
                if (! $this->db->transStatus()) throw new RuntimeException('The citizen and source link could not be saved.');
                $this->db->transCommit();
                return true;
            }

            $citizenId = (int) $link['citizen_id'];
            $citizen = $this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->get()->getRowArray();
            if ($citizen === null) throw new RuntimeException('The linked CIMS citizen is no longer active.');
            $updates = [];
            foreach (['first_name', 'middle_name', 'last_name', 'suffix', 'sex', 'civil_status', 'occupation'] as $field) {
                if (! empty($person[$field])) $updates[$field] = $person[$field];
            }
            if ($updates !== []) {
                $updates['updated_by'] = $actorId;
                $updates['updated_at'] = gmdate('Y-m-d H:i:s');
                $updates['version'] = ((int) $citizen['version']) + 1;
                $this->db->table('cims_citizens')->where('id', $citizenId)->update($updates);
            }
            if (! empty($person['contact_value'])) $this->registry->upsertSyncedContact($citizenId, $person['contact_type'], $person['contact_value']);
            if (! empty($person['secondary_email'])) $this->registry->upsertSyncedContact($citizenId, 'email', $person['secondary_email']);
            $this->syncAddress($citizenId, $person);
            $this->assignSourceClassification($citizenId, $classificationId, gmdate('Y-m-d H:i:s'));
            $this->db->table('cims_module_sync_links')->where('id', $link['id'])->update(['updated_at' => gmdate('Y-m-d H:i:s')]);
            if (! $this->db->transStatus()) throw new RuntimeException('The linked citizen could not be updated.');
            $this->db->transCommit();
            return false;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function assignSourceClassification(int $citizenId, int $classificationId, string $now): void
    {
        $exists = $this->db->table('cims_citizen_classifications')->where([
            'citizen_id' => $citizenId, 'classification_id' => $classificationId, 'valid_to' => null,
        ])->countAllResults() > 0;
        if (! $exists) {
            $this->db->table('cims_citizen_classifications')->insert([
                'citizen_id' => $citizenId, 'classification_id' => $classificationId, 'verification_status' => 'unverified',
                'source' => 'module_sync', 'valid_from' => date('Y-m-d'), 'created_at' => $now,
            ]);
        }
    }

    private function syncAddress(int $citizenId, array $person): void
    {
        $addressData = [];
        foreach (['purok', 'street'] as $field) if (! empty($person[$field])) $addressData[$field] = $person[$field];
        if (! empty($person['barangay_name'])) {
            $barangay = $this->db->table('cims_barangays')->where('active', 1)->groupStart()->where('name', $person['barangay_name'])->orWhere('official_code', $person['barangay_name'])->groupEnd()->get()->getRowArray();
            if ($barangay !== null) $addressData['barangay_id'] = (int) $barangay['id'];
        }
        if ($addressData === []) return;
        $current = $this->db->table('cims_citizen_addresses')->where(['citizen_id' => $citizenId, 'is_current' => 1])->get()->getRowArray();
        $now = gmdate('Y-m-d H:i:s');
        if ($current === null) {
            $this->db->table('cims_addresses')->insert($addressData + ['created_at' => $now]);
            $this->db->table('cims_citizen_addresses')->insert([
                'citizen_id' => $citizenId, 'address_id' => (int) $this->db->insertID(), 'address_type' => 'residential',
                'valid_from' => date('Y-m-d'), 'is_current' => 1, 'created_at' => $now,
            ]);
            return;
        }
        $this->db->table('cims_addresses')->where('id', $current['address_id'])->update($addressData + ['updated_at' => $now]);
    }

    private function classificationId(string $code): int
    {
        $row = $this->db->table('cims_classifications x')->select('x.id')->join('cims_classification_groups g', 'g.id = x.group_id')
            ->where(['g.code' => 'source_module', 'x.code' => $code, 'g.active' => 1, 'x.active' => 1])->get()->getRowArray();
        if ($row === null) throw new RuntimeException('CIMS source module classifications are missing. Apply the latest migration.');
        return (int) $row['id'];
    }
}
