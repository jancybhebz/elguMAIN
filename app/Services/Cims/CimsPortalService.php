<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class CimsPortalService
{
    private CimsAuditService $audit;
    private CimsNotificationService $notifications;

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->audit = new CimsAuditService($this->db);
        $this->notifications = new CimsNotificationService($this->db);
    }

    public function register(array $input): void
    {
        if (! filter_var(env('CIMS_PUBLIC_PORTAL_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            throw new DomainException('Citizen account enrollment is currently unavailable.');
        }
        if (! filter_var(env('CIMS_MAIL_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            throw new DomainException('Email verification must be configured before citizen accounts can enroll.');
        }
        $roleId = (int) env('CIMS_PORTAL_ROLE_ID', 0);
        if ($roleId < 2 || $this->db->table('user_role')->where('id', $roleId)->countAllResults() !== 1) {
            throw new DomainException('Citizen portal enrollment is not configured.');
        }
        if (config('Encryption')->key === '') {
            throw new DomainException('Citizen portal enrollment is not configured.');
        }
        $name = trim((string) ($input['fullname'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255) {
            throw new InvalidArgumentException('Enter your name and a valid email address.');
        }
        if (strlen($password) < 12 || strlen($password) > 4096) {
            throw new InvalidArgumentException('Choose a password with at least 12 characters.');
        }
        if ($this->db->table('users')->where('username', $email)->countAllResults() > 0) {
            throw new InvalidArgumentException('An account with that email address already exists.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('users')->insert([
                'fullname' => $name, 'username' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $roleId, 'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $userId = (int) $this->db->insertID();
            $token = bin2hex(random_bytes(32));
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('cims_portal_email_verifications')->insert([
                'user_id' => $userId, 'token_hash' => hash('sha256', $token),
                'expires_at' => gmdate('Y-m-d H:i:s', time() + 86400), 'created_at' => $now,
            ]);
            $publicBase = rtrim((string) env('CIMS_PUBLIC_BASE_URL', base_url()), '/');
            if (ENVIRONMENT === 'production' && parse_url($publicBase, PHP_URL_SCHEME) !== 'https') {
                throw new DomainException('CIMS_PUBLIC_BASE_URL must use HTTPS before citizen enrollment is enabled.');
            }
            $verificationUrl = $publicBase . '/citizen-portal/verify-email/' . $token;
            $this->notifications->queueEmail(
                $userId,
                'portal.email_verification',
                'Verify your Municipal Citizen Portal email',
                "Use this secure, single-use link within 24 hours to verify your email: {$verificationUrl}\n\nIf you did not create this account, ignore this message."
            );
            $this->audit->record(null, 'portal.account_registered', 'user', $userId);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            if ($exception instanceof InvalidArgumentException || $exception instanceof DomainException) {
                throw $exception;
            }
            throw new RuntimeException('Citizen portal enrollment could not be completed.');
        }
    }

    public function verifyEmail(string $token): bool
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return false;
        }
        $row = $this->db->table('cims_portal_email_verifications')->where('token_hash', hash('sha256', $token))
            ->where('verified_at', null)->where('expires_at >=', gmdate('Y-m-d H:i:s'))->get()->getRowArray();
        if ($row === null) {
            return false;
        }
        $this->db->table('cims_portal_email_verifications')->where('id', $row['id'])->where('verified_at', null)
            ->update(['verified_at' => gmdate('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() !== 1) {
            return false;
        }
        $this->audit->record((int) $row['user_id'], 'portal.email_verified', 'user', (int) $row['user_id']);
        return true;
    }

    public function emailVerified(int $userId): bool
    {
        return $this->db->table('cims_portal_email_verifications')->where('user_id', $userId)->where('verified_at !=', null)->countAllResults() > 0;
    }

    public function requestLink(int $userId, string $cid, string $relationship, string $note = ''): void
    {
        if (! $this->emailVerified($userId)) {
            throw new DomainException('Verify your account email before requesting a citizen record link.');
        }
        if (! in_array($relationship, ['self', 'guardian'], true)) {
            throw new InvalidArgumentException('Choose an available account relationship.');
        }
        $cid = strtoupper(trim($cid));
        if (preg_match('/^[A-Z0-9-]{5,32}$/', $cid) !== 1 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Enter a valid citizen number and a short note.');
        }
        $citizen = $this->db->table('cims_citizens')->select('id')->where(['cid' => $cid, 'record_status' => 'active'])->get()->getRowArray();
        if ($citizen === null) {
            throw new InvalidArgumentException('We could not submit that request. Check the citizen number or contact the municipal office.');
        }
        $citizenId = (int) $citizen['id'];
        if ($this->db->table('cims_portal_links')->where(['user_id' => $userId, 'citizen_id' => $citizenId, 'relationship_type' => $relationship, 'link_status' => 'active'])->countAllResults() > 0) {
            throw new DomainException('This citizen record is already linked to your portal account.');
        }
        $pending = $this->db->table('cims_portal_link_requests')->where([
            'user_id' => $userId, 'citizen_id' => $citizenId, 'relationship_type' => $relationship, 'status' => 'pending',
        ])->countAllResults();
        if ($pending > 0) {
            throw new DomainException('A link request for this record is already awaiting review.');
        }
        $this->db->table('cims_portal_link_requests')->insert([
            'user_id' => $userId, 'citizen_id' => $citizenId, 'relationship_type' => $relationship,
            'applicant_note' => trim($note) === '' ? null : trim($note), 'status' => 'pending', 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($userId, 'portal.link_requested', 'citizen', $citizenId, ['relationship_type' => $relationship]);
    }

    public function linkedCitizens(int $userId): array
    {
        return $this->db->table('cims_portal_links l')->select('c.id, c.cid, c.first_name, c.last_name, l.relationship_type')
            ->join('cims_citizens c', 'c.id = l.citizen_id')->where(['l.user_id' => $userId, 'l.link_status' => 'active', 'c.record_status' => 'active'])
            ->orderBy('c.last_name')->orderBy('c.first_name')->get()->getResultArray();
    }

    public function citizenForUser(int $userId, ?int $citizenId = null): ?array
    {
        $builder = $this->db->table('cims_portal_links l')->select('c.id, c.cid, c.first_name, c.middle_name, c.last_name, c.suffix, c.preferred_name, c.birth_date, c.birth_place, c.sex, c.civil_status, c.nationality, c.residency_status, c.verification_status, c.occupation, c.educational_attainment, c.updated_at, a.purok, a.street, a.house_no, a.building, a.landmark, b.name AS barangay_name, a.municipality, a.province')
            ->join('cims_citizens c', 'c.id = l.citizen_id')
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->where(['l.user_id' => $userId, 'l.link_status' => 'active', 'c.record_status' => 'active']);
        if ($citizenId !== null) {
            $builder->where('c.id', $citizenId);
        }
        return $builder->orderBy('c.id')->get()->getRowArray();
    }

    public function householdSummary(int $userId, int $citizenId): ?array
    {
        if ($this->citizenForUser($userId, $citizenId) === null) {
            return null;
        }
        return $this->db->table('cims_household_members hm')->select('h.household_no, h.reference_label, h.household_type, h.verification_status, a.purok, b.name AS barangay, (SELECT COUNT(*) FROM cims_household_members active_members WHERE active_members.household_id = h.id AND active_members.is_primary = 1 AND active_members.left_at IS NULL) AS member_count')
            ->join('cims_households h', "h.id = hm.household_id AND h.status = 'active'")
            ->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->where(['hm.citizen_id' => $citizenId, 'hm.is_primary' => 1, 'hm.left_at' => null])->get()->getRowArray();
    }

    public function submitProfileRequest(int $userId, int $citizenId, array $input): void
    {
        if ($this->citizenForUser($userId, $citizenId) === null) {
            throw new DomainException('A linked citizen record is required.');
        }
        $allowed = ['preferred_name', 'birth_place', 'sex', 'civil_status', 'nationality', 'residency_status', 'occupation', 'educational_attainment'];
        $changes = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $input)) {
                $value = trim((string) $input[$field]);
                if (mb_strlen($value) > 180) {
                    throw new InvalidArgumentException('One or more profile values are too long.');
                }
                $changes[$field] = $value;
            }
        }
        if ($changes === []) {
            throw new InvalidArgumentException('Enter at least one profile change to submit.');
        }
        $this->db->table('cims_portal_profile_requests')->insert([
            'user_id' => $userId, 'citizen_id' => $citizenId, 'requested_changes_json' => json_encode($changes, JSON_THROW_ON_ERROR),
            'status' => 'pending', 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($userId, 'portal.profile_change_submitted', 'citizen', $citizenId, ['fields' => array_keys($changes)]);
    }

    public function submitDataRequest(int $userId, int $citizenId, string $type, string $details = ''): void
    {
        if ($this->citizenForUser($userId, $citizenId) === null || ! in_array($type, ['access', 'correction', 'deletion', 'other'], true) || mb_strlen($details) > 500) {
            throw new InvalidArgumentException('Submit a valid request for a linked citizen record.');
        }
        $this->db->table('cims_portal_data_requests')->insert([
            'user_id' => $userId, 'citizen_id' => $citizenId, 'request_type' => $type,
            'details' => trim($details) === '' ? null : trim($details), 'status' => 'submitted', 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($userId, 'portal.data_request_submitted', 'citizen', $citizenId, ['request_type' => $type]);
    }

    public function myLinkRequests(int $userId): array
    {
        return $this->db->table('cims_portal_link_requests r')->select('r.relationship_type, r.status, r.review_note, r.created_at, r.reviewed_at, c.cid')
            ->join('cims_citizens c', 'c.id = r.citizen_id')->where('r.user_id', $userId)->orderBy('r.id', 'DESC')->limit(50)->get()->getResultArray();
    }

    public function myPortalRequests(int $userId, int $citizenId): array
    {
        if ($this->citizenForUser($userId, $citizenId) === null) {
            return ['profile' => [], 'data' => []];
        }
        return [
            'profile' => $this->db->table('cims_portal_profile_requests')->select('status, review_note, created_at, reviewed_at')->where(['user_id' => $userId, 'citizen_id' => $citizenId])->orderBy('id', 'DESC')->limit(30)->get()->getResultArray(),
            'data' => $this->db->table('cims_portal_data_requests')->select('request_type, status, details, created_at')->where(['user_id' => $userId, 'citizen_id' => $citizenId])->orderBy('id', 'DESC')->limit(30)->get()->getResultArray(),
        ];
    }

    public function reviewLink(int $requestId, int $reviewerId, bool $approve, string $note): void
    {
        if (mb_strlen($note) < 5 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Enter a review note between 5 and 500 characters.');
        }
        $this->db->transBegin();
        try {
            $request = $this->db->table('cims_portal_link_requests')->where(['id' => $requestId, 'status' => 'pending'])->get()->getRowArray();
            if ($request === null) {
                throw new DomainException('This link request is no longer awaiting review.');
            }
            if ((int) $request['user_id'] === $reviewerId) {
                throw new DomainException('A staff member cannot approve their own portal link request.');
            }
            if ($request['relationship_type'] === 'guardian' && $approve && mb_strlen($note) < 12) {
                throw new InvalidArgumentException('For a guardian link, record the evidence reviewed in the decision note.');
            }
            if ($approve) {
                $verified = $this->emailVerified((int) $request['user_id']);
                $citizen = $this->db->table('cims_citizens')->where(['id' => $request['citizen_id'], 'record_status' => 'active'])->countAllResults() === 1;
                if (! $verified || ! $citizen) {
                    throw new DomainException('The account email or citizen record is not eligible for linking.');
                }
                $existing = $this->db->table('cims_portal_links')->where([
                    'user_id' => $request['user_id'], 'citizen_id' => $request['citizen_id'], 'relationship_type' => $request['relationship_type'],
                ])->get()->getRowArray();
                if ($existing === null) {
                    $this->db->table('cims_portal_links')->insert([
                        'user_id' => $request['user_id'], 'citizen_id' => $request['citizen_id'], 'relationship_type' => $request['relationship_type'],
                        'link_status' => 'active', 'approved_by' => $reviewerId, 'approved_at' => gmdate('Y-m-d H:i:s'), 'created_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                } else {
                    $this->db->table('cims_portal_links')->where('id', $existing['id'])->update([
                        'link_status' => 'active', 'approved_by' => $reviewerId, 'approved_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                }
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('cims_portal_link_requests')->where('id', $requestId)->where('status', 'pending')->update([
                'status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $reviewerId, 'review_note' => trim($note), 'reviewed_at' => $now,
            ]);
            $this->notifications->queueEmail((int) $request['user_id'], 'portal.link_decision', 'Citizen portal account link update',
                $approve ? 'Your citizen record link request has been reviewed. Sign in to view the records approved for your account.' : 'Your citizen record link request has been reviewed. Sign in to view the decision or contact the municipal office.');
            $this->audit->record($reviewerId, 'portal.link_' . ($approve ? 'approved' : 'rejected'), 'citizen', (int) $request['citizen_id'], ['request_id' => $requestId, 'relationship_type' => $request['relationship_type']]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function pendingLinkRequests(): array
    {
        return $this->db->table('cims_portal_link_requests r')->select('r.id, r.relationship_type, r.applicant_note, r.created_at, u.fullname, u.username, c.cid, c.first_name, c.last_name')
            ->join('users u', 'u.id = r.user_id')->join('cims_citizens c', 'c.id = r.citizen_id')
            ->where('r.status', 'pending')->orderBy('r.created_at')->get()->getResultArray();
    }

    public function pendingProfileRequests(): array
    {
        return $this->db->table('cims_portal_profile_requests r')->select('r.id, r.user_id, r.citizen_id, r.requested_changes_json, r.created_at, c.cid, c.first_name, c.last_name, u.fullname AS requester_name')
            ->join('cims_citizens c', 'c.id = r.citizen_id')->join('users u', 'u.id = r.user_id')
            ->where('r.status', 'pending')->orderBy('r.created_at')->get()->getResultArray();
    }

    public function pendingDataRequests(): array
    {
        return $this->db->table('cims_portal_data_requests r')->select('r.id, r.user_id, r.citizen_id, r.request_type, r.details, r.created_at, c.cid, c.first_name, c.last_name, u.fullname AS requester_name')
            ->join('cims_citizens c', 'c.id = r.citizen_id')->join('users u', 'u.id = r.user_id')
            ->whereIn('r.status', ['submitted', 'in_review'])->orderBy('r.created_at')->get()->getResultArray();
    }

    public function reviewProfileRequest(int $requestId, int $reviewerId, bool $approve, string $note): void
    {
        if (mb_strlen(trim($note)) < 5 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Enter a review note between 5 and 500 characters.');
        }
        $this->db->transBegin();
        try {
            $request = $this->db->table('cims_portal_profile_requests')->where(['id' => $requestId, 'status' => 'pending'])->get()->getRowArray();
            if ($request === null || (int) $request['user_id'] === $reviewerId) {
                throw new DomainException('A different authorized officer must review this profile request.');
            }
            if ($approve) {
                $changes = json_decode($request['requested_changes_json'], true, 16, JSON_THROW_ON_ERROR);
                $citizen = $this->db->table('cims_citizens')->where(['id' => $request['citizen_id'], 'record_status' => 'active'])->get()->getRowArray();
                if ($citizen === null) {
                    throw new DomainException('Active citizen record was not found.');
                }
                $changes['version'] = (int) $citizen['version'];
                (new CimsRegistryService($this->db))->updateCitizen((int) $request['citizen_id'], $changes, $reviewerId);
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('cims_portal_profile_requests')->where(['id' => $requestId, 'status' => 'pending'])->update([
                'status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $reviewerId, 'review_note' => trim($note), 'reviewed_at' => $now,
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This profile request changed while it was being reviewed.');
            }
            $this->notifications->queueEmail((int) $request['user_id'], 'portal.profile_decision', 'Citizen profile request update', 'Your profile change request has been reviewed. Sign in to the citizen portal to view its status.');
            $this->audit->record($reviewerId, 'portal.profile_request_' . ($approve ? 'approved' : 'rejected'), 'citizen', (int) $request['citizen_id'], ['request_id' => $requestId]);
            $this->assertTransaction();
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function reviewDataRequest(int $requestId, int $reviewerId, string $decision, string $note): void
    {
        if (! in_array($decision, ['in_review', 'closed'], true) || mb_strlen(trim($note)) < 5 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Choose a request status and enter a review note.');
        }
        $request = $this->db->table('cims_portal_data_requests')->whereIn('status', ['submitted', 'in_review'])->where('id', $requestId)->get()->getRowArray();
        if ($request === null || (int) $request['user_id'] === $reviewerId) {
            throw new DomainException('A different authorized officer must review this privacy request.');
        }
        $this->db->table('cims_portal_data_requests')->where('id', $requestId)->whereIn('status', ['submitted', 'in_review'])->update([
            'status' => $decision, 'reviewed_by' => $reviewerId, 'review_note' => trim($note), 'reviewed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->notifications->queueEmail((int) $request['user_id'], 'portal.privacy_request_update', 'Privacy request update', 'Your privacy request was updated by the municipal review team. Sign in to the citizen portal for the request status.');
        $this->audit->record($reviewerId, 'portal.data_request_' . $decision, 'citizen', (int) $request['citizen_id'], ['request_id' => $requestId]);
    }

    private function assertTransaction(): void
    {
        if (! $this->db->transStatus()) {
            throw new RuntimeException('The portal operation could not be committed.');
        }
    }
}
