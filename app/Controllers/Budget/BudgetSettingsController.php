<?php

namespace App\Controllers\Budget;

use App\Models\Budget\AccountCodeModel;
use App\Models\Budget\AipItemModel;
use App\Models\Budget\CapSettingModel;
use App\Models\Budget\FiscalYearModel;
use App\Services\Budget\AipExcelImportService;
use App\Services\Budget\BudgetAuditService;

class BudgetSettingsController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);

        $data = $this->baseViewData('Budget Settings & Registry', $fy);
        $data += [
            'aipItems'     => $fyId > 0 ? (new AipItemModel())->getForFiscalYear($fyId) : [],
            'accountCodes' => (new AccountCodeModel())->orderBy('expense_class', 'ASC')->orderBy('uacs_object_code', 'ASC')->findAll(),
            'capSettings'  => $fyId > 0 ? (new CapSettingModel())->getEffectiveForFiscalYear($fyId) : [],
            'offices'      => $this->getOffices(),
        ];

        return view('budget/settings/index', $data);
    }

    public function storeFiscalYear()
    {
        $model = new FiscalYearModel();
        $id = $model->insert([
            'fiscal_year'               => (int) $this->request->getPost('fiscal_year'),
            'municipality_name'         => (string) ($this->request->getPost('municipality_name') ?: 'Municipality of Paete'),
            'province_name'             => (string) ($this->request->getPost('province_name') ?: 'Province of Laguna'),
            'income_class'              => (string) ($this->request->getPost('income_class') ?: '4th'),
            'prior_year_regular_income' => (float) ($this->request->getPost('prior_year_regular_income') ?? 0),
            'prior_year_actual_rpt'     => (float) ($this->request->getPost('prior_year_actual_rpt') ?? 0),
            'nta_share_amount'          => (float) ($this->request->getPost('nta_share_amount') ?? 0),
            'barangay_count'            => (int) ($this->request->getPost('barangay_count') ?? 9),
            'current_stage'             => 'Preparation',
            'sp_action_status'          => 'Pending',
        ], true);
        session()->set('budget_fiscal_year_id', (int) $id);

        return redirect()->to(base_url('budget/settings'))->with('success', 'Fiscal year created.');
    }

    public function storeAip()
    {
        $fy = $this->resolveFiscalYear();
        $ps = (float) ($this->request->getPost('aip_ps_ceiling') ?? 0);
        $mooe = (float) ($this->request->getPost('aip_mooe_ceiling') ?? 0);
        $co = (float) ($this->request->getPost('aip_co_ceiling') ?? 0);
        $ccAdapt = (float) ($this->request->getPost('cc_adaptation_amount') ?? 0);
        $ccMitig = (float) ($this->request->getPost('cc_mitigation_amount') ?? 0);
        $ccCode = trim((string) ($this->request->getPost('cc_typology_code') ?? ''));
        $isCc = (! empty($this->request->getPost('is_climate_change_tagged')) || $ccAdapt > 0 || $ccMitig > 0 || $ccCode !== '') ? 1 : 0;

        (new AipItemModel())->insert([
            'fiscal_year_id'           => (int) $fy['id'],
            'department_id'            => (int) $this->request->getPost('department_id'),
            'aip_reference_code'       => (string) $this->request->getPost('aip_reference_code'),
            'sector_code'              => (string) $this->request->getPost('sector_code'),
            'ppa_description'          => (string) $this->request->getPost('ppa_description'),
            'expected_output'          => $this->request->getPost('expected_output') ?: null,
            'start_date'               => $this->request->getPost('start_date') ?: null,
            'completion_date'          => $this->request->getPost('completion_date') ?: null,
            'funding_source'           => (string) ($this->request->getPost('funding_source') ?: 'GF'),
            'ppa_type'                 => (string) ($this->request->getPost('ppa_type') ?: 'ACTIVITY'),
            'aip_ps_ceiling'           => $ps,
            'aip_mooe_ceiling'         => $mooe,
            'aip_co_ceiling'           => $co,
            'aip_total_amount'         => round($ps + $mooe + $co, 2),
            'is_gad_tagged'            => ! empty($this->request->getPost('is_gad_tagged')) ? 1 : 0,
            'gad_attributed_amount'    => (float) ($this->request->getPost('gad_attributed_amount') ?? 0),
            'is_climate_change_tagged' => $isCc,
            'cc_adaptation_amount'     => $ccAdapt,
            'cc_mitigation_amount'     => $ccMitig,
            'cc_typology_code'         => $ccCode !== '' ? $ccCode : null,
            'sb_aip_resolution_no'     => $this->request->getPost('sb_aip_resolution_no') ?: null,
        ]);

        return redirect()->to(base_url('budget/settings#aip'))->with('success', 'AIP item registered.');
    }

    public function previewAipImport()
    {
        @set_time_limit(120);
        $fy = $this->resolveFiscalYear();
        if ($fy === null) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'         => false,
                'message'    => 'No active fiscal year selected.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $file = $this->request->getFile('aip_excel');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'         => false,
                'message'    => 'Please upload a valid Excel workbook (.xlsx or .xls).',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'         => false,
                'message'    => 'Unsupported file type. Only .xlsx and .xls files are allowed.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        if ($file->getSize() > 20 * 1024 * 1024) {
            return $this->response->setStatusCode(413)->setJSON([
                'ok'         => false,
                'message'    => 'The workbook exceeds the 20 MB upload limit. Save a smaller Excel file and try again.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $fallbackDeptId = (int) ($this->request->getPost('fallback_department_id') ?? 0);
        if ($fallbackDeptId <= 0) {
            $offices = $this->getOffices();
            $fallbackDeptId = (int) ($offices[0]['id'] ?? 0);
        }

        try {
            $parsed = (new AipExcelImportService())->parseWorkbook(
                $file->getTempName(),
                (int) $fy['id'],
                $fallbackDeptId,
                $this->getOffices()
            );
        } catch (\Throwable $e) {
            log_message('error', 'AIP workbook preview failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(422)->setJSON([
                'ok'         => false,
                'message'    => 'Unable to parse the Excel workbook: ' . $e->getMessage(),
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'ok'         => true,
            'fiscalYear' => $fy['fiscal_year'],
            'summary'    => $parsed['summary'],
            'rows'       => $parsed['rows'],
            'warnings'   => $parsed['warnings'],
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function commitAipImport()
    {
        @set_time_limit(120);
        $fy = $this->resolveFiscalYear();
        if ($fy === null) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'         => false,
                'message'    => 'No active fiscal year selected.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $rawRows = $this->request->getPost('rows_json');
        $rows = is_string($rawRows) ? json_decode($rawRows, true) : null;
        if (! is_array($rows) || $rows === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'         => false,
                'message'    => 'No AIP rows provided for import.',
                'csrf_token' => csrf_hash(),
            ]);
        }
        if (count($rows) > 50) {
            return $this->response->setStatusCode(413)->setJSON([
                'ok'         => false,
                'message'    => 'AIP imports are limited to 50 rows per request. Submit the workbook in 50-row batches.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $mode = (string) ($this->request->getPost('duplicate_mode') ?: 'upsert');
        if (! in_array($mode, ['upsert', 'skip', 'insert_all'], true)) {
            $mode = 'upsert';
        }

        try {
            $result = (new AipItemModel())->upsertImportedItems((int) $fy['id'], $rows, $mode);
        } catch (\Throwable $e) {
            log_message('error', 'AIP import batch failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON([
                'ok'         => false,
                'message'    => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'The AIP batch could not be saved. Check the server logs and database schema, then retry.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        (new BudgetAuditService())->log(
            (int) $fy['id'],
            'aip_bulk_import',
            'budget_aip_items',
            null,
            null,
            [
                'mode'     => $mode,
                'inserted' => $result['inserted'],
                'updated'  => $result['updated'],
                'skipped'  => $result['skipped'],
                'total'    => count($rows),
            ]
        );

        return $this->response->setJSON([
            'ok'         => true,
            'result'     => $result,
            'processed'  => count($rows),
            'message'    => sprintf(
                'AIP import complete: %d inserted, %d updated, %d skipped.',
                $result['inserted'],
                $result['updated'],
                $result['skipped']
            ),
            'redirect'   => base_url('budget/settings#aip'),
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function createAipImplementingOffice()
    {
        $officeName = trim((string) $this->request->getPost('office_name'));
        $abbreviation = strtoupper(trim((string) $this->request->getPost('department_abbreviation')));
        $departmentCode = strtoupper(trim((string) $this->request->getPost('department_code')));
        $classification = trim((string) $this->request->getPost('office_classification'));
        $contactNumber = trim((string) $this->request->getPost('contact_number'));
        $emailAddress = trim((string) $this->request->getPost('email_address'));
        $physicalLocation = trim((string) $this->request->getPost('physical_location'));
        $allowedClassifications = ['Executive', 'Legislative', 'Administrative', 'Finance', 'Technical', 'Regulatory', 'Social Services', 'Economic', 'Operations', 'External', 'National Attached Agencies', 'Others'];

        if ($officeName === '' || mb_strlen($officeName) > 150) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Enter an office name (up to 150 characters).', 'csrf_token' => csrf_hash()]);
        }
        if ($abbreviation !== '' && preg_match('/\\A[A-Z0-9-]{1,20}\\z/', $abbreviation) !== 1) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Abbreviation may contain up to 20 letters, numbers, or hyphens.', 'csrf_token' => csrf_hash()]);
        }
        if ($departmentCode !== '' && preg_match('/\\A[A-Z0-9._-]{1,30}\\z/', $departmentCode) !== 1) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Department code may contain up to 30 letters, numbers, periods, underscores, or hyphens.', 'csrf_token' => csrf_hash()]);
        }
        if (! in_array($classification, $allowedClassifications, true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Select a valid office classification.', 'csrf_token' => csrf_hash()]);
        }
        if (mb_strlen($contactNumber) > 50 || mb_strlen($emailAddress) > 150 || mb_strlen($physicalLocation) > 180 || ($emailAddress !== '' && filter_var($emailAddress, FILTER_VALIDATE_EMAIL) === false)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Check the contact number, email address, and location lengths and formats.', 'csrf_token' => csrf_hash()]);
        }

        $db = db_connect();
        $fieldNames = array_map('strtolower', $db->getFieldNames('offices'));
        $hasAbbreviation = in_array('department_abbreviation', $fieldNames, true);
        if (! in_array('office_name', $fieldNames, true) || ! in_array('status', $fieldNames, true)) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'The offices table is missing required fields.', 'csrf_token' => csrf_hash()]);
        }

        $builder = $db->table('offices')->where('office_name', $officeName);
        $existing = $builder->get()->getRowArray();
        if ($existing === null && $abbreviation !== '' && $hasAbbreviation) {
            $existing = $db->table('offices')->where('department_abbreviation', $abbreviation)->where('status', 'active')->get()->getRowArray();
        }

        $now = date('Y-m-d H:i:s');
        $officeData = [
            'office_name'              => $officeName,
            'department_abbreviation'  => $abbreviation,
            'department_code'          => $departmentCode,
            'office_classification'    => $classification,
            'contact_number'           => $contactNumber,
            'email_address'            => $emailAddress,
            'physical_location'        => $physicalLocation,
            'status'                   => 'active',
            'updated_at'               => $now,
        ];
        $officeData = array_intersect_key($officeData, array_flip($fieldNames));

        if ($existing !== null) {
            $updates = [];
            foreach ($officeData as $field => $value) {
                if ($field === 'updated_at' || ($field !== 'office_name' && trim((string) ($existing[$field] ?? '')) === '' && $value !== '')) {
                    $updates[$field] = $value;
                }
            }
            if ($updates !== []) {
                $db->table('offices')->where('id', (int) $existing['id'])->update($updates);
            }
            $officeId = (int) $existing['id'];
            $officeName = (string) $existing['office_name'];
            $abbreviation = (string) ($existing['department_abbreviation'] ?? $abbreviation);
            $wasExisting = true;
        } else {
            $officeData['created_at'] = $now;
            $db->table('offices')->insert($officeData);
            if (! $db->affectedRows()) {
                return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'The office could not be saved. Check the server logs and office schema.', 'csrf_token' => csrf_hash()]);
            }
            $officeId = (int) $db->insertID();
            $wasExisting = false;
        }

        return $this->response->setJSON([
            'ok'         => true,
            'office'     => ['id' => $officeId, 'name' => $officeName, 'department_abbreviation' => $abbreviation],
            'existing'   => $wasExisting,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function aipImportCsrfToken()
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setJSON(['csrf_token' => csrf_hash()]);
    }

    public function storeUacs()
    {
        $uacsCode = str_replace('-', '', trim((string) $this->request->getPost('uacs_object_code')));

        (new AccountCodeModel())->insert([
            'uacs_object_code'    => $uacsCode,
            'account_title'       => (string) $this->request->getPost('account_title'),
            'expense_class'       => (string) $this->request->getPost('expense_class'),
            'major_account_group' => (string) $this->request->getPost('major_account_group'),
            'is_spa_eligible'     => ! empty($this->request->getPost('is_spa_eligible')) ? 1 : 0,
            'is_waived_ps'        => ! empty($this->request->getPost('is_waived_ps')) ? 1 : 0,
            'is_20df_prohibited'  => ! empty($this->request->getPost('is_20df_prohibited')) ? 1 : 0,
            'is_active'           => 1,
        ]);

        return redirect()->to(base_url('budget/settings#uacs'))->with('success', 'UACS account code saved.');
    }
}
