<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use InvalidArgumentException;
use RuntimeException;

class CimsCbmsImportService
{
    private const RELATION_MAP = [
        1 => 'head',
        2 => 'spouse',
        3 => 'child',
        4 => 'child',
        5 => 'child',
        6 => 'child',
        7 => 'relative',
        8 => 'relative',
        9 => 'relative',
        10 => 'relative',
        11 => 'parent',
        12 => 'parent',
        13 => 'relative',
        14 => 'relative',
        15 => 'relative',
        16 => 'relative',
        17 => 'relative',
        18 => 'relative',
        19 => 'relative',
        20 => 'relative',
        21 => 'relative',
        22 => 'relative',
        23 => 'relative',
        24 => 'non_relative',
        25 => 'non_relative',
        26 => 'non_relative',
    ];

    private const MARITAL_MAP = [
        1 => 'Single',
        2 => 'Married',
        3 => 'Common Law',
        4 => 'Widowed',
        5 => 'Divorced',
        6 => 'Separated',
        7 => 'Annulled',
    ];

    private const HGC_GROUP_MAP = [
        0 => 'No grade completed',
        1 => 'Early childhood education',
        2 => 'Elementary level',
        3 => 'Elementary graduate',
        4 => 'Junior high school level',
        5 => 'Junior high school graduate',
        6 => 'Senior high school level',
        7 => 'Senior high school graduate',
        8 => 'Post-secondary non-tertiary level',
        9 => 'Post-secondary non-tertiary graduate',
        10 => 'Short-cycle tertiary level',
        11 => 'Short-cycle tertiary graduate',
        12 => 'College level',
        13 => 'College graduate',
        14 => 'Masteral level',
        15 => 'Masteral graduate',
        16 => 'Doctoral level',
        17 => 'Doctoral graduate',
    ];

    private CimsRegistryService $registry;
    private CitizenNumberService $numbers;
    private CimsAuditService $audit;
    /** @var array<string, int> */
    private array $barangayCache = [];

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->registry = new CimsRegistryService($this->db);
        $this->numbers = new CitizenNumberService($this->db);
        $this->audit = new CimsAuditService($this->db);
    }

    /**
     * Import CBMS households and residents from exported CSV files.
     *
     * @return array<string, mixed>
     */
    public function importFromCsvFiles(string $householdsCsvPath, string $residentsCsvPath, int $actorId): array
    {
        return $this->importRecords(
            $this->streamCsv($householdsCsvPath, ['uuid']),
            $this->streamCsv($residentsCsvPath, ['a01_first_name', 'a01_last_name']),
            $actorId,
            'csv'
        );
    }

    /**
     * Pull CBMS households and residents from the cbms-nextjs integrations API.
     *
     * @return array<string, mixed>
     */
    public function syncFromApi(string $baseUrl, string $apiKey, ?string $municipalityCode, int $actorId, ?string $barangayCode = null): array
    {
        $baseUrl = rtrim(trim($baseUrl), '/');
        if ($baseUrl === '' || trim($apiKey) === '') {
            throw new InvalidArgumentException('Configure the CBMS API base URL and API key before syncing from CBMS API.');
        }
        return $this->importRecords(
            $this->streamApiPages($baseUrl, $apiKey, 'households', $municipalityCode, $barangayCode),
            $this->streamApiPages($baseUrl, $apiKey, 'residents', $municipalityCode, $barangayCode),
            $actorId,
            'api'
        );
    }

    /**
     * Verify connectivity and dataset access against the cbms-nextjs integrations API.
     *
     * @return array{ok: bool, households_sample: int, residents_sample: int}
     */
    public function testApiConnection(string $baseUrl, string $apiKey, ?string $municipalityCode = null, ?string $barangayCode = null): array
    {
        $baseUrl = rtrim(trim($baseUrl), '/');
        if ($baseUrl === '' || trim($apiKey) === '') {
            throw new InvalidArgumentException('Enter both the CBMS API base URL and API key to test the connection.');
        }
        $hh = $this->fetchApiPage($baseUrl, $apiKey, 'households', $municipalityCode, $barangayCode, null, 1);
        $res = $this->fetchApiPage($baseUrl, $apiKey, 'residents', $municipalityCode, $barangayCode, null, 1);
        return [
            'ok' => true,
            'households_sample' => count($hh['data']),
            'residents_sample' => count($res['data']),
        ];
    }

    /**
     * Import normalized CBMS household and resident rows into CIMS.
     *
     * @param iterable<int|string, array<string, mixed>> $households
     * @param iterable<int|string, array<string, mixed>> $residents
     * @return array<string, mixed>
     */
    public function importRecords(iterable $households, iterable $residents, int $actorId, string $channel = 'csv'): array
    {
        $stats = [
            'households_created' => 0,
            'households_updated' => 0,
            'citizens_created' => 0,
            'citizens_updated' => 0,
            'memberships_linked' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        $classificationId = $this->cbmsClassificationId();
        $householdMap = [];
        $householdAddressMap = [];

        foreach ($households as $index => $row) {
            $uuid = trim((string) ($row['uuid'] ?? ''));
            if ($uuid === '') {
                $stats['skipped']++;
                continue;
            }
            try {
                $result = $this->upsertHousehold($row, $actorId);
                $householdMap[$uuid] = $result['household_id'];
                $householdAddressMap[$uuid] = $result['address'];
                $stats[$result['created'] ? 'households_created' : 'households_updated']++;
            } catch (\Throwable $exception) {
                $stats['failed']++;
                if (count($stats['errors']) < 20) {
                    $stats['errors'][] = 'Household row ' . ($index + 1) . ': ' . $exception->getMessage();
                }
            }
        }

        foreach ($residents as $index => $row) {
            $firstName = trim((string) ($row['a01_first_name'] ?? ''));
            $lastName = trim((string) ($row['a01_last_name'] ?? ''));
            if ($firstName === '' || $lastName === '') {
                $stats['skipped']++;
                continue;
            }
            try {
                $hhUuid = trim((string) ($row['household_uuid'] ?? ''));
                $hhId = $hhUuid !== '' ? ($householdMap[$hhUuid] ?? $this->findLinkedHouseholdId($hhUuid)) : null;
                $hhAddress = $hhUuid !== '' ? ($householdAddressMap[$hhUuid] ?? []) : [];
                $result = $this->upsertResident($row, $hhId, $hhAddress, $classificationId, $actorId);
                $stats[$result['created'] ? 'citizens_created' : 'citizens_updated']++;
                if ($result['membership_linked']) {
                    $stats['memberships_linked']++;
                }
            } catch (\Throwable $exception) {
                $stats['failed']++;
                if (count($stats['errors']) < 20) {
                    $stats['errors'][] = 'Resident row ' . ($index + 1) . ': ' . $exception->getMessage();
                }
            }
        }

        $this->audit->record($actorId, 'cims.cbms_imported', 'system', null, [
            'channel' => $channel,
            'households_created' => $stats['households_created'],
            'households_updated' => $stats['households_updated'],
            'citizens_created' => $stats['citizens_created'],
            'citizens_updated' => $stats['citizens_updated'],
            'memberships_linked' => $stats['memberships_linked'],
            'skipped' => $stats['skipped'],
            'failed' => $stats['failed'],
        ]);

        return $stats;
    }

    /**
     * @return array{household_id: int, created: bool, address: array<string, mixed>}
     */
    private function upsertHousehold(array $row, int $actorId): array
    {
        $uuid = mb_substr(trim((string) $row['uuid']), 0, 64);
        $barangayId = $this->resolveBarangayId((string) ($row['barangay_code'] ?? ''));
        $purok = $this->truncate($row['address_sitio_purok'] ?? null, 120);
        $streetParts = array_filter([
            trim((string) ($row['address_street_name'] ?? '')),
            trim((string) ($row['address_subdivision_or_village'] ?? '')),
        ]);
        $street = $this->truncate(implode(', ', $streetParts), 180);
        $houseNoParts = array_filter([
            trim((string) ($row['address_house_number'] ?? '')),
            trim((string) ($row['address_block_or_lot_number'] ?? '')),
        ]);
        $houseNo = $this->truncate(implode(' / ', $houseNoParts), 60);

        $headName = trim(implode(' ', array_filter([
            trim((string) ($row['head_first_name'] ?? '')),
            trim((string) ($row['head_middle_name'] ?? '')),
            trim((string) ($row['head_last_name'] ?? '')),
            trim((string) ($row['head_suffix'] ?? '')),
        ])));
        $husn = $this->truncate($row['husn'] ?? null, 30);
        $hsn = $this->truncate($row['hsn'] ?? null, 30);
        $label = $headName !== '' ? $headName : trim('CBMS ' . implode('/', array_filter([$husn, $hsn])));
        if ($label === '') {
            $label = 'CBMS ' . mb_substr($uuid, 0, 24);
        }
        $label = mb_substr($label, 0, 160);

        $householdFields = [
            'reference_label' => $label,
            'electricity_access' => $this->mapYesNo($row['o11_electricity'] ?? null),
            'internet_access' => $this->mapYesNo($row['k01_internet_access'] ?? null),
            'housing_tenure' => $this->truncate($row['o03_tenure_status'] ?? null, 60),
            'structure_type' => $this->truncate($row['o01_type_of_building'] ?? null, 60),
            'water_source' => $this->truncate($row['n01_main_water'] ?? null, 80),
            'sanitation_facility' => $this->truncate($row['n08_toilet_facility'] ?? null, 80),
        ];

        $address = [
            'barangay_id' => $barangayId,
            'purok' => $purok,
            'street' => $street,
            'house_no' => $houseNo,
        ];

        $this->db->transBegin();
        try {
            $now = gmdate('Y-m-d H:i:s');
            $link = $this->db->table('cims_cbms_household_links')->where('cbms_household_uuid', $uuid)->get()->getRowArray();

            if ($link === null) {
                $addressId = $this->insertAddress($address, $now);
                $householdNo = $this->numbers->next('household', (string) env('CIMS_HOUSEHOLD_PREFIX', 'HH'));
                $this->db->table('cims_households')->insert($householdFields + [
                    'household_no' => $householdNo,
                    'dwelling_address_id' => $addressId,
                    'verification_status' => 'unverified',
                    'status' => 'active',
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $householdId = (int) $this->db->insertID();
                $this->db->table('cims_cbms_household_links')->insert([
                    'cbms_household_uuid' => $uuid,
                    'household_id' => $householdId,
                    'husn' => $husn,
                    'hsn' => $hsn,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $this->recordHouseholdHistory($householdId, 'household.cbms_imported', $actorId, $now);
                $this->saveHouseholdLocation($householdId, $row, $actorId, $now);
                if (! $this->db->transStatus()) {
                    throw new RuntimeException('Failed to save CBMS household.');
                }
                $this->db->transCommit();
                return ['household_id' => $householdId, 'created' => true, 'address' => $address];
            }

            $householdId = (int) $link['household_id'];
            $existing = $this->db->table('cims_households')->where('id', $householdId)->get()->getRowArray();
            if ($existing === null) {
                throw new RuntimeException('Linked CIMS household no longer exists.');
            }
            $this->db->table('cims_households')->where('id', $householdId)->update($householdFields + [
                'status' => 'active',
                'updated_by' => $actorId,
                'updated_at' => $now,
                'version' => ((int) $existing['version']) + 1,
            ]);
            if (! empty($existing['dwelling_address_id'])) {
                $this->db->table('cims_addresses')->where('id', $existing['dwelling_address_id'])->update(array_filter($address, static fn ($v) => $v !== null) + ['updated_at' => $now]);
            }
            $this->db->table('cims_cbms_household_links')->where('id', $link['id'])->update([
                'husn' => $husn,
                'hsn' => $hsn,
                'updated_at' => $now,
            ]);
            $this->saveHouseholdLocation($householdId, $row, $actorId, $now);
            if (! $this->db->transStatus()) {
                throw new RuntimeException('Failed to update CBMS household.');
            }
            $this->db->transCommit();
            return ['household_id' => $householdId, 'created' => false, 'address' => $address];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $householdAddress
     * @return array{citizen_id: int, created: bool, membership_linked: bool}
     */
    private function upsertResident(array $row, ?int $householdId, array $householdAddress, int $classificationId, int $actorId): array
    {
        $sourceId = $this->residentSourceId($row);
        $barangayId = $this->resolveBarangayId((string) ($row['barangay_code'] ?? '')) ?? ($householdAddress['barangay_id'] ?? null);

        $citizenData = [
            'first_name' => $this->truncate($row['a01_first_name'] ?? '', 100) ?? '',
            'middle_name' => $this->truncate($row['a01_middle_name'] ?? null, 100),
            'last_name' => $this->truncate($row['a01_last_name'] ?? '', 100) ?? '',
            'suffix' => $this->truncate($row['a01_suffix'] ?? null, 30),
            'birth_date' => $this->parseBirthDate($row),
            'sex' => $this->mapSex($row['a03_sex'] ?? null),
            'civil_status' => $this->mapMaritalStatus($row['a07_marital_status'] ?? null),
            'nationality' => $this->mapCitizenship($row['c01_citizenship'] ?? null),
            'educational_attainment' => $this->mapEducation($row),
            'residency_status' => 'permanent',
            'barangay_id' => $barangayId,
            'purok' => $householdAddress['purok'] ?? null,
            'street' => $householdAddress['street'] ?? null,
            'house_no' => $householdAddress['house_no'] ?? null,
        ];

        $this->db->transBegin();
        try {
            $now = gmdate('Y-m-d H:i:s');
            $link = $this->db->table('cims_module_sync_links')
                ->where(['source_module' => 'cbms', 'source_id' => $sourceId])
                ->get()->getRowArray();

            $created = false;
            if ($link === null) {
                $citizenId = $this->registry->registerCitizen($citizenData, $actorId, 'cbms');
                $this->db->table('cims_module_sync_links')->insert([
                    'source_module' => 'cbms',
                    'source_id' => $sourceId,
                    'citizen_id' => $citizenId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $created = true;
            } else {
                $citizenId = (int) $link['citizen_id'];
                $existing = $this->db->table('cims_citizens')->where('id', $citizenId)->get()->getRowArray();
                if ($existing === null) {
                    throw new RuntimeException('Linked CIMS citizen record was not found.');
                }
                $this->db->table('cims_citizens')->where('id', $citizenId)->update([
                    'first_name' => $citizenData['first_name'],
                    'middle_name' => $citizenData['middle_name'],
                    'last_name' => $citizenData['last_name'],
                    'suffix' => $citizenData['suffix'],
                    'birth_date' => $citizenData['birth_date'] ?? $existing['birth_date'],
                    'sex' => $citizenData['sex'] ?? $existing['sex'],
                    'civil_status' => $citizenData['civil_status'] ?? $existing['civil_status'],
                    'nationality' => $citizenData['nationality'],
                    'educational_attainment' => $citizenData['educational_attainment'] ?? $existing['educational_attainment'],
                    'record_source' => 'cbms',
                    'record_status' => 'active',
                    'updated_by' => $actorId,
                    'updated_at' => $now,
                    'version' => ((int) $existing['version']) + 1,
                ]);
                $this->syncCitizenAddress($citizenId, $citizenData, $now);
                $this->db->table('cims_module_sync_links')->where('id', $link['id'])->update(['updated_at' => $now]);
            }

            $this->assignCbmsClassification($citizenId, $classificationId, $now);

            $membershipLinked = false;
            if ($householdId !== null) {
                $relationship = $this->mapRelationship($row['a02_relation_to_hh_head'] ?? null);
                $membershipLinked = $this->linkHouseholdMember($householdId, $citizenId, $relationship, $actorId, $now);
            }

            if (! $this->db->transStatus()) {
                throw new RuntimeException('Failed to save CBMS resident.');
            }
            $this->db->transCommit();
            return ['citizen_id' => $citizenId, 'created' => $created, 'membership_linked' => $membershipLinked];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function linkHouseholdMember(int $householdId, int $citizenId, string $relationship, int $actorId, string $now): bool
    {
        $today = Time::now('Asia/Manila')->toDateString();
        $active = $this->db->table('cims_household_members')
            ->where(['citizen_id' => $citizenId, 'is_primary' => 1, 'left_at' => null])
            ->orderBy('id', 'DESC')->get()->getRowArray();

        $linked = false;
        if ($active === null) {
            $this->db->table('cims_household_members')->insert([
                'household_id' => $householdId,
                'citizen_id' => $citizenId,
                'relationship_type' => $relationship,
                'joined_at' => $today,
                'is_primary' => 1,
                'created_by' => $actorId,
                'created_at' => $now,
            ]);
            $linked = true;
        } elseif ((int) $active['household_id'] !== $householdId) {
            $this->db->table('cims_household_members')->where('id', $active['id'])->update(['left_at' => $today]);
            $this->db->table('cims_household_members')->insert([
                'household_id' => $householdId,
                'citizen_id' => $citizenId,
                'relationship_type' => $relationship,
                'joined_at' => $today,
                'is_primary' => 1,
                'created_by' => $actorId,
                'created_at' => $now,
            ]);
            $linked = true;
        } elseif ($active['relationship_type'] !== $relationship) {
            $this->db->table('cims_household_members')->where('id', $active['id'])->update(['relationship_type' => $relationship]);
            $linked = true;
        }

        if ($relationship === 'head') {
            $this->db->table('cims_households')
                ->where('id', $householdId)
                ->update(['head_citizen_id' => $citizenId, 'updated_by' => $actorId, 'updated_at' => $now]);
        }

        return $linked;
    }

    private function assignCbmsClassification(int $citizenId, int $classificationId, string $now): void
    {
        $exists = $this->db->table('cims_citizen_classifications')->where([
            'citizen_id' => $citizenId,
            'classification_id' => $classificationId,
            'valid_to' => null,
        ])->countAllResults() > 0;

        if (! $exists) {
            $this->db->table('cims_citizen_classifications')->insert([
                'citizen_id' => $citizenId,
                'classification_id' => $classificationId,
                'verification_status' => 'unverified',
                'source' => 'cbms_import',
                'valid_from' => date('Y-m-d'),
                'created_at' => $now,
            ]);
        }
    }

    private function syncCitizenAddress(int $citizenId, array $addressData, string $now): void
    {
        $payload = array_filter([
            'barangay_id' => $addressData['barangay_id'] ?? null,
            'purok' => $addressData['purok'] ?? null,
            'street' => $addressData['street'] ?? null,
            'house_no' => $addressData['house_no'] ?? null,
        ], static fn ($v) => $v !== null);

        if ($payload === []) {
            return;
        }

        $current = $this->db->table('cims_citizen_addresses')->where(['citizen_id' => $citizenId, 'is_current' => 1])->get()->getRowArray();
        if ($current === null) {
            $addressId = $this->insertAddress($payload, $now);
            $this->db->table('cims_citizen_addresses')->insert([
                'citizen_id' => $citizenId,
                'address_id' => $addressId,
                'address_type' => 'residential',
                'valid_from' => Time::now('Asia/Manila')->toDateString(),
                'is_current' => 1,
                'created_at' => $now,
            ]);
            return;
        }

        $this->db->table('cims_addresses')->where('id', $current['address_id'])->update($payload + ['updated_at' => $now]);
    }

    private function insertAddress(array $address, string $now): int
    {
        $this->db->table('cims_addresses')->insert([
            'barangay_id' => $address['barangay_id'] ?? null,
            'purok' => $address['purok'] ?? null,
            'street' => $address['street'] ?? null,
            'house_no' => $address['house_no'] ?? null,
            'municipality' => 'Paete',
            'province' => 'Laguna',
            'country' => 'Philippines',
            'created_at' => $now,
        ]);
        return (int) $this->db->insertID();
    }

    private function saveHouseholdLocation(int $householdId, array $row, int $actorId, string $now): void
    {
        if (! $this->db->tableExists('cims_household_locations')) {
            return;
        }
        $lat = isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null;
        $lng = isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null;
        if ($lat === null || $lng === null || ! is_finite($lat) || ! is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) {
            return;
        }
        $latest = $this->db->table('cims_household_locations')
            ->where('household_id', $householdId)
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if ($latest !== null && abs((float) $latest['latitude'] - $lat) < 0.000001 && abs((float) $latest['longitude'] - $lng) < 0.000001) {
            return;
        }
        $this->db->table('cims_household_locations')->insert([
            'household_id' => $householdId,
            'latitude' => $lat,
            'longitude' => $lng,
            'visibility' => 'restricted',
            'recorded_by' => $actorId,
            'created_at' => $now,
        ]);
    }

    private function recordHouseholdHistory(int $householdId, string $eventType, int $actorId, string $now): void
    {
        if (! $this->db->tableExists('cims_household_history')) {
            return;
        }
        $household = $this->db->table('cims_households')->where('id', $householdId)->get()->getRowArray();
        if ($household === null) {
            return;
        }
        unset($household['created_by'], $household['updated_by']);
        $this->db->table('cims_household_history')->insert([
            'household_id' => $householdId,
            'event_type' => $eventType,
            'previous_snapshot' => null,
            'new_snapshot' => json_encode(['household' => $household, 'members' => []], JSON_THROW_ON_ERROR),
            'actor_id' => $actorId,
            'event_at' => $now,
        ]);
    }

    private function findLinkedHouseholdId(string $uuid): ?int
    {
        $row = $this->db->table('cims_cbms_household_links')->select('household_id')->where('cbms_household_uuid', $uuid)->get()->getRowArray();
        return $row !== null ? (int) $row['household_id'] : null;
    }

    private function resolveBarangayId(string $code): ?int
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }
        if (isset($this->barangayCache[$code])) {
            return $this->barangayCache[$code];
        }
        $row = $this->db->table('cims_barangays')
            ->select('id')
            ->where('active', 1)
            ->groupStart()->where('official_code', $code)->orWhere('name', $code)->groupEnd()
            ->get()->getRowArray();
        if ($row === null) {
            return null;
        }
        return $this->barangayCache[$code] = (int) $row['id'];
    }

    private function cbmsClassificationId(): int
    {
        $row = $this->db->table('cims_classifications x')
            ->select('x.id')
            ->join('cims_classification_groups g', 'g.id = x.group_id')
            ->where(['g.code' => 'source_module', 'x.code' => 'cbms_resident', 'g.active' => 1, 'x.active' => 1])
            ->get()->getRowArray();
        if ($row === null) {
            throw new RuntimeException('CBMS resident classification is missing. Apply the latest CIMS migration.');
        }
        return (int) $row['id'];
    }

    private function residentSourceId(array $row): string
    {
        $uuid = trim((string) ($row['uuid'] ?? ''));
        if ($uuid !== '') {
            return mb_substr($uuid, 0, 255);
        }
        $parts = array_filter([
            trim((string) ($row['municipality_code'] ?? '')),
            trim((string) ($row['household_uuid'] ?? '')),
            trim((string) ($row['line_no'] ?? '')),
            trim((string) ($row['id'] ?? '')),
        ], static fn ($v) => $v !== '');
        if ($parts !== []) {
            return mb_substr(implode(':', $parts), 0, 255);
        }
        throw new InvalidArgumentException('CBMS resident row is missing a stable identifier.');
    }

    private function mapRelationship(mixed $value): string
    {
        $code = is_numeric($value) ? (int) $value : 0;
        return self::RELATION_MAP[$code] ?? 'member';
    }

    private function mapSex(mixed $value): ?string
    {
        return match (is_numeric($value) ? (int) $value : 0) {
            1 => 'Male',
            2 => 'Female',
            default => null,
        };
    }

    private function mapMaritalStatus(mixed $value): ?string
    {
        $code = is_numeric($value) ? (int) $value : 0;
        return self::MARITAL_MAP[$code] ?? null;
    }

    private function mapCitizenship(mixed $value): string
    {
        return match (is_numeric($value) ? (int) $value : 0) {
            3 => 'Foreign',
            4 => 'Stateless',
            default => 'Filipino',
        };
    }

    private function mapEducation(array $row): ?string
    {
        $text = $this->truncate($row['a11_hgc'] ?? null, 120);
        if ($text !== null) {
            return $text;
        }
        if (isset($row['a11_hgc_group']) && $row['a11_hgc_group'] !== '' && is_numeric($row['a11_hgc_group'])) {
            return self::HGC_GROUP_MAP[(int) $row['a11_hgc_group']] ?? null;
        }
        return null;
    }

    private function mapYesNo(mixed $value): ?string
    {
        return match (is_numeric($value) ? (int) $value : 0) {
            1 => 'yes',
            2 => 'no',
            default => null,
        };
    }

    private function parseBirthDate(array $row): ?string
    {
        $year = (int) ($row['a04_birthday_year'] ?? 0);
        $month = (int) ($row['a04_birthday_month'] ?? 0);
        $day = (int) ($row['a04_birthday_day'] ?? 0);
        if ($year < 1900 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }
        $formatted = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $formatted);
        if ($date === false || $date->format('Y-m-d') !== $formatted || $date > new \DateTimeImmutable('today')) {
            return null;
        }
        return $formatted;
    }

    private function truncate(mixed $value, int $limit): ?string
    {
        $str = trim((string) ($value ?? ''));
        return $str === '' ? null : mb_substr($str, 0, $limit);
    }

    /**
     * @param list<string> $requiredHeaders
     * @return \Generator<int, array<string, string>>
     */
    private function streamCsv(string $path, array $requiredHeaders): \Generator
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new InvalidArgumentException('The uploaded CBMS CSV file could not be read.');
        }
        try {
            $headers = fgetcsv($stream);
            if (! is_array($headers)) {
                throw new InvalidArgumentException('The uploaded CBMS CSV file is empty.');
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(static fn ($v) => strtolower(trim((string) $v)), $headers);
            foreach ($requiredHeaders as $required) {
                if (! in_array($required, $headers, true)) {
                    throw new InvalidArgumentException('CBMS CSV is missing required column: ' . $required . '.');
                }
            }
            while (($values = fgetcsv($stream)) !== false) {
                if ($values === [null] || $values === []) {
                    continue;
                }
                $row = [];
                foreach ($headers as $index => $header) {
                    if ($header !== '') {
                        $row[$header] = trim((string) ($values[$index] ?? ''));
                    }
                }
                yield $row;
            }
        } finally {
            fclose($stream);
        }
    }

    /**
     * @return \Generator<int, array<string, mixed>>
     */
    private function streamApiPages(string $baseUrl, string $apiKey, string $dataset, ?string $municipalityCode, ?string $barangayCode = null): \Generator
    {
        $cursor = null;
        do {
            $payload = $this->fetchApiPage($baseUrl, $apiKey, $dataset, $municipalityCode, $barangayCode, $cursor, 100);
            foreach ($payload['data'] as $item) {
                if (is_array($item)) {
                    yield $item;
                }
            }
            $hasMore = ! empty($payload['pagination']['hasMore']);
            $cursor = $hasMore && ! empty($payload['pagination']['nextCursor']) ? (string) $payload['pagination']['nextCursor'] : null;
            unset($payload);
        } while ($cursor !== null);
    }

    /**
     * @return array{data: list<mixed>, pagination: array<string, mixed>}
     */
    private function fetchApiPage(
        string $baseUrl,
        string $apiKey,
        string $dataset,
        ?string $municipalityCode,
        ?string $barangayCode,
        ?string $cursor,
        int $limit
    ): array {
        $query = ['limit' => $limit];
        if ($municipalityCode !== null && trim($municipalityCode) !== '') {
            $query['municipality'] = trim($municipalityCode);
        }
        if ($barangayCode !== null && trim($barangayCode) !== '') {
            $query['barangay'] = trim($barangayCode);
        }
        if ($cursor !== null) {
            $query['cursor'] = $cursor;
        }
        $url = $baseUrl . '/api/integrations/v1/' . $dataset . '?' . http_build_query($query);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                throw new RuntimeException('Unable to initialize HTTP client for CBMS API.');
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $apiKey,
                    'Accept: application/json',
                ],
            ]);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($body === false) {
                throw new RuntimeException('CBMS API connection error for ' . $dataset . ': ' . ($curlErr ?: 'Unknown error') . '.');
            }
        } else {
            $client = \Config\Services::curlrequest(['timeout' => 30, 'http_errors' => false], null, false);
            $response = $client->get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Accept' => 'application/json',
                ],
            ]);
            $status = $response->getStatusCode();
            $body = (string) $response->getBody();
        }

        $payload = json_decode((string) $body, true);
        unset($body);
        if ($status !== 200) {
            $detail = is_array($payload) && ! empty($payload['error']) ? (string) $payload['error'] : ('HTTP ' . $status);
            throw new RuntimeException('CBMS API request for ' . $dataset . ' failed: ' . $detail . '.');
        }
        if (! is_array($payload) || ! isset($payload['data']) || ! is_array($payload['data'])) {
            throw new RuntimeException('CBMS API returned an invalid response for ' . $dataset . '.');
        }
        return [
            'data' => $payload['data'],
            'pagination' => is_array($payload['pagination'] ?? null) ? $payload['pagination'] : [],
        ];
    }
}
