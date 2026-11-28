<?php

namespace App\Services\HrSystem;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Safe access to imported HRMIS reference tables used by the Libraries module. */
class ReferenceDataService
{
    /**
     * The legacy module also contains account, API, backup, email, SMS and sync
     * settings. Those tables are deliberately excluded from this generic editor.
     */
    private const RESOURCES = [
        'agency-profiles' => ['Agency profiles', 'tblAgency', 'agencyName'],
        'appointment-statuses' => ['Appointment types', 'tblAppointment', 'appointmentId'],
        'attendance-schemes' => ['Attendance schemes', 'tblAttendanceScheme', 'schemeCode'],
        'countries' => ['Countries', 'tblCountry', 'countryId'],
        'courses' => ['Courses', 'tblCourse', 'courseId'],
        'duties' => ['Duties and responsibilities', 'tblDuties', 'dutiesIndex'],
        'education-levels' => ['Education levels', 'tblEducationalLevel', 'levelId'],
        'exam-types' => ['Examination types', 'tblExamType', 'examId'],
        'holiday-types' => ['Holiday types', 'tblHoliday', 'holidayId'],
        'holidays' => ['Holiday dates', 'tblHolidayYear', 'holidayYearId'],
        'local-holidays' => ['Local holidays', 'tblLocalHoliday', 'localHolidayId'],
        'leave-types' => ['Leave types', 'tblLeave', 'leave_id'],
        'specific-leaves' => ['Specific leaves', 'tblSpecificLeave', 'specifyLeave_id'],
        'executive-offices' => ['Executive offices', 'tblGroup1', 'group1Code'],
        'services' => ['Services', 'tblGroup2', 'group2Code'],
        'divisions' => ['Divisions', 'tblGroup3', 'group3Code'],
        'sections' => ['Sections', 'tblGroup4', 'group4Code'],
        'departments' => ['Departments', 'tblGroup5', 'group5Code'],
        'payroll-groups' => ['Payroll groups', 'tblPayrollGroup', 'payrollGroupId'],
        'payroll-processes' => ['Payroll processes', 'tblPayrollProcess', 'processCode'],
        'philhealth-ranges' => ['PhilHealth ranges', 'tblPhilhealthRange', 'id'],
        'plantilla-groups' => ['Plantilla groups', 'tblPlantillaGroup', 'plantillaGroupCode'],
        'plantilla-duties' => ['Plantilla duties', 'tblPlantillaDuties', 'id'],
        'plantilla' => ['Plantilla positions', 'tblPlantilla', 'plantillaID'],
        'positions' => ['Positions', 'tblPosition', 'positionCode'],
        'project-codes' => ['Project codes', 'tblProjectCode', 'projectCode'],
        'salary-schedule-versions' => ['Salary schedule versions', 'tblSalarySchedVersion', 'version'],
        'salary-schedule-rates' => ['Salary schedule rates', 'tblSalarySched', 'id'],
        'scholarships' => ['Scholarships', 'tblScholarship', 'id'],
        'separation-modes' => ['Separation modes', 'tblSeparationCause', 'separationCode'],
        'service-codes' => ['Service codes', 'tblServiceCode', 'serviceId'],
        'signatories' => ['Signatories', 'tblSignatory', 'signatoryId'],
        'zones' => ['Zones', 'tblzone', 'zoneCode'],
    ];

    private const BLOCKED_COLUMN = '/(?:password|passwd|secret|token|api.?key|credential|private.?key|certificate|blob|image|photo|account|username|email|phone|mobile)/i';

    private const DEPENDENCIES = [
        'appointment-statuses' => [['tblEmpPosition', 'appointmentCode'], ['tblEmpAppointment', 'appointmentCode'], ['tblPayrollProcess', 'appointmentCode']],
        'attendance-schemes' => [['tblEmpPosition', 'schemeCode'], ['tblAttendanceScheme_Online_DTR', 'schemeCode']],
        'duties' => [['tblPlantillaDuties', 'dutiesIndex']],
        'exam-types' => [['tblPlantilla', 'examCode']],
        'holiday-types' => [['tblHolidayYear', 'holidayCode'], ['tblLocalHoliday', 'holidayCode']],
        'leave-types' => [['tblSpecificLeave', 'leaveCode'], ['tblEmpLeave', 'leaveCode']],
        'executive-offices' => [['tblGroup2', 'group1Code']],
        'services' => [['tblGroup3', 'group2Code']],
        'divisions' => [['tblGroup4', 'group3Code']],
        'sections' => [['tblGroup5', 'group4Code']],
        'departments' => [['tblEmpPosition', 'group5'], ['tblPlantilla', 'group5Code']],
        'payroll-groups' => [['tblSignatory', 'payrollGroupCode'], ['tblEmpAccount', 'payrollGroupCode']],
        'payroll-processes' => [['tblPayroll', 'processCode']],
        'plantilla-groups' => [['tblPlantilla', 'plantillaGroupCode']],
        'positions' => [['tblEmpPosition', 'positionCode'], ['tblEmpAppointment', 'positionCode'], ['tblPlantilla', 'positionCode']],
        'project-codes' => [['tblPayrollGroup', 'projectCode']],
        'salary-schedule-versions' => [['tblSalarySched', 'version'], ['tblPlantilla', 'salarySchedVersion']],
        'salary-schedule-rates' => [['tblEmpPosition', 'salarySchedId']],
        'separation-modes' => [['tblEmpPersonal', 'separationCause']],
        'service-codes' => [['tblEmpPosition', 'serviceCode']],
    ];

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    /** @return array<string, array{label:string, table:string, key:string, available:bool, status:string}> */
    public function resources(): array
    {
        $result = [];
        foreach (self::RESOURCES as $slug => [$label, $table, $key]) {
            $actual = $this->resolveTable($table);
            $actualKey = $actual === null ? $key : $this->resolveKey($actual);
            $available = $actual !== null && $actualKey !== null;
            $result[$slug] = [
                'label' => $label,
                'table' => $actual ?? $table,
                'key' => $actualKey ?? $key,
                'available' => $available,
                'status' => $actual === null ? 'Not imported' : ($available ? 'Available' : 'Needs dedicated workflow'),
            ];
        }
        return $result;
    }

    public function resource(string $slug): array
    {
        if (! isset(self::RESOURCES[$slug])) {
            throw new RuntimeException('Unknown HR reference-data resource.');
        }
        [$label, $table, $key] = self::RESOURCES[$slug];
        $actual = $this->resolveTable($table);
        if ($actual === null) {
            throw new RuntimeException('This HRMIS reference table is not available in the imported database.');
        }
        $actualKey = $this->resolveKey($actual);
        if ($actualKey === null) {
            throw new RuntimeException('This reference table does not expose a safe single-column record key.');
        }
        $fields = $this->editableFields($actual, $actualKey);
        return ['slug' => $slug, 'label' => $label, 'table' => $actual, 'key' => $actualKey, 'fields' => $fields];
    }

    public function rows(string $slug, string $search = '', int $limit = 100): array
    {
        $resource = $this->resource($slug);
        $fields = $this->editableFields($resource['table'], $resource['key']);
        $builder = $this->db->table($resource['table'])->select(array_keys($fields));
        if ($search !== '') {
            $builder->groupStart();
            $first = true;
            foreach ($fields as $field => $meta) {
                if (! in_array($meta['type'], ['varchar', 'char', 'text', 'tinytext', 'mediumtext', 'longtext'], true)) {
                    continue;
                }
                $first ? $builder->like($field, $search) : $builder->orLike($field, $search);
                $first = false;
            }
            if ($first) {
                $builder->where($resource['key'], $search);
            }
            $builder->groupEnd();
        }
        if (isset($fields[$resource['key']])) {
            $builder->orderBy($resource['key'], 'ASC');
        }
        return $builder->limit(max(1, min($limit, 250)))->get()->getResultArray();
    }

    public function find(string $slug, string $id): ?array
    {
        $resource = $this->resource($slug);
        return $this->db->table($resource['table'])->select(array_keys($resource['fields']))->where($resource['key'], $id)->get(1)->getRowArray();
    }

    public function save(string $slug, array $input, ?string $id = null): bool
    {
        $resource = $this->resource($slug);
        $fields = $this->editableFields($resource['table'], $resource['key']);
        $data = [];
        if ($id === null && isset($fields[$resource['key']]) && ! $fields[$resource['key']]['auto_increment'] && trim((string) ($input[$resource['key']] ?? '')) === '') {
            throw new RuntimeException($fields[$resource['key']]['label'] . ' is required.');
        }
        foreach ($fields as $name => $meta) {
            if (($name === $resource['key'] && ($id !== null || $meta['auto_increment'])) || ! array_key_exists($name, $input)) {
                continue;
            }
            $value = $input[$name];
            if (is_array($value)) {
                throw new RuntimeException('Invalid value for ' . $name . '.');
            }
            $value = trim((string) $value);
            if ($value !== '' && in_array($meta['type'], ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint'], true) && ! preg_match('/^-?\d+$/', $value)) {
                throw new RuntimeException($meta['label'] . ' must be a whole number.');
            }
            if ($value !== '' && in_array($meta['type'], ['decimal', 'numeric', 'float', 'double', 'real'], true) && ! preg_match('/^-?(?:\d+(?:\.\d*)?|\.\d+)$/', $value)) {
                throw new RuntimeException($meta['label'] . ' must be a number.');
            }
            if ($value !== '' && $meta['type'] === 'date' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                throw new RuntimeException($meta['label'] . ' must be a valid date.');
            }
            if ($value === '' && ! $meta['nullable'] && $meta['default'] === null && ! $meta['auto_increment']) {
                throw new RuntimeException($meta['label'] . ' is required.');
            }
            if ($meta['max_length'] !== null && mb_strlen($value) > $meta['max_length']) {
                throw new RuntimeException($meta['label'] . ' is too long.');
            }
            $data[$name] = $value === '' && $meta['nullable'] ? null : $value;
        }

        if ($data === []) {
            throw new RuntimeException('Enter at least one editable value.');
        }
        $builder = $this->db->table($resource['table']);
        if ($id === null) {
            return $builder->insert($data);
        }
        return $builder->where($resource['key'], $id)->update($data);
    }

    public function delete(string $slug, string $id): bool
    {
        $resource = $this->resource($slug);
        foreach (self::DEPENDENCIES[$slug] ?? [] as [$expectedTable, $expectedColumn]) {
            $table = $this->resolveTable($expectedTable);
            if ($table === null || ! $this->hasColumn($table, $expectedColumn)) {
                continue;
            }
            if ($this->db->table($table)->where($expectedColumn, $id)->countAllResults() > 0) {
                throw new RuntimeException('This record is in use and cannot be deleted.');
            }
        }
        return $this->db->table($resource['table'])->where($resource['key'], $id)->delete();
    }

    private function editableFields(string $table, string $key): array
    {
        $fields = [];
        foreach ($this->db->getFieldData($table) as $field) {
            $name = (string) $field->name;
            $type = strtolower((string) preg_replace('/\(.*/', '', (string) $field->type));
            if ($name !== $key && (preg_match(self::BLOCKED_COLUMN, $name) || in_array($type, ['blob', 'tinyblob', 'mediumblob', 'longblob', 'json'], true))) {
                continue;
            }
            $fields[$name] = [
                'label' => ucwords(str_replace(['_', '-'], ' ', preg_replace('/(?<!^)[A-Z]/', ' $0', $name))),
                'type' => $type,
                'max_length' => isset($field->max_length) ? (int) $field->max_length : null,
                'nullable' => (bool) ($field->nullable ?? false),
                'default' => $field->default ?? null,
                'auto_increment' => $this->isAutoIncrement($table, $field),
            ];
        }
        return $fields;
    }

    private function resolveTable(string $expected): ?string
    {
        foreach ($this->db->listTables() as $table) {
            if (strcasecmp($table, $expected) === 0) {
                return $table;
            }
        }
        return null;
    }

    private function resolveKey(string $table): ?string
    {
        $fields = $this->db->getFieldData($table);
        $primary = array_values(array_filter($fields, static fn (object $field): bool => (bool) ($field->primary_key ?? false)));
        if (count($primary) !== 1) {
            return null;
        }
        return (string) $primary[0]->name;
    }

    private function hasColumn(string $table, string $expected): bool
    {
        foreach ($this->db->getFieldData($table) as $field) {
            if (strcasecmp((string) $field->name, $expected) === 0) {
                return true;
            }
        }
        return false;
    }

    private function isAutoIncrement(string $table, object $field): bool
    {
        if ((bool) ($field->auto_increment ?? false)) {
            return true;
        }
        if (! (bool) ($field->primary_key ?? false)) {
            return false;
        }
        $driver = strtolower((string) ($this->db->DBDriver ?? ''));
        if ($driver === 'sqlite3') {
            return strtolower((string) $field->type) === 'integer';
        }
        if ($driver === 'mysqli') {
            foreach ($this->db->query('SHOW COLUMNS FROM ' . $this->db->protectIdentifiers($table))->getResultArray() as $column) {
                if (strcasecmp((string) ($column['Field'] ?? ''), (string) $field->name) === 0) {
                    return stripos((string) ($column['Extra'] ?? ''), 'auto_increment') !== false;
                }
            }
        }
        return false;
    }
}
