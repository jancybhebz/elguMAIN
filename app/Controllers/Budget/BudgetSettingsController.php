<?php

namespace App\Controllers\Budget;

use App\Models\Budget\AccountCodeModel;
use App\Models\Budget\AipItemModel;
use App\Models\Budget\CapSettingModel;
use App\Models\Budget\FiscalYearModel;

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

        (new AipItemModel())->insert([
            'fiscal_year_id'           => (int) $fy['id'],
            'department_id'            => (int) $this->request->getPost('department_id'),
            'aip_reference_code'       => (string) $this->request->getPost('aip_reference_code'),
            'sector_code'              => (string) $this->request->getPost('sector_code'),
            'ppa_description'          => (string) $this->request->getPost('ppa_description'),
            'funding_source'           => (string) ($this->request->getPost('funding_source') ?: 'GF'),
            'ppa_type'                 => (string) ($this->request->getPost('ppa_type') ?: 'ACTIVITY'),
            'aip_ps_ceiling'           => $ps,
            'aip_mooe_ceiling'         => $mooe,
            'aip_co_ceiling'           => $co,
            'aip_total_amount'         => round($ps + $mooe + $co, 2),
            'is_gad_tagged'            => ! empty($this->request->getPost('is_gad_tagged')) ? 1 : 0,
            'gad_attributed_amount'    => (float) ($this->request->getPost('gad_attributed_amount') ?? 0),
            'is_climate_change_tagged' => ! empty($this->request->getPost('is_climate_change_tagged')) ? 1 : 0,
            'cc_typology_code'         => $this->request->getPost('cc_typology_code') ?: null,
            'sb_aip_resolution_no'     => $this->request->getPost('sb_aip_resolution_no') ?: null,
        ]);

        return redirect()->to(base_url('budget/settings#aip'))->with('success', 'AIP item registered.');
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
