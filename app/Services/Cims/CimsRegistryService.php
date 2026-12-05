<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DomainException;
use InvalidArgumentException;
use CodeIgniter\HTTP\Files\UploadedFile;

class CimsRegistryService
{
    private CitizenNumberService $numbers;
    private CimsAuditService $audit;

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->numbers = new CitizenNumberService($this->db);
        $this->audit = new CimsAuditService($this->db);
    }

    public function registerCitizen(array $input, int $actorId, string $recordSource = 'admin', ?string $photoId = null): int
    {
        $this->validateCitizen($input);
        if (! in_array($recordSource, ['admin', 'import', 'cbms'], true)) {
            throw new InvalidArgumentException('Choose a valid citizen record source.');
        }
        $this->db->transBegin();
        try {
            $now = gmdate('Y-m-d H:i:s');
            $id = $this->numbers->next('citizen', (string) env('CIMS_CID_PREFIX', 'CIMS'));
            $this->db->table('cims_citizens')->insert([
                'cid' => $id,
                'uuid' => $this->uuid4(),
                'first_name' => trim($input['first_name']),
                'middle_name' => $this->nullable($input['middle_name'] ?? null),
                'last_name' => trim($input['last_name']),
                'suffix' => $this->nullable($input['suffix'] ?? null),
                'preferred_name' => $this->nullable($input['preferred_name'] ?? null),
                'birth_date' => $this->nullable($input['birth_date'] ?? null),
                'birth_place' => $this->nullable($input['birth_place'] ?? null),
                'sex' => $this->nullable($input['sex'] ?? null),
                'civil_status' => $this->nullable($input['civil_status'] ?? null),
                'nationality' => trim((string) ($input['nationality'] ?? 'Filipino')),
                'occupation' => $this->nullable($input['occupation'] ?? null),
                'educational_attainment' => $this->nullable($input['educational_attainment'] ?? null),
                'residency_status' => $input['residency_status'] ?? 'permanent',
                'record_source' => $recordSource,
                'photo_id' => $photoId,
                'created_by' => $actorId,
                'updated_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $citizenId = (int) $this->db->insertID();

            if (! empty($input['contact_value'])) {
                $this->saveContact($citizenId, (string) ($input['contact_type'] ?? 'phone'), (string) $input['contact_value']);
            }
            if ((int) ($input['barangay_id'] ?? 0) > 0 || $this->hasAddressInput($input)) {
                $addressId = $this->saveAddress($input);
                $this->db->table('cims_citizen_addresses')->insert([
                    'citizen_id' => $citizenId,
                    'address_id' => $addressId,
                    'address_type' => 'residential',
                    'valid_from' => Time::now('Asia/Manila')->toDateString(),
                    'is_current' => 1,
                    'created_at' => $now,
                ]);
            }

            $this->audit->record($actorId, 'citizen.created', 'citizen', $citizenId, ['cid' => $id]);
            $this->assertTransaction();
            $this->db->transCommit();
            return $citizenId;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function updateCitizen(int $citizenId, array $input, int $actorId, ?string $photoId = null): void
    {
        $this->validateCitizen($input);
        $citizen = $this->db->table('cims_citizens')->where('id', $citizenId)->where('record_status', 'active')->get()->getRowArray();
        if ($citizen === null) {
            throw new DomainException('Citizen record was not found.');
        }
        $expectedVersion = (int) ($input['version'] ?? 0);
        if ($expectedVersion < 1 || $expectedVersion !== (int) $citizen['version']) {
            throw new DomainException('This citizen record changed while you were editing it. Reload and try again.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $updates = [
                'first_name' => trim($input['first_name']),
                'middle_name' => $this->nullable($input['middle_name'] ?? null),
                'last_name' => trim($input['last_name']),
                'suffix' => $this->nullable($input['suffix'] ?? null),
                'preferred_name' => $this->nullable($input['preferred_name'] ?? null),
                'birth_date' => $this->nullable($input['birth_date'] ?? null),
                'birth_place' => $this->nullable($input['birth_place'] ?? null),
                'sex' => $this->nullable($input['sex'] ?? null),
                'civil_status' => $this->nullable($input['civil_status'] ?? null),
                'nationality' => trim((string) ($input['nationality'] ?? 'Filipino')),
                'occupation' => $this->nullable($input['occupation'] ?? null),
                'educational_attainment' => $this->nullable($input['educational_attainment'] ?? null),
                'residency_status' => $input['residency_status'] ?? 'permanent',
                'updated_by' => $actorId,
                'updated_at' => $now,
                'version' => ((int) $citizen['version']) + 1,
            ];
            if ($photoId !== null) {
                $updates['photo_id'] = $photoId;
            }
            $this->db->table('cims_citizens')->where('id', $citizenId)->where('version', $expectedVersion)->update($updates);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This citizen record changed while you were editing it. Reload and try again.');
            }
            $this->saveContact($citizenId, (string) ($input['contact_type'] ?? 'phone'), (string) ($input['contact_value'] ?? ''), true);
            if ($this->hasAddressInput($input)) {
                $currentAddress = $this->db->table('cims_citizen_addresses ca')->select('ca.*, a.barangay_id, a.purok, a.street, a.house_no, a.building, a.landmark, a.postal_code, a.municipality, a.province')
                    ->join('cims_addresses a', 'a.id = ca.address_id')->where('ca.citizen_id', $citizenId)->where('ca.is_current', 1)->get()->getRowArray();
                if ($currentAddress === null || $this->addressChanged($currentAddress, $input)) {
                    $addressId = $this->saveAddress($input);
                    if ($currentAddress !== null) {
                        $this->db->table('cims_citizen_addresses')->where('id', $currentAddress['id'])->update([
                            'is_current' => 0,
                            'valid_to' => Time::now('Asia/Manila')->toDateString(),
                        ]);
                    }
                    $this->db->table('cims_citizen_addresses')->insert([
                        'citizen_id' => $citizenId,
                        'address_id' => $addressId,
                        'address_type' => 'residential',
                        'valid_from' => Time::now('Asia/Manila')->toDateString(),
                        'is_current' => 1,
                        'created_at' => $now,
                    ]);
                }
            }
            $this->audit->record($actorId, 'citizen.updated', 'citizen', $citizenId, ['version' => (int) $citizen['version'] + 1]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /** Normalize an uploaded portrait to a 413 x 531 JPEG (35 x 45 mm at 300 DPI). */
    public function photoIdFromUpload(?UploadedFile $upload): ?string
    {
        if ($upload === null || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $upload->isValid() || $upload->hasMoved() || $upload->getSize() > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Choose a valid photo no larger than 5 MB.');
        }
        $mime = $upload->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
            throw new InvalidArgumentException('Photo ID must be a JPEG or PNG image.');
        }
        if (! function_exists('imagecreatefromstring')) {
            throw new InvalidArgumentException('Photo processing is unavailable on this server.');
        }
        $dimensions = @getimagesize($upload->getTempName());
        if ($dimensions === false || $dimensions[0] < 1 || $dimensions[1] < 1 || $dimensions[0] * $dimensions[1] > 25000000) {
            throw new InvalidArgumentException('Choose a valid photo image smaller than 25 megapixels.');
        }
        $source = @imagecreatefromstring((string) file_get_contents($upload->getTempName()));
        if ($source === false) {
            throw new InvalidArgumentException('The uploaded photo could not be read.');
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($upload->getTempName())['Orientation'] ?? 1;
            $rotation = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($rotation !== 0) {
                $oriented = imagerotate($source, $rotation, 0);
                if ($oriented !== false) {
                    imagedestroy($source);
                    $source = $oriented;
                }
            }
        }
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $targetWidth = 413;
        $targetHeight = 531;
        $targetRatio = $targetWidth / $targetHeight;
        $sourceRatio = $sourceWidth / $sourceHeight;
        if ($sourceRatio > $targetRatio) {
            $cropHeight = $sourceHeight;
            $cropWidth = (int) round($sourceHeight * $targetRatio);
            $sourceX = (int) floor(($sourceWidth - $cropWidth) / 2);
            $sourceY = 0;
        } else {
            $cropWidth = $sourceWidth;
            $cropHeight = (int) round($sourceWidth / $targetRatio);
            $sourceX = 0;
            $sourceY = (int) floor(($sourceHeight - $cropHeight) / 2);
        }
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefill($target, 0, 0, $white);
        imagecopyresampled($target, $source, 0, 0, $sourceX, $sourceY, $targetWidth, $targetHeight, $cropWidth, $cropHeight);
        ob_start();
        imagejpeg($target, null, 90);
        $photo = ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);
        if (! is_string($photo) || $photo === '') {
            throw new InvalidArgumentException('The uploaded photo could not be processed.');
        }
        return $photo;
    }

    public function archiveCitizen(int $citizenId, int $actorId): void
    {
        $row = $this->db->table('cims_citizens')->where('id', $citizenId)->where('record_status', 'active')->get()->getRowArray();
        if ($row === null) {
            throw new DomainException('Citizen record was not found.');
        }
        $this->db->transBegin();
        try {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('cims_citizens')->where('id', $citizenId)->where('version', $row['version'])->update([
                'record_status' => 'archived', 'archived_at' => $now, 'updated_by' => $actorId,
                'updated_at' => $now, 'version' => ((int) $row['version']) + 1,
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This citizen record changed while you were archiving it. Reload and try again.');
            }
            $memberships = $this->db->table('cims_household_members')->where('citizen_id', $citizenId)->where('left_at', null)->get()->getResultArray();
            foreach ($memberships as $membership) {
                $household = $this->db->table('cims_households')->where('id', $membership['household_id'])->get()->getRowArray();
                $this->db->table('cims_household_members')->where('id', $membership['id'])->update(['left_at' => Time::now('Asia/Manila')->toDateString()]);
                if ($household !== null) {
                    $headCitizenId = (int) ($household['head_citizen_id'] ?? 0) === $citizenId ? null : $household['head_citizen_id'];
                    $this->db->table('cims_households')->where('id', $household['id'])->where('version', $household['version'])->update([
                        'head_citizen_id' => $headCitizenId, 'updated_by' => $actorId,
                        'updated_at' => $now, 'version' => ((int) $household['version']) + 1,
                    ]);
                    $this->snapshotHousehold((int) $membership['household_id'], 'member.citizen_archived', $actorId, $this->snapshot($household));
                }
            }
            $this->audit->record($actorId, 'citizen.archived', 'citizen', $citizenId);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function createHousehold(array $input, int $actorId): int
    {
        if (trim((string) ($input['reference_label'] ?? '')) === '') {
            throw new InvalidArgumentException('Enter a household label.');
        }
        if (mb_strlen(trim((string) $input['reference_label'])) > 160) {
            throw new InvalidArgumentException('Household label must be 160 characters or fewer.');
        }
        $headId = (int) ($input['head_citizen_id'] ?? 0);
        if ($headId > 0 && ! $this->activeCitizenExists($headId)) {
            throw new InvalidArgumentException('Select an active citizen as the household head.');
        }
        $this->db->transBegin();
        try {
            $now = gmdate('Y-m-d H:i:s');
            $householdNo = $this->numbers->next('household', (string) env('CIMS_HOUSEHOLD_PREFIX', 'HH'));
            $addressId = $this->saveAddress($input);
            $this->db->table('cims_households')->insert([
                'household_no' => $householdNo,
                'reference_label' => trim($input['reference_label']),
                'dwelling_address_id' => $addressId,
                'head_citizen_id' => $headId ?: null,
                'household_type' => $this->nullable($input['household_type'] ?? null),
                'housing_tenure' => $this->nullable($input['housing_tenure'] ?? null),
                'verification_status' => 'unverified', 'status' => 'active',
                'created_by' => $actorId, 'updated_by' => $actorId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $householdId = (int) $this->db->insertID();
            if ($headId > 0) {
                $this->addMember($householdId, $headId, 'head', $actorId);
            }
            $this->snapshotHousehold($householdId, 'household.created', $actorId, null);
            $this->audit->record($actorId, 'household.created', 'household', $householdId, ['household_no' => $householdNo]);
            $this->assertTransaction();
            $this->db->transCommit();
            return $householdId;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function addHouseholdMember(int $householdId, int $citizenId, string $relationship, int $actorId): void
    {
        $this->db->transBegin();
        try {
            $this->addMember($householdId, $citizenId, $relationship, $actorId);
            $this->snapshotHousehold($householdId, 'member.added', $actorId, null);
            $this->audit->record($actorId, 'household.member_added', 'household', $householdId, ['citizen_id' => $citizenId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function removeHouseholdMember(int $householdId, int $citizenId, int $actorId): void
    {
        $this->db->transBegin();
        try {
            $this->lockRow('cims_households', $householdId);
            $this->lockRow('cims_citizens', $citizenId);
            $membership = $this->db->table('cims_household_members')->where([
                'household_id' => $householdId, 'citizen_id' => $citizenId, 'is_primary' => 1, 'left_at' => null,
            ])->get()->getRowArray();
            if ($membership === null) {
                throw new DomainException('Active household membership was not found.');
            }
            $previous = $this->db->table('cims_households')->where('id', $householdId)->get()->getRowArray();
            $this->db->table('cims_household_members')->where('id', $membership['id'])->update(['left_at' => Time::now('Asia/Manila')->toDateString()]);
            $updates = ['updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'), 'version' => ((int) $previous['version']) + 1];
            if ((int) ($previous['head_citizen_id'] ?? 0) === $citizenId) {
                $updates['head_citizen_id'] = null;
            }
            $this->db->table('cims_households')->where('id', $householdId)->update($updates);
            $this->snapshotHousehold($householdId, 'member.removed', $actorId, $previous === null ? null : $this->snapshot($previous));
            $this->audit->record($actorId, 'household.member_removed', 'household', $householdId, ['citizen_id' => $citizenId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function transferMember(int $citizenId, int $targetHouseholdId, string $relationship, int $actorId): void
    {
        if (! $this->activeCitizenExists($citizenId)) {
            throw new DomainException('Citizen record was not found.');
        }
        $this->db->transBegin();
        try {
            $active = $this->db->table('cims_household_members')
                ->where('citizen_id', $citizenId)->where('is_primary', 1)->where('left_at', null)
                ->orderBy('id', 'DESC')->get()->getRowArray();
            if ($active !== null && (int) $active['household_id'] === $targetHouseholdId) {
                throw new DomainException('Citizen is already an active member of this household.');
            }
            if ($active !== null) {
                $sourceHousehold = $this->db->table('cims_households')->where('id', $active['household_id'])->get()->getRowArray();
                $this->db->table('cims_household_members')->where('id', $active['id'])->update([
                    'left_at' => Time::now('Asia/Manila')->toDateString(),
                ]);
                if ($sourceHousehold !== null) {
                    $updates = [
                        'updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'),
                        'version' => ((int) $sourceHousehold['version']) + 1,
                    ];
                    if ((int) ($sourceHousehold['head_citizen_id'] ?? 0) === $citizenId) {
                        $updates['head_citizen_id'] = null;
                    }
                    $this->db->table('cims_households')->where('id', $active['household_id'])->update($updates);
                }
                $this->snapshotHousehold((int) $active['household_id'], 'member.transferred_out', $actorId, $sourceHousehold === null ? null : $this->snapshot($sourceHousehold));
            }
            $this->addMember($targetHouseholdId, $citizenId, $relationship, $actorId);
            $this->snapshotHousehold($targetHouseholdId, 'member.transferred_in', $actorId, null);
            $this->db->table('cims_households')->where('head_citizen_id', $citizenId)->where('status', 'active')->update([
                'head_citizen_id' => null, 'updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->audit->record($actorId, 'household.member_transferred', 'citizen', $citizenId, ['target_household_id' => $targetHouseholdId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function changeHouseholdHead(int $householdId, int $citizenId, int $actorId): void
    {
        $this->db->transBegin();
        try {
            $this->lockRow('cims_households', $householdId);
            $this->lockRow('cims_citizens', $citizenId);
            $membership = $this->db->table('cims_household_members')->where([
                'household_id' => $householdId, 'citizen_id' => $citizenId, 'is_primary' => 1, 'left_at' => null,
            ])->get()->getRowArray();
            if ($membership === null) {
                throw new DomainException('The selected citizen must be an active household member.');
            }
            $household = $this->db->table('cims_households')->where(['id' => $householdId, 'status' => 'active'])->get()->getRowArray();
            if ($household === null) {
                throw new DomainException('Household record was not found.');
            }
            $previous = $this->snapshot($household);
            $this->db->table('cims_household_members')->where('id', $membership['id'])->update(['relationship_type' => 'head']);
            if (! empty($household['head_citizen_id']) && (int) $household['head_citizen_id'] !== $citizenId) {
                $this->db->table('cims_household_members')->where([
                    'household_id' => $householdId, 'citizen_id' => $household['head_citizen_id'], 'left_at' => null,
                ])->update(['relationship_type' => 'member']);
            }
            $this->db->table('cims_households')->where('id', $householdId)->update([
                'head_citizen_id' => $citizenId, 'updated_by' => $actorId,
                'updated_at' => gmdate('Y-m-d H:i:s'), 'version' => ((int) $household['version']) + 1,
            ]);
            $this->snapshotHousehold($householdId, 'household.head_changed', $actorId, $previous);
            $this->audit->record($actorId, 'household.head_changed', 'household', $householdId, ['citizen_id' => $citizenId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function updateHousehold(int $householdId, array $input, int $actorId): void
    {
        $household = $this->db->table('cims_households h')->select('h.*, a.barangay_id, a.purok, a.street, a.house_no, a.building, a.landmark, a.postal_code')
            ->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')->where(['h.id' => $householdId, 'h.status' => 'active'])->get()->getRowArray();
        if ($household === null) {
            throw new DomainException('Household record was not found.');
        }
        $expectedVersion = (int) ($input['version'] ?? 0);
        if ($expectedVersion < 1 || $expectedVersion !== (int) $household['version']) {
            throw new DomainException('This household changed while you were editing it. Reload and try again.');
        }
        $this->db->transBegin();
        try {
            $this->lockRow('cims_households', $householdId);
            $previous = $this->snapshot($household);
            $update = [
                'reference_label' => trim((string) ($input['reference_label'] ?? $household['reference_label'])),
                'household_type' => $this->nullable($input['household_type'] ?? $household['household_type']),
                'housing_tenure' => $this->nullable($input['housing_tenure'] ?? $household['housing_tenure']),
                'structure_type' => $this->nullable($input['structure_type'] ?? $household['structure_type']),
                'water_source' => $this->nullable($input['water_source'] ?? $household['water_source']),
                'electricity_access' => $this->nullable($input['electricity_access'] ?? $household['electricity_access']),
                'sanitation_facility' => $this->nullable($input['sanitation_facility'] ?? $household['sanitation_facility']),
                'internet_access' => $this->nullable($input['internet_access'] ?? $household['internet_access']),
                'cooking_fuel' => $this->nullable($input['cooking_fuel'] ?? $household['cooking_fuel']),
                'income_bracket' => $this->nullable($input['income_bracket'] ?? $household['income_bracket']),
                'livelihood' => $this->nullable($input['livelihood'] ?? $household['livelihood']),
                'updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'), 'version' => ((int) $household['version']) + 1,
            ];
            if ($this->hasAddressInput($input) && $this->addressChanged($household, $input)) {
                $update['dwelling_address_id'] = $this->saveAddress($input);
            }
            $this->db->table('cims_households')->where('id', $householdId)->where('version', $expectedVersion)->update($update);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This household changed while you were editing it. Reload and try again.');
            }
            $this->snapshotHousehold($householdId, 'household.updated', $actorId, $previous);
            $this->audit->record($actorId, 'household.updated', 'household', $householdId, ['version' => (int) $household['version'] + 1]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function archiveHousehold(int $householdId, int $actorId): void
    {
        $household = $this->db->table('cims_households')->where(['id' => $householdId, 'status' => 'active'])->get()->getRowArray();
        if ($household === null) {
            throw new DomainException('Household record was not found.');
        }
        $this->db->transBegin();
        try {
            $previous = $this->snapshot($household);
            $this->db->table('cims_household_members')->where('household_id', $householdId)->where('left_at', null)->update([
                'left_at' => Time::now('Asia/Manila')->toDateString(),
            ]);
            $this->db->table('cims_households')->where('id', $householdId)->where('version', $household['version'])->update([
                'status' => 'archived', 'archived_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => $actorId,
                'updated_at' => gmdate('Y-m-d H:i:s'), 'version' => ((int) $household['version']) + 1,
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This household changed while you were archiving it. Reload and try again.');
            }
            $this->snapshotHousehold($householdId, 'household.archived', $actorId, $previous);
            $this->audit->record($actorId, 'household.archived', 'household', $householdId);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function createClassification(int $groupId, string $code, string $name, int $actorId): void
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if ($groupId < 1 || preg_match('/^[a-z0-9_]{2,60}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a valid classification group, code, and name.');
        }
        $group = $this->db->table('cims_classification_groups')->where(['id' => $groupId, 'active' => 1])->get()->getRowArray();
        if ($group === null) {
            throw new InvalidArgumentException('Select an active classification group.');
        }
        if ($this->db->table('cims_classifications')->where(['group_id' => $groupId, 'code' => $code])->countAllResults() > 0) {
            throw new InvalidArgumentException('That classification code is already in use for this group.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('cims_classifications')->insert([
                'group_id' => $groupId, 'code' => $code, 'name' => $name, 'active' => 1,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->audit->record($actorId, 'classification.created', 'classification', (int) $this->db->insertID(), ['group_id' => $groupId, 'code' => $code]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function createClassificationGroup(string $code, string $name, bool $isMultiple, int $actorId): int
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if (preg_match('/^[a-z0-9_]{2,60}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a valid classification group code and name.');
        }
        if ($this->db->table('cims_classification_groups')->where('code', $code)->countAllResults() > 0) {
            throw new InvalidArgumentException('That classification group code already exists.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('cims_classification_groups')->insert([
                'code'        => $code,
                'name'        => $name,
                'is_multiple' => $isMultiple ? 1 : 0,
                'active'      => 1,
                'created_at'  => gmdate('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->insertID();
            $this->audit->record($actorId, 'classification_group.created', 'classification_group', $id, ['code' => $code]);
            $this->assertTransaction();
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function updateClassificationGroup(int $groupId, string $code, string $name, bool $isMultiple, int $actorId): void
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if ($groupId < 1 || preg_match('/^[a-z0-9_]{2,60}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a valid classification group code and name.');
        }
        $existing = $this->db->table('cims_classification_groups')->where('id', $groupId)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Classification group not found.');
        }
        if ($this->db->table('cims_classification_groups')->where('code', $code)->where('id !=', $groupId)->countAllResults() > 0) {
            throw new InvalidArgumentException('That classification group code is already in use.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('cims_classification_groups')->where('id', $groupId)->update([
                'code'        => $code,
                'name'        => $name,
                'is_multiple' => $isMultiple ? 1 : 0,
            ]);
            $this->audit->record($actorId, 'classification_group.updated', 'classification_group', $groupId, ['code' => $code]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function toggleClassificationGroup(int $groupId, int $actorId): void
    {
        $existing = $this->db->table('cims_classification_groups')->where('id', $groupId)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Classification group not found.');
        }
        $newState = empty($existing['active']) ? 1 : 0;
        $this->db->transBegin();
        try {
            $this->db->table('cims_classification_groups')->where('id', $groupId)->update(['active' => $newState]);
            $this->audit->record($actorId, 'classification_group.toggled', 'classification_group', $groupId, ['active' => (bool) $newState]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function updateClassification(int $id, int $groupId, string $code, string $name, int $actorId): void
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if ($id < 1 || $groupId < 1 || preg_match('/^[a-z0-9_]{2,60}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a valid classification group, code, and name.');
        }
        $existing = $this->db->table('cims_classifications')->where('id', $id)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Classification not found.');
        }
        $group = $this->db->table('cims_classification_groups')->where(['id' => $groupId, 'active' => 1])->get()->getRowArray();
        if ($group === null) {
            throw new InvalidArgumentException('Select an active classification group.');
        }
        if ($this->db->table('cims_classifications')->where(['group_id' => $groupId, 'code' => $code])->where('id !=', $id)->countAllResults() > 0) {
            throw new InvalidArgumentException('That classification code is already in use for this group.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('cims_classifications')->where('id', $id)->update([
                'group_id' => $groupId,
                'code'     => $code,
                'name'     => $name,
            ]);
            $this->audit->record($actorId, 'classification.updated', 'classification', $id, ['group_id' => $groupId, 'code' => $code]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function toggleClassification(int $id, int $actorId): void
    {
        $existing = $this->db->table('cims_classifications')->where('id', $id)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Classification not found.');
        }
        $newState = empty($existing['active']) ? 1 : 0;
        $this->db->transBegin();
        try {
            $this->db->table('cims_classifications')->where('id', $id)->update(['active' => $newState]);
            $this->audit->record($actorId, 'classification.toggled', 'classification', $id, ['active' => (bool) $newState]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function assignClassification(int $citizenId, int $classificationId, int $actorId): void
    {
        if (! $this->activeCitizenExists($citizenId)) {
            throw new DomainException('Citizen record was not found.');
        }
        $classification = $this->db->table('cims_classifications x')->select('x.id, g.code AS group_code')
            ->join('cims_classification_groups g', 'g.id = x.group_id')->where('x.id', $classificationId)
            ->where('x.active', 1)->where('g.active', 1)->get()->getRowArray();
        if ($classification === null) {
            throw new InvalidArgumentException('Select an active classification.');
        }
        $this->db->transBegin();
        try {
        $existing = $this->db->table('cims_citizen_classifications')->where([
            'citizen_id' => $citizenId, 'classification_id' => $classificationId, 'valid_to' => null,
        ])->countAllResults();
        if ($existing > 0) {
            throw new InvalidArgumentException('This classification is already active for the citizen.');
        }
        $this->db->table('cims_citizen_classifications')->insert([
            'citizen_id' => $citizenId, 'classification_id' => $classificationId,
            'verification_status' => 'unverified', 'source' => 'admin',
            'valid_from' => Time::now('Asia/Manila')->toDateString(), 'assigned_by' => $actorId,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($actorId, 'citizen.classification_assigned', 'citizen', $citizenId, ['classification_id' => $classificationId]);
        $this->assertTransaction();
        $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function revealContact(int $citizenId, int $contactId, int $actorId): array
    {
        if (! $this->activeCitizenExists($citizenId)) {
            throw new DomainException('Citizen record was not found.');
        }
        $row = $this->db->table('cims_citizen_contacts')
            ->where(['id' => $contactId, 'citizen_id' => $citizenId])
            ->get()
            ->getRowArray();
        if ($row === null) {
            throw new DomainException('Contact record was not found.');
        }
        $config = config('Encryption');
        if ($config->key === '') {
            throw new DomainException('Configure the application encryption key before reading contact details.');
        }
        $value = service('encrypter')->decrypt(base64_decode((string) $row['value_encrypted'], true));
        $this->audit->record($actorId, 'citizen.contact_revealed', 'citizen', $citizenId, [
            'contact_id' => $contactId,
            'contact_type' => $row['contact_type'],
        ]);
        return ['id' => (int) $row['id'], 'contact_type' => $row['contact_type'], 'value' => $value];
    }

    public function upsertCitizenContact(int $citizenId, string $type, string $value, int $actorId): void
    {
        if (! $this->activeCitizenExists($citizenId)) {
            throw new DomainException('Citizen record was not found.');
        }
        if (trim($value) === '') {
            throw new InvalidArgumentException('Enter a contact value.');
        }
        $this->saveContact($citizenId, $type, $value, true);
        $this->audit->record($actorId, 'citizen.contact_updated', 'citizen', $citizenId, ['contact_type' => $type]);
    }

    public function updateCitizenAddress(int $citizenId, array $input, int $actorId): void
    {
        if (! $this->activeCitizenExists($citizenId)) {
            throw new DomainException('Citizen record was not found.');
        }
        if (! $this->hasAddressInput($input)) {
            throw new InvalidArgumentException('Provide at least one address field.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $currentAddress = $this->db->table('cims_citizen_addresses ca')
                ->select('ca.*, a.barangay_id, a.purok, a.street, a.house_no, a.building, a.landmark, a.postal_code, a.municipality, a.province')
                ->join('cims_addresses a', 'a.id = ca.address_id')
                ->where('ca.citizen_id', $citizenId)
                ->where('ca.is_current', 1)
                ->get()
                ->getRowArray();
            if ($currentAddress === null || $this->addressChanged($currentAddress, $input)) {
                $addressId = $this->saveAddress($input);
                if ($currentAddress !== null) {
                    $this->db->table('cims_citizen_addresses')->where('id', $currentAddress['id'])->update([
                        'is_current' => 0,
                        'valid_to' => Time::now('Asia/Manila')->toDateString(),
                    ]);
                }
                $this->db->table('cims_citizen_addresses')->insert([
                    'citizen_id' => $citizenId,
                    'address_id' => $addressId,
                    'address_type' => 'residential',
                    'valid_from' => Time::now('Asia/Manila')->toDateString(),
                    'is_current' => 1,
                    'created_at' => $now,
                ]);
                $this->audit->record($actorId, 'citizen.address_updated', 'citizen', $citizenId, ['address_id' => $addressId]);
            }
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function updateCitizenPhoto(int $citizenId, string $photoId, int $actorId): void
    {
        $citizen = $this->db->table('cims_citizens')->where('id', $citizenId)->where('record_status', 'active')->get()->getRowArray();
        if ($citizen === null) {
            throw new DomainException('Citizen record was not found.');
        }
        $this->db->table('cims_citizens')->where('id', $citizenId)->update([
            'photo_id' => $photoId,
            'updated_by' => $actorId,
            'updated_at' => gmdate('Y-m-d H:i:s'),
            'version' => ((int) $citizen['version']) + 1,
        ]);
        $this->audit->record($actorId, 'citizen.photo_updated', 'citizen', $citizenId);
    }

    public function upsertSyncedContact(int $citizenId, string $type, string $value): void
    {
        $this->saveContact($citizenId, $type, $value, true);
    }

    private function addMember(int $householdId, int $citizenId, string $relationship, int $actorId): void
    {
        $this->lockRow('cims_households', $householdId);
        $this->lockRow('cims_citizens', $citizenId);
        if ($this->db->table('cims_households')->where(['id' => $householdId, 'status' => 'active'])->countAllResults() !== 1) {
            throw new DomainException('Active household record was not found.');
        }
        if (! $this->activeCitizenExists($citizenId)) {
            throw new DomainException('Active citizen record was not found.');
        }
        $existing = $this->db->table('cims_household_members')->where('citizen_id', $citizenId)
            ->where('is_primary', 1)->where('left_at', null)->get()->getRowArray();
        if ($existing !== null) {
            throw new DomainException('Citizen already has an active primary household. Transfer the citizen instead.');
        }
        $this->db->table('cims_household_members')->insert([
            'household_id' => $householdId, 'citizen_id' => $citizenId,
            'relationship_type' => trim($relationship) ?: 'member', 'joined_at' => Time::now('Asia/Manila')->toDateString(),
            'is_primary' => 1, 'created_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $household = $this->db->table('cims_households')->where('id', $householdId)->get()->getRowArray();
        $this->db->table('cims_households')->where('id', $householdId)->update([
            'updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'), 'version' => ((int) $household['version']) + 1,
        ]);
    }

    private function saveContact(int $citizenId, string $type, string $value, bool $replace = false): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }
        if (! in_array($type, ['phone', 'email'], true)) {
            throw new InvalidArgumentException('Choose a valid contact type.');
        }
        if ($type === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if ($type === 'phone' && preg_match('/^[+0-9 ()-]{7,30}$/', $value) !== 1) {
            throw new InvalidArgumentException('Enter a valid contact number.');
        }
        $config = config('Encryption');
        $lookupKey = (string) env('CIMS_CONTACT_LOOKUP_KEY', '');
        if ($config->key === '' || strlen($lookupKey) < 32) {
            throw new DomainException('Configure the application encryption key and CIMS contact lookup key before storing citizen contact information.');
        }
        $normalized = $type === 'email' ? mb_strtolower($value) : preg_replace('/[^0-9+]/', '', $value);
        $lookupHash = hash_hmac('sha256', $type . ':' . $normalized, $lookupKey);
        $existing = $this->db->table('cims_citizen_contacts')->where('citizen_id', $citizenId)->where('contact_type', $type)->get()->getResultArray();
        $encrypter = service('encrypter');
        $encrypted = base64_encode($encrypter->encrypt($value));
        if ($existing !== []) {
            if ($replace) {
                $this->db->table('cims_citizen_contacts')->where('citizen_id', $citizenId)->where('contact_type', $type)->update([
                    'value_encrypted' => $encrypted, 'value_lookup_hash' => $lookupHash, 'updated_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }
            return;
        }
        $this->db->table('cims_citizen_contacts')->insert([
            'citizen_id' => $citizenId, 'contact_type' => $type, 'value_encrypted' => $encrypted,
            'value_lookup_hash' => $lookupHash, 'is_primary' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function saveAddress(array $input): int
    {
        $barangayId = (int) ($input['barangay_id'] ?? 0);
        if ($barangayId > 0 && $this->db->table('cims_barangays')->where(['id' => $barangayId, 'active' => 1])->countAllResults() !== 1) {
            throw new InvalidArgumentException('Select an active barangay.');
        }
        $address = [
            'barangay_id' => $barangayId > 0 ? $barangayId : null,
            'purok' => $this->nullable($input['purok'] ?? null), 'street' => $this->nullable($input['street'] ?? null),
            'house_no' => $this->nullable($input['house_no'] ?? null), 'building' => $this->nullable($input['building'] ?? null),
            'landmark' => $this->nullable($input['landmark'] ?? null), 'municipality' => trim((string) ($input['municipality'] ?? 'Paete')),
            'province' => trim((string) ($input['province'] ?? 'Laguna')), 'postal_code' => $this->nullable($input['postal_code'] ?? null),
            'country' => 'Philippines', 'created_at' => gmdate('Y-m-d H:i:s'),
        ];
        $this->db->table('cims_addresses')->insert($address);
        return (int) $this->db->insertID();
    }

    private function hasAddressInput(array $input): bool
    {
        foreach (['barangay_id', 'purok', 'street', 'house_no', 'building', 'landmark', 'postal_code'] as $key) {
            if (trim((string) ($input[$key] ?? '')) !== '') {
                return true;
            }
        }
        return false;
    }

    private function addressChanged(array $current, array $input): bool
    {
        foreach (['barangay_id', 'purok', 'street', 'house_no', 'building', 'landmark', 'postal_code'] as $key) {
            $before = (string) ($current[$key] ?? '');
            $after = (string) ($input[$key] ?? '');
            if ($before !== $after) {
                return true;
            }
        }
        return false;
    }

    private function snapshotHousehold(int $householdId, string $eventType, int $actorId, ?array $previous): void
    {
        $household = $this->db->table('cims_households')->where('id', $householdId)->get()->getRowArray();
        if ($household === null) {
            return;
        }
        $members = $this->db->table('cims_household_members')->select('citizen_id, relationship_type, joined_at, left_at, is_primary')
            ->where('household_id', $householdId)->orderBy('id')->get()->getResultArray();
        $this->db->table('cims_household_history')->insert([
            'household_id' => $householdId, 'event_type' => $eventType,
            'previous_snapshot' => $previous === null ? null : json_encode($previous, JSON_THROW_ON_ERROR),
            'new_snapshot' => json_encode(['household' => $this->snapshot($household), 'members' => $members], JSON_THROW_ON_ERROR),
            'actor_id' => $actorId, 'event_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function snapshot(array $household): array
    {
        unset($household['created_by'], $household['updated_by']);
        return $household;
    }

    private function lockRow(string $table, int $id): void
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query('SELECT id FROM ' . $this->db->escapeIdentifiers($this->db->prefixTable($table)) . ' WHERE id = ? FOR UPDATE', [$id]);
        }
    }

    private function uuid4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
    }

    private function validateCitizen(array $input): void
    {
        foreach (['first_name' => 'first name', 'last_name' => 'last name'] as $key => $label) {
            if (trim((string) ($input[$key] ?? '')) === '') {
                throw new InvalidArgumentException('Enter the citizen ' . $label . '.');
            }
            if (mb_strlen(trim((string) $input[$key])) > 100) {
                throw new InvalidArgumentException('Citizen ' . $label . ' must be 100 characters or fewer.');
            }
        }
        if (! in_array($input['residency_status'] ?? 'permanent', ['permanent', 'temporary', 'non_resident'], true)) {
            throw new InvalidArgumentException('Choose a valid residency status.');
        }
        $birthDate = trim((string) ($input['birth_date'] ?? ''));
        if ($birthDate !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
            if ($date === false || $date->format('Y-m-d') !== $birthDate || $date > new \DateTimeImmutable('today')) {
                throw new InvalidArgumentException('Enter a valid birth date that is not in the future.');
            }
        }
    }

    private function activeCitizenExists(int $citizenId): bool
    {
        return $this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->countAllResults() === 1;
    }

    private function assertTransaction(): void
    {
        if (! $this->db->transStatus()) {
            throw new DomainException('The CIMS change could not be saved.');
        }
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
