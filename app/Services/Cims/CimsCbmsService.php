<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;

class CimsCbmsService
{
    private CimsAuditService $audit;

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->audit = new CimsAuditService($this->db);
    }

    public function rounds(): array
    {
        return $this->db->table('cims_cbms_rounds r')->select('r.*, b.name AS barangay, (SELECT COUNT(*) FROM cims_cbms_observations o WHERE o.round_id = r.id) AS observation_count', false)
            ->join('cims_barangays b', 'b.id = r.barangay_id', 'left')->orderBy('r.created_at', 'DESC')->limit(200)->get()->getResultArray();
    }

    public function createRound(array $input, int $actorId): int
    {
        $code = strtoupper(trim((string) ($input['round_code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        if (preg_match('/^[A-Z0-9_-]{2,40}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 160) {
            throw new InvalidArgumentException('Provide a round code (2–40 letters, numbers, dashes, or underscores) and a name up to 160 characters.');
        }
        $status = in_array($input['status'] ?? '', ['open', 'closed'], true) ? $input['status'] : 'open';
        $date = trim((string) ($input['collection_date'] ?? ''));
        if ($date !== '' && ! $this->validDate($date)) throw new InvalidArgumentException('Use a valid collection date in YYYY-MM-DD format.');
        $barangay = (int) ($input['barangay_id'] ?? 0);
        if ($barangay > 0 && $this->db->table('cims_barangays')->where(['id' => $barangay, 'active' => 1])->countAllResults() !== 1) throw new InvalidArgumentException('Select an active barangay.');
        $this->db->table('cims_cbms_rounds')->insert([
            'round_code' => $code, 'name' => $name, 'collection_date' => $date !== '' ? $date : null,
            'barangay_id' => $barangay ?: null, 'source' => mb_substr(trim((string) ($input['source'] ?? '')), 0, 80),
            'status' => $status, 'created_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        $this->audit->record($actorId, 'cbms.round.created', 'cbms_round', $id, ['round_code' => $code]);
        return $id;
    }

    public function round(int $id): ?array
    {
        $round = $this->db->table('cims_cbms_rounds r')->select('r.*, b.name AS barangay')->join('cims_barangays b', 'b.id = r.barangay_id', 'left')->where('r.id', $id)->get()->getRowArray();
        if ($round === null) return null;
        $round['observations'] = $this->db->table('cims_cbms_observations o')->select('o.*, h.household_no, h.reference_label, b.name AS barangay')
            ->join('cims_households h', 'h.id = o.household_id')->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
            ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')->where('o.round_id', $id)->orderBy('b.name')->orderBy('h.household_no')->orderBy('o.indicator_code')->get()->getResultArray();
        return $round;
    }

    public function closeRound(int $id, int $actorId): void
    {
        $round = $this->db->table('cims_cbms_rounds')->where(['id' => $id, 'status' => 'open'])->get()->getRowArray();
        if ($round === null) throw new DomainException('This CBMS round is already closed or was not found.');
        $this->db->table('cims_cbms_rounds')->where(['id' => $id, 'status' => 'open'])->update(['status' => 'closed', 'updated_at' => gmdate('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() !== 1) throw new DomainException('The CBMS round changed before it could be closed. Reload and try again.');
        $this->audit->record($actorId, 'cbms.round.closed', 'cbms_round', $id, ['round_code' => $round['round_code']]);
    }

    public function saveObservation(int $roundId, array $input, int $actorId): void
    {
        $round = $this->db->table('cims_cbms_rounds')->where('id', $roundId)->get()->getRowArray();
        if ($round === null || $round['status'] !== 'open') throw new DomainException('This CBMS round is missing or closed.');
        $householdId = (int) ($input['household_id'] ?? 0);
        $household = $this->db->table('cims_households h')->select('h.id, a.barangay_id')->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
            ->where(['h.id' => $householdId, 'h.status' => 'active'])->get()->getRowArray();
        if ($household === null) throw new InvalidArgumentException('Select an active household.');
        if (! empty($round['barangay_id']) && (int) ($household['barangay_id'] ?? 0) !== (int) $round['barangay_id']) throw new InvalidArgumentException('Select a household from this collection round’s barangay.');
        $indicator = strtoupper(trim((string) ($input['indicator_code'] ?? '')));
        $value = trim((string) ($input['value_text'] ?? ''));
        if (preg_match('/^[A-Z0-9_.-]{2,80}$/', $indicator) !== 1 || $value === '' || mb_strlen($value) > 1000) throw new InvalidArgumentException('Provide a valid indicator code and a response up to 1,000 characters.');
        $now = gmdate('Y-m-d H:i:s');
        $existing = $this->db->table('cims_cbms_observations')->where(['round_id' => $roundId, 'household_id' => $householdId, 'indicator_code' => $indicator])->get()->getRowArray();
        $data = ['value_text' => $value, 'remarks' => mb_substr(trim((string) ($input['remarks'] ?? '')), 0, 500), 'updated_at' => $now];
        if ($existing === null) {
            $this->db->table('cims_cbms_observations')->insert($data + ['round_id' => $roundId, 'household_id' => $householdId, 'indicator_code' => $indicator, 'verification_status' => 'unverified', 'collected_by' => $actorId, 'created_at' => $now]);
        } else {
            $this->db->table('cims_cbms_observations')->where('id', $existing['id'])->update($data + ['verification_status' => 'unverified', 'collected_by' => $actorId, 'reviewed_by' => null]);
        }
        $this->audit->record($actorId, 'cbms.observation.saved', 'cbms_observation', $existing === null ? (int) $this->db->insertID() : (int) $existing['id'], ['round_id' => $roundId, 'household_id' => $householdId, 'indicator_code' => $indicator]);
    }

    public function reviewObservation(int $id, string $decision, int $actorId): void
    {
        if (! in_array($decision, ['verified', 'rejected'], true)) throw new InvalidArgumentException('Choose a valid review decision.');
        $this->db->table('cims_cbms_observations')->where('id', $id)->update(['verification_status' => $decision, 'reviewed_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() < 1) throw new DomainException('The CBMS observation was not found.');
        $this->audit->record($actorId, 'cbms.observation.' . $decision, 'cbms_observation', $id);
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
