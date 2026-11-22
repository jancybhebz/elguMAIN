<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class CimsIdentityWorkflowService
{
    private CimsAuditService $audit;

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->audit = new CimsAuditService($this->db);
    }

    public function requestCitizenVerification(int $citizenId, int $actorId, string $remarks = ''): int
    {
        if ($this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->countAllResults() !== 1) {
            throw new DomainException('Active citizen record was not found.');
        }
        if ($this->db->table('cims_verification_requests')->where([
            'subject_type' => 'citizen', 'subject_id' => $citizenId, 'request_type' => 'citizen.identity', 'status' => 'pending',
        ])->countAllResults() > 0) {
            throw new DomainException('A citizen verification request is already pending.');
        }
        $this->db->table('cims_verification_requests')->insert([
            'subject_type' => 'citizen', 'subject_id' => $citizenId, 'request_type' => 'citizen.identity',
            'status' => 'pending', 'submitted_by' => $actorId, 'remarks' => mb_substr(trim($remarks), 0, 500), 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $requestId = (int) $this->db->insertID();
        $this->audit->record($actorId, 'verification.requested', 'citizen', $citizenId, ['request_id' => $requestId]);
        return $requestId;
    }

    public function pendingVerifications(): array
    {
        return $this->db->table('cims_verification_requests r')->select('r.id, r.subject_type, r.subject_id, r.request_type, r.status, r.remarks, r.created_at, c.cid, c.first_name, c.last_name, u.fullname AS submitted_by_name')
            ->join('cims_citizens c', "c.id = r.subject_id AND r.subject_type = 'citizen'", 'left')->join('users u', 'u.id = r.submitted_by', 'left')
            ->where('r.status', 'pending')->orderBy('r.created_at')->get()->getResultArray();
    }

    public function reviewCitizenVerification(int $requestId, int $reviewerId, bool $approve, string $remarks): void
    {
        if (mb_strlen(trim($remarks)) < 5 || mb_strlen($remarks) > 500) {
            throw new InvalidArgumentException('Enter a review note between 5 and 500 characters.');
        }
        $this->db->transBegin();
        try {
            $request = $this->db->table('cims_verification_requests')->where(['id' => $requestId, 'status' => 'pending'])->get()->getRowArray();
            if ($request === null || $request['subject_type'] !== 'citizen' || $request['request_type'] !== 'citizen.identity') {
                throw new DomainException('This request is no longer awaiting review.');
            }
            if ((int) ($request['submitted_by'] ?? 0) === $reviewerId) {
                throw new DomainException('A staff member cannot approve their own verification request.');
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('cims_verification_requests')->where('id', $requestId)->where('status', 'pending')->update([
                'status' => $approve ? 'approved' : 'rejected', 'decision' => $approve ? 'verified' : 'rejected',
                'decided_by' => $reviewerId, 'remarks' => trim($remarks), 'decided_at' => $now, 'updated_at' => $now,
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This request changed while it was being reviewed. Reload and try again.');
            }
            $this->db->table('cims_citizens')->where(['id' => $request['subject_id'], 'record_status' => 'active'])->update([
                'verification_status' => $approve ? 'verified' : 'unverified', 'last_verified_at' => $approve ? $now : null,
                'updated_by' => $reviewerId, 'updated_at' => $now,
            ]);
            $this->db->table('cims_citizens')->where('id', $request['subject_id'])->set('version', 'version + 1', false)->update();
            $this->audit->record($reviewerId, 'verification.' . ($approve ? 'approved' : 'rejected'), 'citizen', (int) $request['subject_id'], ['request_id' => $requestId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function findDuplicateCandidates(int $citizenId): array
    {
        $citizen = $this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->get()->getRowArray();
        if ($citizen === null) {
            throw new DomainException('Active citizen record was not found.');
        }
        $candidates = $this->db->table('cims_citizens')->where('id !=', $citizenId)->where('record_status', 'active')->orderBy('id')->limit(5000)->get()->getResultArray();
        $contactHashes = array_column($this->db->table('cims_citizen_contacts')->select('value_lookup_hash')->where('citizen_id', $citizenId)->get()->getResultArray(), 'value_lookup_hash');
        $candidateIds = array_map(static fn ($row) => (int) $row['id'], $candidates);
        $signals = [];
        $sourceAddresses = array_map('intval', array_column($this->db->table('cims_citizen_addresses')->select('address_id')->where(['citizen_id' => $citizenId, 'is_current' => 1])->get()->getResultArray(), 'address_id'));
        $sourceHouseholds = array_map('intval', array_column($this->db->table('cims_household_members')->select('household_id')->where(['citizen_id' => $citizenId, 'is_primary' => 1, 'left_at' => null])->get()->getResultArray(), 'household_id'));
        foreach (array_chunk($candidateIds, 400) as $batch) {
            if ($contactHashes !== []) {
                foreach ($this->db->table('cims_citizen_contacts')->select('citizen_id')->whereIn('citizen_id', $batch)->whereIn('value_lookup_hash', $contactHashes)->get()->getResultArray() as $match) {
                    $signals[(int) $match['citizen_id']]['contact'] = true;
                }
            }
            foreach ($this->db->table('cims_citizen_addresses')->select('citizen_id, address_id')->whereIn('citizen_id', $batch)->where('is_current', 1)->get()->getResultArray() as $address) {
                if (in_array((int) $address['address_id'], $sourceAddresses, true)) {
                    $signals[(int) $address['citizen_id']]['address'] = true;
                }
            }
            foreach ($this->db->table('cims_household_members')->select('citizen_id, household_id')->whereIn('citizen_id', $batch)->where(['is_primary' => 1, 'left_at' => null])->get()->getResultArray() as $membership) {
                if (in_array((int) $membership['household_id'], $sourceHouseholds, true)) {
                    $signals[(int) $membership['citizen_id']]['household'] = true;
                }
            }
        }
        $results = [];
        foreach ($candidates as $candidate) {
            $matchSignals = $signals[(int) $candidate['id']] ?? [];
            [$score, $reasons] = $this->scoreCandidate($citizen, $candidate, $matchSignals);
            if ($score < 35) {
                continue;
            }
            $results[] = [
                'citizen_id' => $candidate['id'], 'cid' => $candidate['cid'], 'first_name' => $candidate['first_name'],
                'last_name' => $candidate['last_name'], 'birth_date' => $candidate['birth_date'], 'score' => $score, 'reasons' => $reasons,
            ];
        }
        usort($results, static fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($results, 0, 50);
    }

    public function createDuplicateCases(int $citizenId, int $actorId): int
    {
        $candidates = $this->findDuplicateCandidates($citizenId);
        $created = 0;
        foreach ($candidates as $candidate) {
            $left = min($citizenId, (int) $candidate['citizen_id']);
            $right = max($citizenId, (int) $candidate['citizen_id']);
            $exists = $this->db->table('cims_duplicate_cases')->where(['citizen_id' => $left, 'candidate_citizen_id' => $right])->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $this->db->table('cims_duplicate_cases')->insert([
                'citizen_id' => $left, 'candidate_citizen_id' => $right, 'score' => $candidate['score'],
                'reasons_json' => json_encode($candidate['reasons'], JSON_THROW_ON_ERROR), 'status' => 'open', 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $created++;
        }
        $this->audit->record($actorId, 'identity.duplicate_scan', 'citizen', $citizenId, ['candidates_found' => count($candidates), 'cases_created' => $created]);
        return $created;
    }

    public function duplicateCases(string $status = 'open'): array
    {
        return $this->db->table('cims_duplicate_cases d')->select('d.*, a.cid AS first_cid, a.first_name AS first_name, a.last_name AS first_last_name, b.cid AS candidate_cid, b.first_name AS candidate_first_name, b.last_name AS candidate_last_name')
            ->join('cims_citizens a', 'a.id = d.citizen_id')->join('cims_citizens b', 'b.id = d.candidate_citizen_id')
            ->where('d.status', $status)->orderBy('d.score', 'DESC')->get()->getResultArray();
    }

    public function reviewDuplicate(int $caseId, int $reviewerId, string $decision, string $note): void
    {
        if (! in_array($decision, ['confirmed_duplicate', 'not_duplicate'], true) || mb_strlen(trim($note)) < 5 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Choose a review decision and enter a note between 5 and 500 characters.');
        }
        $this->db->table('cims_duplicate_cases')->where(['id' => $caseId, 'status' => 'open'])->update([
            'status' => $decision, 'reviewed_by' => $reviewerId, 'review_note' => trim($note), 'reviewed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if ($this->db->affectedRows() !== 1) {
            throw new DomainException('This duplicate case is no longer open.');
        }
        $this->audit->record($reviewerId, 'identity.' . $decision, 'duplicate_case', $caseId);
    }

    public function createMergeRequest(int $sourceId, int $survivorId, int $actorId, int $caseId, string $note): int
    {
        if ($sourceId === $survivorId || mb_strlen(trim($note)) < 8 || mb_strlen($note) > 500 || config('Encryption')->key === '') {
            throw new InvalidArgumentException('Select two different citizen records, provide the duplicate case and a detailed note.');
        }
        $case = $this->db->table('cims_duplicate_cases')->where('id', $caseId)->where('status', 'confirmed_duplicate')->groupStart()
            ->groupStart()->where('citizen_id', $sourceId)->where('candidate_citizen_id', $survivorId)->groupEnd()
            ->orGroupStart()->where('citizen_id', $survivorId)->where('candidate_citizen_id', $sourceId)->groupEnd()->groupEnd()->get()->getRowArray();
        if ($case === null) {
            throw new DomainException('An approved duplicate review is required before requesting a merge.');
        }
        $source = $this->activeCitizen($sourceId);
        $survivor = $this->activeCitizen($survivorId);
        $snapshot = [
            'source' => $source,
            'household_memberships' => $this->db->table('cims_household_members')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'addresses' => $this->db->table('cims_citizen_addresses')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'identifications' => $this->db->table('cims_citizen_identifications')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'classifications' => $this->db->table('cims_citizen_classifications')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'contacts' => $this->db->table('cims_citizen_contacts')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'documents' => $this->db->table('cims_documents')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'relationships_as_subject' => $this->db->table('cims_citizen_relationships')->where('citizen_id', $sourceId)->get()->getResultArray(),
            'relationships_as_relative' => $this->db->table('cims_citizen_relationships')->where('related_citizen_id', $sourceId)->get()->getResultArray(),
        ];
        $encryptedSnapshot = base64_encode(service('encrypter')->encrypt(json_encode($snapshot, JSON_THROW_ON_ERROR)));
        $this->db->table('cims_citizen_merges')->insert([
            'surviving_id' => $survivorId, 'merged_id' => $sourceId, 'requested_by' => $actorId, 'status' => 'pending',
            'merge_snapshot_encrypted' => $encryptedSnapshot, 'review_note' => trim($note), 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $mergeId = (int) $this->db->insertID();
        $this->audit->record($actorId, 'identity.merge_requested', 'citizen', $sourceId, ['survivor_id' => $survivorId, 'merge_id' => $mergeId, 'duplicate_case_id' => $caseId]);
        return $mergeId;
    }

    public function pendingMerges(string $status = 'pending'): array
    {
        return $this->db->table('cims_citizen_merges m')->select('m.id, m.surviving_id, m.merged_id, m.requested_by, m.status, m.review_note, m.created_at, s.cid AS survivor_cid, s.first_name AS survivor_first_name, s.last_name AS survivor_last_name, c.cid AS merged_cid, c.first_name AS merged_first_name, c.last_name AS merged_last_name')
            ->join('cims_citizens s', 's.id = m.surviving_id')->join('cims_citizens c', 'c.id = m.merged_id')
            ->where('m.status', $status)->orderBy('m.created_at')->get()->getResultArray();
    }

    public function approveMerge(int $mergeId, int $approverId, string $note): void
    {
        if (mb_strlen(trim($note)) < 8 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Enter a detailed merge approval or rejection note.');
        }
        $merge = $this->db->table('cims_citizen_merges')->where(['id' => $mergeId, 'status' => 'pending'])->get()->getRowArray();
        if ($merge === null || (int) $merge['requested_by'] === $approverId) {
            throw new DomainException('A different authorized reviewer must approve a pending merge request.');
        }
        $this->db->table('cims_citizen_merges')->where('id', $mergeId)->where('status', 'pending')->update([
            'status' => 'approved', 'approved_by' => $approverId, 'approved_at' => gmdate('Y-m-d H:i:s'), 'review_note' => trim($note),
        ]);
        $this->audit->record($approverId, 'identity.merge_approved', 'citizen', (int) $merge['merged_id'], ['merge_id' => $mergeId]);
    }

    public function executeMerge(int $mergeId, int $executorId): void
    {
        $this->db->transBegin();
        try {
            $merge = $this->db->table('cims_citizen_merges')->where(['id' => $mergeId, 'status' => 'approved'])->get()->getRowArray();
            if ($merge === null || (int) $merge['requested_by'] === $executorId || (int) $merge['approved_by'] === $executorId) {
                throw new DomainException('An approved merge requires an executor who did not request or approve it.');
            }
            $ids = [(int) $merge['surviving_id'], (int) $merge['merged_id']];
            sort($ids);
            foreach ($ids as $id) {
                $this->db->query('SELECT id FROM ' . $this->table('cims_citizens') . ' WHERE id = ? FOR UPDATE', [$id]);
            }
            $survivor = $this->activeCitizen((int) $merge['surviving_id']);
            $source = $this->activeCitizen((int) $merge['merged_id']);
            $this->moveContacts((int) $source['id'], (int) $survivor['id']);
            $this->moveAddresses((int) $source['id'], (int) $survivor['id']);
            $this->moveClassifications((int) $source['id'], (int) $survivor['id']);
            $this->moveMemberships((int) $source['id'], (int) $survivor['id'], $executorId);
            $this->moveRelationships((int) $source['id'], (int) $survivor['id']);
            foreach (['cims_documents', 'cims_citizen_identifications'] as $table) {
                $this->db->table($table)->where('citizen_id', $source['id'])->update(['citizen_id' => $survivor['id']]);
            }
            if ($this->db->tableExists('cims_qr_credentials')) {
                $this->db->table('cims_qr_credentials')->where(['citizen_id' => $source['id'], 'revoked_at' => null])->update(['revoked_at' => gmdate('Y-m-d H:i:s')]);
            }
            if ($this->db->tableExists('cims_portal_links')) {
                $this->movePortalLinks((int) $source['id'], (int) $survivor['id']);
            }
            $this->db->table('cims_citizen_aliases')->insert([
                'citizen_id' => $survivor['id'], 'alias_type' => 'merged_cid', 'alias_value' => $source['cid'],
                'origin' => 'approved_merge', 'created_by' => $executorId, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->db->table('cims_citizens')->where('id', $source['id'])->update([
                'record_status' => 'merged', 'archived_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => $executorId,
                'updated_at' => gmdate('Y-m-d H:i:s'), 'version' => ((int) $source['version']) + 1,
            ]);
            $this->db->table('cims_citizen_merges')->where('id', $mergeId)->update([
                'status' => 'executed', 'executed_by' => $executorId, 'executed_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->audit->record($executorId, 'identity.merge_executed', 'citizen', (int) $source['id'], ['survivor_id' => (int) $survivor['id'], 'merge_id' => $mergeId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function relationships(int $citizenId): array
    {
        return $this->db->table('cims_citizen_relationships r')->select('r.*, a.cid AS related_cid, a.first_name AS related_first_name, a.last_name AS related_last_name')
            ->join('cims_citizens a', 'a.id = r.related_citizen_id')->where('r.citizen_id', $citizenId)->orderBy('r.relationship_type')->get()->getResultArray();
    }

    public function addRelationship(int $citizenId, int $relatedId, string $type, int $actorId, ?int $evidenceDocumentId = null): void
    {
        $types = ['parent', 'child', 'spouse', 'sibling', 'guardian', 'dependent', 'other'];
        if ($citizenId === $relatedId || ! in_array($type, $types, true)) {
            throw new InvalidArgumentException('Choose two different citizens and a valid relationship type.');
        }
        $this->activeCitizen($citizenId);
        $this->activeCitizen($relatedId);
        if ($evidenceDocumentId !== null && $this->db->table('cims_documents')->where(['id' => $evidenceDocumentId, 'scan_status' => 'clean', 'review_status' => 'approved'])->countAllResults() !== 1) {
            throw new InvalidArgumentException('Relationship evidence must be scanned and approved.');
        }
        if ($this->db->table('cims_citizen_relationships')->where([
            'citizen_id' => $citizenId, 'related_citizen_id' => $relatedId, 'relationship_type' => $type, 'effective_to' => null,
        ])->countAllResults() > 0) {
            throw new DomainException('This active relationship already exists.');
        }
        $this->assertNoParentChildCycle($citizenId, $relatedId, $type);
        $this->db->table('cims_citizen_relationships')->insert([
            'citizen_id' => $citizenId, 'related_citizen_id' => $relatedId, 'relationship_type' => $type,
            'verification_status' => 'unverified', 'evidence_document_id' => $evidenceDocumentId,
            'effective_from' => Time::now('Asia/Manila')->toDateString(), 'created_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($actorId, 'relationship.created', 'citizen', $citizenId, ['related_citizen_id' => $relatedId, 'relationship_type' => $type]);
    }

    public function verifyRelationship(int $relationshipId, int $actorId, bool $approve): void
    {
        $relation = $this->db->table('cims_citizen_relationships')->where(['id' => $relationshipId, 'verification_status' => 'unverified'])->get()->getRowArray();
        if ($relation === null || (int) $relation['created_by'] === $actorId) {
            throw new DomainException('A different authorized officer must review a pending relationship.');
        }
        $this->db->table('cims_citizen_relationships')->where('id', $relationshipId)->update([
            'verification_status' => $approve ? 'verified' : 'rejected', 'verified_by' => $actorId, 'verified_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($actorId, $approve ? 'relationship.verified' : 'relationship.rejected', 'citizen', (int) $relation['citizen_id'], ['relationship_id' => $relationshipId]);
    }

    public function pendingRelationships(): array
    {
        return $this->db->table('cims_citizen_relationships r')->select('r.*, a.cid AS citizen_cid, a.first_name, a.last_name, b.cid AS related_cid, b.first_name AS related_first_name, b.last_name AS related_last_name')
            ->join('cims_citizens a', 'a.id = r.citizen_id')->join('cims_citizens b', 'b.id = r.related_citizen_id')
            ->where('r.verification_status', 'unverified')->orderBy('r.created_at')->get()->getResultArray();
    }

    public function addIdentification(int $citizenId, int $actorId, string $type, string $value, ?int $documentId = null): int
    {
        $types = ['government_id_reference', 'passport_reference', 'birth_certificate_reference', 'other_reference'];
        $value = trim($value);
        $lookupKey = (string) env('CIMS_ID_LOOKUP_KEY', '');
        if (! in_array($type, $types, true) || $value === '' || mb_strlen($value) > 120 || strlen($lookupKey) < 32 || config('Encryption')->key === '') {
            throw new InvalidArgumentException('Configure identification encryption and lookup keys, then enter an approved reference type and value.');
        }
        $this->activeCitizen($citizenId);
        if ($documentId !== null && $this->db->table('cims_documents')->where(['id' => $documentId, 'citizen_id' => $citizenId, 'scan_status' => 'clean', 'review_status' => 'approved'])->countAllResults() !== 1) {
            throw new InvalidArgumentException('Identification evidence must be scanned and approved for this citizen.');
        }
        $hash = hash_hmac('sha256', $type . ':' . mb_strtolower($value), $lookupKey);
        if ($this->db->table('cims_citizen_identifications')->where(['citizen_id' => $citizenId, 'id_type' => $type, 'identifier_hash' => $hash])->countAllResults() > 0) {
            throw new DomainException('This identification reference is already recorded for the citizen.');
        }
        $this->db->table('cims_citizen_identifications')->insert([
            'citizen_id' => $citizenId, 'id_type' => $type,
            'encrypted_identifier' => base64_encode(service('encrypter')->encrypt($value)), 'identifier_hash' => $hash,
            'document_id' => $documentId, 'verification_status' => 'unverified', 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        $this->audit->record($actorId, 'identification.added', 'citizen', $citizenId, ['identification_id' => $id, 'id_type' => $type]);
        return $id;
    }

    public function identifiersForCitizen(int $citizenId): array
    {
        return $this->db->table('cims_citizen_identifications')->select('id, id_type, verification_status, issued_at, expires_at, created_at')
            ->where('citizen_id', $citizenId)->orderBy('created_at', 'DESC')->get()->getResultArray();
    }

    private function scoreCandidate(array $citizen, array $candidate, array $signals): array
    {
        $score = 0;
        $reasons = [];
        $leftName = $this->normalizeName($citizen);
        $rightName = $this->normalizeName($candidate);
        similar_text($leftName, $rightName, $similarity);
        if ($leftName !== '' && $leftName === $rightName) {
            $score += 50;
            $reasons[] = 'normalized_name_exact';
        } elseif ($similarity >= 85) {
            $score += 35;
            $reasons[] = 'normalized_name_similar';
        }
        if (! empty($citizen['birth_date']) && $citizen['birth_date'] === $candidate['birth_date']) {
            $score += 35;
            $reasons[] = 'birth_date_exact';
        }
        if (! empty($citizen['birth_place']) && mb_strtolower(trim($citizen['birth_place'])) === mb_strtolower(trim((string) $candidate['birth_place']))) {
            $score += 8;
            $reasons[] = 'birth_place_exact';
        }
        if (! empty($citizen['sex']) && $citizen['sex'] === $candidate['sex']) {
            $score += 4;
            $reasons[] = 'sex_match';
        }
        if (! empty($signals['contact'])) {
            $score += 20;
            $reasons[] = 'contact_reference_match';
        }
        if (! empty($signals['address'])) {
            $score += 8;
            $reasons[] = 'current_address_match';
        }
        if (! empty($signals['household'])) {
            $score += 10;
            $reasons[] = 'active_household_match';
        }
        return [min(100, $score), $reasons];
    }

    private function normalizeName(array $citizen): string
    {
        $name = mb_strtolower(implode(' ', array_filter([$citizen['first_name'], $citizen['middle_name'], $citizen['last_name'], $citizen['suffix']])));
        return preg_replace('/[^\pL\pN]/u', '', $name) ?: '';
    }

    private function activeCitizen(int $id): array
    {
        $citizen = $this->db->table('cims_citizens')->where(['id' => $id, 'record_status' => 'active'])->get()->getRowArray();
        if ($citizen === null) {
            throw new DomainException('An active citizen record was not found.');
        }
        return $citizen;
    }

    private function moveContacts(int $sourceId, int $survivorId): void
    {
        foreach ($this->db->table('cims_citizen_contacts')->where('citizen_id', $sourceId)->get()->getResultArray() as $contact) {
            $exists = $this->db->table('cims_citizen_contacts')->where([
                'citizen_id' => $survivorId, 'contact_type' => $contact['contact_type'], 'value_lookup_hash' => $contact['value_lookup_hash'],
            ])->countAllResults() > 0;
            if ($exists) {
                $this->db->table('cims_citizen_contacts')->where('id', $contact['id'])->delete();
            } else {
                $this->db->table('cims_citizen_contacts')->where('id', $contact['id'])->update(['citizen_id' => $survivorId]);
            }
        }
    }

    private function moveAddresses(int $sourceId, int $survivorId): void
    {
        foreach ($this->db->table('cims_citizen_addresses')->where(['citizen_id' => $sourceId, 'is_current' => 1])->get()->getResultArray() as $address) {
            $duplicate = $this->db->table('cims_citizen_addresses')->where(['citizen_id' => $survivorId, 'address_id' => $address['address_id'], 'is_current' => 1])->countAllResults() > 0;
            if ($duplicate) {
                $this->db->table('cims_citizen_addresses')->where('id', $address['id'])->update(['valid_to' => Time::now('Asia/Manila')->toDateString(), 'is_current' => 0]);
            } else {
                $this->db->table('cims_citizen_addresses')->where('id', $address['id'])->update(['citizen_id' => $survivorId]);
            }
        }
        $this->db->table('cims_citizen_addresses')->where(['citizen_id' => $sourceId, 'is_current' => 0])->update(['citizen_id' => $survivorId]);
    }

    private function moveClassifications(int $sourceId, int $survivorId): void
    {
        foreach ($this->db->table('cims_citizen_classifications')->where(['citizen_id' => $sourceId, 'valid_to' => null])->get()->getResultArray() as $classification) {
            $duplicate = $this->db->table('cims_citizen_classifications')->where([
                'citizen_id' => $survivorId, 'classification_id' => $classification['classification_id'], 'valid_to' => null,
            ])->countAllResults() > 0;
            if ($duplicate) {
                $this->db->table('cims_citizen_classifications')->where('id', $classification['id'])->update(['valid_to' => Time::now('Asia/Manila')->toDateString()]);
            } else {
                $this->db->table('cims_citizen_classifications')->where('id', $classification['id'])->update(['citizen_id' => $survivorId]);
            }
        }
    }

    private function moveMemberships(int $sourceId, int $survivorId, int $actorId): void
    {
        $today = Time::now('Asia/Manila')->toDateString();
        foreach ($this->db->table('cims_household_members')->where(['citizen_id' => $sourceId, 'left_at' => null])->get()->getResultArray() as $membership) {
            $duplicate = $this->db->table('cims_household_members')->where([
                'citizen_id' => $survivorId, 'household_id' => $membership['household_id'], 'is_primary' => 1, 'left_at' => null,
            ])->countAllResults() > 0;
            if ($duplicate) {
                $this->db->table('cims_household_members')->where('id', $membership['id'])->update(['left_at' => $today]);
            } else {
                $this->db->table('cims_household_members')->where('id', $membership['id'])->update(['citizen_id' => $survivorId]);
            }
            $this->db->table('cims_households')->where('id', $membership['household_id'])->where('head_citizen_id', $sourceId)->update([
                'head_citizen_id' => $survivorId, 'updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            if ($this->db->affectedRows() === 1) {
                $this->db->table('cims_households')->where('id', $membership['household_id'])->set('version', 'version + 1', false)->update();
            }
        }
    }

    private function moveRelationships(int $sourceId, int $survivorId): void
    {
        $today = Time::now('Asia/Manila')->toDateString();
        foreach ($this->db->table('cims_citizen_relationships')->where('effective_to', null)->groupStart()
            ->where('citizen_id', $sourceId)->orWhere('related_citizen_id', $sourceId)->groupEnd()->get()->getResultArray() as $relation) {
            $left = (int) $relation['citizen_id'] === $sourceId ? $survivorId : (int) $relation['citizen_id'];
            $right = (int) $relation['related_citizen_id'] === $sourceId ? $survivorId : (int) $relation['related_citizen_id'];
            if ($left === $right || $this->db->table('cims_citizen_relationships')->where([
                'citizen_id' => $left, 'related_citizen_id' => $right, 'relationship_type' => $relation['relationship_type'], 'effective_to' => null,
            ])->countAllResults() > 0) {
                $this->db->table('cims_citizen_relationships')->where('id', $relation['id'])->update(['effective_to' => $today]);
            } else {
                $this->db->table('cims_citizen_relationships')->where('id', $relation['id'])->update(['citizen_id' => $left, 'related_citizen_id' => $right]);
            }
        }
    }

    private function movePortalLinks(int $sourceId, int $survivorId): void
    {
        foreach ($this->db->table('cims_portal_links')->where('citizen_id', $sourceId)->get()->getResultArray() as $link) {
            $exists = $this->db->table('cims_portal_links')->where([
                'user_id' => $link['user_id'], 'citizen_id' => $survivorId, 'relationship_type' => $link['relationship_type'],
            ])->countAllResults() > 0;
            if ($exists) {
                $this->db->table('cims_portal_links')->where('id', $link['id'])->update(['link_status' => 'merged']);
            } else {
                $this->db->table('cims_portal_links')->where('id', $link['id'])->update(['citizen_id' => $survivorId]);
            }
        }
    }

    private function assertNoParentChildCycle(int $citizenId, int $relatedId, string $type): void
    {
        if (! in_array($type, ['parent', 'child'], true)) {
            return;
        }
        $parent = $type === 'parent' ? $relatedId : $citizenId;
        $child = $type === 'parent' ? $citizenId : $relatedId;
        $edges = $this->db->table('cims_citizen_relationships')->select('citizen_id, related_citizen_id, relationship_type')
            ->where('effective_to', null)->where('verification_status !=', 'rejected')->whereIn('relationship_type', ['parent', 'child'])->get()->getResultArray();
        $children = [];
        foreach ($edges as $edge) {
            if ($edge['relationship_type'] === 'child') {
                $children[(int) $edge['citizen_id']][] = (int) $edge['related_citizen_id'];
            } else {
                $children[(int) $edge['related_citizen_id']][] = (int) $edge['citizen_id'];
            }
        }
        $pending = [$child];
        $visited = [];
        while ($pending !== []) {
            $current = array_pop($pending);
            if ($current === $parent) {
                throw new DomainException('This parent-child relationship would create a cycle.');
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            array_push($pending, ...($children[$current] ?? []));
        }
    }

    private function table(string $name): string
    {
        return $this->db->escapeIdentifiers($this->db->prefixTable($name));
    }

    private function assertTransaction(): void
    {
        if (! $this->db->transStatus()) {
            throw new RuntimeException('The identity workflow could not be committed.');
        }
    }
}
