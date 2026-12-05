<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

class CimsRegistryModel
{
    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function dashboardStats(): array
    {
        $citizens = $this->db->table('cims_citizens')->select("COUNT(*) AS total, SUM(record_status = 'active') AS active, SUM(record_status = 'active' AND verification_status = 'verified') AS verified, SUM(record_status = 'active' AND verification_status <> 'verified') AS unverified", false)->get()->getRowArray() ?? [];
        $residency = $this->db->table('cims_citizens')->select('residency_status, COUNT(*) AS total')->where('record_status', 'active')->groupBy('residency_status')->get()->getResultArray();
        $households = $this->db->table('cims_households')->where('status', 'active')->countAllResults();
        $barangays = $this->db->table('cims_citizens c')->select('b.name, COUNT(DISTINCT c.id) AS total')
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')
            ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->where('c.record_status', 'active')->groupBy('b.id, b.name')->orderBy('b.name')->get()->getResultArray();
        $monthExpression = $this->db->DBDriver === 'SQLite3'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";
        $recent = $this->db->table('cims_citizens')->select($monthExpression . ' AS month, COUNT(*) AS total', false)
            ->where('created_at >=', gmdate('Y-m-d H:i:s', strtotime('-11 months')))->groupBy('month')->orderBy('month')->get()->getResultArray();

        return [
            'citizens' => array_map('intval', $citizens),
            'residency' => $residency,
            'households' => $households,
            'barangays' => $barangays,
            'registrations' => $recent,
        ];
    }

    public function citizensData(array $request, bool $includeClassifications = false): array
    {
        $draw = max(0, (int) ($request['draw'] ?? 0));
        $start = max(0, (int) ($request['start'] ?? 0));
        $length = min(100, max(1, (int) ($request['length'] ?? 10)));
        $recordsTotal = $this->db->table('cims_citizens')->where('record_status', 'active')->countAllResults();
        $builder = $this->citizenQuery($includeClassifications);
        $this->applyCitizenFilters($builder, $request);
        $filtered = (clone $builder)->countAllResults(false);
        $this->orderCitizenQuery($builder, $request);
        $rows = $builder->limit($length, $start)->get()->getResultArray();
        $qrStatuses = $this->qrStatusesForCitizens(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $row['age'] = $row['birth_date'] ? (new \DateTimeImmutable($row['birth_date']))->diff(new \DateTimeImmutable('today'))->y : null;
            $row['full_name'] = trim(implode(' ', array_filter([$row['first_name'], $row['middle_name'], $row['last_name'], $row['suffix']])));
            $row['qr_status'] = $qrStatuses[(int) $row['id']] ?? 'None';
        }
        unset($row);
        return ['draw' => $draw, 'recordsTotal' => $recordsTotal, 'recordsFiltered' => (int) $filtered, 'data' => $rows];
    }

    private function qrStatusesForCitizens(array $citizenIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $citizenIds))));
        if ($ids === [] || ! $this->db->tableExists('cims_qr_credentials')) {
            return [];
        }
        $rows = $this->db->table('cims_qr_credentials')
            ->select('citizen_id, expires_at')
            ->whereIn('citizen_id', $ids)
            ->where('revoked_at', null)
            ->orderBy('issued_at', 'DESC')
            ->get()
            ->getResultArray();
        $now = gmdate('Y-m-d H:i:s');
        $statuses = [];
        foreach ($rows as $row) {
            $cid = (int) $row['citizen_id'];
            if (isset($statuses[$cid])) {
                continue;
            }
            $statuses[$cid] = (! empty($row['expires_at']) && $row['expires_at'] <= $now) ? 'Expired' : 'Active';
        }
        return $statuses;
    }

    /** Return a deliberately limited export projection; encrypted contacts and identifiers are never exported. */
    public function citizensForExport(array $request = []): array
    {
        $builder = $this->db->table('cims_citizens c')->select('c.cid, c.first_name, c.middle_name, c.last_name, c.suffix, c.birth_date, c.sex, c.civil_status, c.nationality, c.occupation, c.educational_attainment, c.residency_status, c.verification_status, c.record_status, c.record_source, b.name AS barangay, h.household_no')
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->join('cims_household_members hm', 'hm.citizen_id = c.id AND hm.is_primary = 1 AND hm.left_at IS NULL', 'left')
            ->join('cims_households h', "h.id = hm.household_id AND h.status = 'active'", 'left')->where('c.record_status', 'active');
        $this->applyCitizenFilters($builder, $request);
        return $builder->orderBy('c.last_name')->orderBy('c.first_name')->get()->getResultArray();
    }

    public function citizen(int $id): ?array
    {
        $citizen = $this->db->table('cims_citizens c')->select('c.*, a.purok, a.street, a.house_no, a.building, a.landmark, a.postal_code, a.municipality, a.province, a.barangay_id, b.name AS barangay_name')
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')
            ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->where('c.id', $id)->where('c.record_status', 'active')->get()->getRowArray();
        if ($citizen === null) {
            return null;
        }
        $citizen['contact_types'] = $this->db->table('cims_citizen_contacts')->select('id, contact_type, is_primary, verified_at')->where('citizen_id', $id)->get()->getResultArray();
        $citizen['households'] = $this->db->table('cims_household_members hm')->select('h.id, h.household_no, h.reference_label, hm.relationship_type, hm.joined_at, hm.left_at')
            ->join('cims_households h', 'h.id = hm.household_id')->where('hm.citizen_id', $id)->orderBy('hm.id', 'DESC')->get()->getResultArray();
        $citizen['classifications'] = $this->db->table('cims_citizen_classifications cc')->select('g.name AS group_name, x.name AS classification_name, cc.verification_status, cc.valid_from, cc.valid_to')
            ->join('cims_classifications x', 'x.id = cc.classification_id')->join('cims_classification_groups g', 'g.id = x.group_id')
            ->where('cc.citizen_id', $id)->orderBy('g.name')->get()->getResultArray();
        $citizen['history'] = $this->db->table('cims_audit_logs')->select('action, created_at')->where('subject_type', 'citizen')->where('subject_id', $id)->orderBy('created_at', 'DESC')->limit(30)->get()->getResultArray();
        return $citizen;
    }

    public function householdsData(array $request): array
    {
        $draw = max(0, (int) ($request['draw'] ?? 0));
        $start = max(0, (int) ($request['start'] ?? 0));
        $length = min(100, max(1, (int) ($request['length'] ?? 10)));
        $recordsTotal = $this->db->table('cims_households')->where('status', 'active')->countAllResults();
        $builder = $this->householdQuery();
        $search = trim((string) ($request['search']['value'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()->like('h.household_no', $search)->orLike('h.reference_label', $search)
                ->orLike('b.name', $search)->orLike('c.first_name', $search)->orLike('c.last_name', $search)->groupEnd();
        }
        $filtered = (clone $builder)->countAllResults(false);
        $columnMap = [0 => 'h.household_no', 1 => 'h.reference_label', 2 => 'b.name', 3 => 'member_count', 4 => 'h.verification_status', 5 => 'h.updated_at'];
        $order = $request['order'][0] ?? [];
        $index = (int) ($order['column'] ?? 5);
        $builder->orderBy($columnMap[$index] ?? 'h.updated_at', strtolower((string) ($order['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC');
        $rows = $builder->limit($length, $start)->get()->getResultArray();
        return ['draw' => $draw, 'recordsTotal' => $recordsTotal, 'recordsFiltered' => (int) $filtered, 'data' => $rows];
    }

    public function household(int $id): ?array
    {
        $household = $this->householdQuery()->where('h.id', $id)->get()->getRowArray();
        if ($household === null) {
            return null;
        }
        $household['members'] = $this->db->table('cims_household_members hm')->select('hm.*, c.cid, c.first_name, c.middle_name, c.last_name, c.suffix, c.record_status')
            ->join('cims_citizens c', 'c.id = hm.citizen_id')->where('hm.household_id', $id)->orderBy('hm.left_at')->orderBy('c.last_name')->get()->getResultArray();
        $household['history'] = $this->db->table('cims_household_history')->select('event_type, event_at')->where('household_id', $id)->orderBy('event_at', 'DESC')->limit(20)->get()->getResultArray();
        return $household;
    }

    public function activeCitizens(): array
    {
        return $this->db->table('cims_citizens')->select('id, cid, first_name, middle_name, last_name, suffix')
            ->where('record_status', 'active')->orderBy('last_name')->orderBy('first_name')->get()->getResultArray();
    }

    public function barangays(): array
    {
        return $this->db->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray();
    }

    public function classifications(): array
    {
        return $this->db->table('cims_classifications x')->select('x.id, x.code, x.name, g.name AS group_name')
            ->join('cims_classification_groups g', 'g.id = x.group_id')->where('x.active', 1)->where('g.active', 1)
            ->orderBy('g.name')->orderBy('x.name')->get()->getResultArray();
    }

    public function allClassificationGroups(): array
    {
        return $this->db->table('cims_classification_groups')
            ->orderBy('name')
            ->get()
            ->getResultArray();
    }

    public function allClassifications(): array
    {
        return $this->db->table('cims_classifications x')
            ->select('x.id, x.group_id, x.code, x.name, x.active, g.name AS group_name, g.active AS group_active')
            ->join('cims_classification_groups g', 'g.id = x.group_id')
            ->orderBy('g.name')
            ->orderBy('x.name')
            ->get()
            ->getResultArray();
    }

    public function rolesWithPermissions(): array
    {
        return $this->db->table('user_role')->orderBy('role_name')->get()->getResultArray();
    }

    public function permissionDefinitions(): array
    {
        return $this->db->table('cims_permissions')->orderBy('permission_code')->get()->getResultArray();
    }

    public function rolePermissionIds(int $roleId): array
    {
        return array_map('intval', array_column($this->db->table('cims_role_permissions')->select('permission_id')->where('role_id', $roleId)->get()->getResultArray(), 'permission_id'));
    }

    private function citizenQuery(bool $includeClassifications = false)
    {
        $cc = $this->tableName('cims_citizen_classifications');
        $classifications = $this->tableName('cims_classifications');
        $classification = $includeClassifications
            ? "(SELECT GROUP_CONCAT(x.name" . ($this->db->DBDriver === 'SQLite3' ? '' : " ORDER BY x.name SEPARATOR ', '") . ") FROM {$cc} cc JOIN {$classifications} x ON x.id = cc.classification_id WHERE cc.citizen_id = c.id AND cc.valid_to IS NULL) AS classification_summary"
            : "'' AS classification_summary";
        return $this->db->table('cims_citizens c')->select('c.id, c.cid, c.first_name, c.middle_name, c.last_name, c.suffix, c.sex, c.birth_date, c.residency_status, c.verification_status, c.record_status, c.record_source, c.updated_at, b.name AS barangay, h.household_no, ' . $classification, false)
            ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
            ->join('cims_addresses a', 'a.id = ca.address_id', 'left')
            ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->join('cims_household_members hm', 'hm.citizen_id = c.id AND hm.is_primary = 1 AND hm.left_at IS NULL', 'left')
            ->join('cims_households h', "h.id = hm.household_id AND h.status = 'active'", 'left')
            ->where('c.record_status', 'active');
    }

    private function applyCitizenFilters($builder, array $request): void
    {
        $search = trim((string) ($request['search']['value'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()->like('c.cid', $search)->orLike('c.first_name', $search)->orLike('c.middle_name', $search)
                ->orLike('c.last_name', $search)->orLike('b.name', $search)->orLike('h.household_no', $search)->groupEnd();
        }
        $columns = [0 => 'c.cid', 1 => 'c.last_name', 2 => 'c.sex', 4 => 'b.name', 5 => 'c.residency_status', 6 => 'h.household_no', 8 => 'c.verification_status'];
        foreach (($request['columns'] ?? []) as $index => $column) {
            $value = trim((string) ($column['search']['value'] ?? ''));
            if ($value !== '' && isset($columns[$index])) {
                $builder->like($columns[$index], $value);
            }
        }
        foreach (['barangay_id' => 'a.barangay_id', 'residency_status' => 'c.residency_status', 'verification_status' => 'c.verification_status', 'record_source' => 'c.record_source'] as $key => $field) {
            if (isset($request[$key]) && $request[$key] !== '') {
                $builder->where($field, $request[$key]);
            }
        }
    }

    private function orderCitizenQuery($builder, array $request): void
    {
        $byData = [
            'cid' => 'c.cid', 'full_name' => 'c.last_name', 'sex' => 'c.sex', 'age' => 'c.birth_date',
            'barangay' => 'b.name', 'residency_status' => 'c.residency_status', 'household_no' => 'h.household_no',
            'verification_status' => 'c.verification_status', 'record_status' => 'c.record_status', 'updated_at' => 'c.updated_at',
        ];
        $map = [0 => 'c.cid', 1 => 'c.last_name', 2 => 'c.sex', 3 => 'c.birth_date', 4 => 'b.name', 5 => 'c.residency_status', 6 => 'h.household_no', 8 => 'c.verification_status', 9 => 'c.record_status', 10 => 'c.updated_at'];
        $orders = $request['order'] ?? [];
        if ($orders === []) {
            $builder->orderBy('c.last_name', 'ASC')->orderBy('c.first_name', 'ASC');
            return;
        }
        foreach (array_slice($orders, 0, 3) as $order) {
            $index = (int) ($order['column'] ?? -1);
            $dataKey = (string) ($request['columns'][$index]['data'] ?? '');
            $column = $byData[$dataKey] ?? ($map[$index] ?? null);
            if ($column !== null) {
                $builder->orderBy($column, strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC');
            }
        }
    }

    private function householdQuery()
    {
        $members = $this->tableName('cims_household_members');
        $hasCbmsLinks = $this->db->tableExists('cims_cbms_household_links');
        $cbmsSelect = $hasCbmsLinks ? ', CASE WHEN cbl.id IS NOT NULL THEN 1 ELSE 0 END AS is_cbms_imported' : ', 0 AS is_cbms_imported';
        $builder = $this->db->table('cims_households h')->select("h.id, h.household_no, h.reference_label, h.head_citizen_id, h.version, h.verification_status, h.status, h.updated_at, a.purok, a.street, a.barangay_id, b.name AS barangay, a.house_no, a.building, a.landmark, a.postal_code, a.municipality, a.province, h.household_type, h.housing_tenure, h.structure_type, h.water_source, h.electricity_access, h.sanitation_facility, h.internet_access, h.cooking_fuel, h.income_bracket, h.livelihood, c.first_name AS head_first_name, c.last_name AS head_last_name, (SELECT COUNT(*) FROM {$members} hm WHERE hm.household_id = h.id AND hm.left_at IS NULL AND hm.is_primary = 1) AS member_count{$cbmsSelect}", false)
            ->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
            ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
            ->join('cims_citizens c', 'c.id = h.head_citizen_id', 'left');
        if ($hasCbmsLinks) {
            $builder->join('cims_cbms_household_links cbl', 'cbl.household_id = h.id', 'left');
        }
        return $builder->where('h.status', 'active');
    }

    private function tableName(string $table): string
    {
        return $this->db->escapeIdentifiers($this->db->prefixTable($table));
    }
}
