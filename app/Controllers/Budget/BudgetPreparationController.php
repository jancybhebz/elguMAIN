<?php

namespace App\Controllers\Budget;

use App\Models\Budget\AccountCodeModel;
use App\Models\Budget\AipItemModel;
use App\Models\Budget\IndebtednessModel;
use App\Models\Budget\LineItemModel;
use App\Models\Budget\MfoTargetModel;
use App\Models\Budget\PlantillaModel;
use App\Models\Budget\ProposalModel;
use App\Services\Budget\AipUacsValidationService;
use App\Services\Budget\BudgetAuditService;

class BudgetPreparationController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $roles = $this->policy->resolveCurrentUserRoles();
        $primaryRole = $this->policy->getPrimaryRoleSlug($roles);
        $scopedDeptId = ($primaryRole === 'dept_head') ? $this->getCurrentUserOfficeId() : null;

        $proposals = $fyId > 0 ? (new ProposalModel())->getWithDepartment($fyId, $scopedDeptId) : [];
        $selectedPropId = (int) ($this->request->getGet('proposal_id') ?? ($proposals[0]['id'] ?? 0));
        $selectedProposal = $selectedPropId > 0 ? (new ProposalModel())->find($selectedPropId) : null;

        $mfos = $selectedPropId > 0 ? (new MfoTargetModel())->where('proposal_id', $selectedPropId)->findAll() : [];
        $lineItems = $selectedPropId > 0 ? (new LineItemModel())->getDetailedByProposal($selectedPropId) : [];
        $aipItems = $fyId > 0 ? (new AipItemModel())->getForFiscalYear($fyId, $selectedProposal['department_id'] ?? $scopedDeptId) : [];
        $plantilla = $fyId > 0 ? (new PlantillaModel())->where('fiscal_year_id', $fyId)->findAll() : [];
        $debts = $fyId > 0 ? (new IndebtednessModel())->where('fiscal_year_id', $fyId)->findAll() : [];

        $data = $this->baseViewData('Budget Preparation (LBP Forms 2-5)', $fy);
        $data += [
            'proposals'        => $proposals,
            'selectedProposal' => $selectedProposal,
            'mfos'             => $mfos,
            'lineItems'        => $lineItems,
            'aipItems'         => $aipItems,
            'accountCodes'     => (new AccountCodeModel())->getActiveOrdered(),
            'offices'          => $this->getOffices(),
            'plantilla'        => $plantilla,
            'debts'            => $debts,
        ];

        return view('budget/preparation/index', $data);
    }

    public function storeProposal()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $deptId = (int) $this->request->getPost('department_id');
        if ($this->policy->getPrimaryRoleSlug() === 'dept_head' && $this->getCurrentUserOfficeId() !== null) {
            $deptId = $this->getCurrentUserOfficeId();
        }

        $model = new ProposalModel();
        $id = $model->insert([
            'fiscal_year_id'         => $fyId,
            'department_id'          => $deptId,
            'proposal_type'          => (string) ($this->request->getPost('proposal_type') ?: 'ANNUAL'),
            'supplemental_no'        => $this->request->getPost('supplemental_no') ?: null,
            'status'                 => 'Draft',
            'mandate'                => (string) $this->request->getPost('mandate'),
            'vision'                 => (string) $this->request->getPost('vision'),
            'mission'                => (string) $this->request->getPost('mission'),
            'organizational_outcome' => (string) $this->request->getPost('organizational_outcome'),
        ], true);

        (new BudgetAuditService())->log($fyId, 'CREATE_PROPOSAL', 'budget_proposals', (int) $id, null, ['department_id' => $deptId]);

        return redirect()->to(base_url("budget/preparation?proposal_id={$id}"))->with('success', 'Budget proposal created.');
    }

    public function storeMfo()
    {
        $proposalId = (int) $this->request->getPost('proposal_id');
        $mfoModel = new MfoTargetModel();
        $id = $mfoModel->insert([
            'proposal_id'           => $proposalId,
            'aip_item_id'           => (int) $this->request->getPost('aip_item_id'),
            'mfo_code'              => (string) $this->request->getPost('mfo_code'),
            'mfo_description'       => (string) $this->request->getPost('mfo_description'),
            'performance_indicator' => (string) $this->request->getPost('performance_indicator'),
            'past_year_target'      => (string) $this->request->getPost('past_year_target'),
            'past_year_actual'      => (string) $this->request->getPost('past_year_actual'),
            'current_year_target'   => (string) $this->request->getPost('current_year_target'),
            'budget_year_target'    => (string) $this->request->getPost('budget_year_target'),
            'status'                => 'Draft',
        ], true);

        return redirect()->to(base_url("budget/preparation?proposal_id={$proposalId}"))->with('success', "MFO Target #{$id} added.");
    }

    public function verifyMfo(int $mfoId)
    {
        $mfoModel = new MfoTargetModel();
        $mfo = $mfoModel->find($mfoId);
        if ($mfo !== null) {
            $mfoModel->update($mfoId, ['status' => 'MPDC_Verified']);
            return redirect()->to(base_url("budget/preparation?proposal_id={$mfo['proposal_id']}"))->with('success', 'MFO verified by MPDC.');
        }

        return redirect()->back()->with('error', 'MFO not found.');
    }

    public function storeLineItem()
    {
        $proposalId = (int) $this->request->getPost('proposal_id');
        $payload = [
            'proposal_id'                => $proposalId,
            'aip_item_id'                => $this->request->getPost('aip_item_id') ?: null,
            'mfo_target_id'              => $this->request->getPost('mfo_target_id') ?: null,
            'account_code_id'            => (int) $this->request->getPost('account_code_id'),
            'is_spa_item'                => (int) ($this->request->getPost('is_spa_item') ?? 0),
            'spa_category'               => $this->request->getPost('spa_category') ?: null,
            'past_year_actual'           => (float) ($this->request->getPost('past_year_actual') ?? 0),
            'current_year_sem1_actual'   => (float) ($this->request->getPost('current_year_sem1_actual') ?? 0),
            'current_year_sem2_estimate' => (float) ($this->request->getPost('current_year_sem2_estimate') ?? 0),
            'budget_year_proposed'       => (float) ($this->request->getPost('budget_year_proposed') ?? 0),
            'lfc_recommended'            => (float) ($this->request->getPost('budget_year_proposed') ?? 0),
            'sb_approved'                => (float) ($this->request->getPost('budget_year_proposed') ?? 0),
            'is_discretionary'           => (int) ($this->request->getPost('is_discretionary') ?? 0),
            'justification_notes'        => (string) $this->request->getPost('justification_notes'),
        ];

        $check = (new AipUacsValidationService())->validateLineItem($payload);
        if (! $check['valid']) {
            return redirect()->to(base_url("budget/preparation?proposal_id={$proposalId}"))
                ->with('error', implode(' | ', $check['errors']));
        }

        $payload['is_spa_item'] = $check['auto_is_spa'];
        (new LineItemModel())->insert($payload);

        return redirect()->to(base_url("budget/preparation?proposal_id={$proposalId}"))->with('success', 'Budget line item saved.');
    }

    public function submitToLfc(int $proposalId)
    {
        $readiness = (new AipUacsValidationService())->validateProposalReadiness($proposalId);
        if (! $readiness['passed']) {
            return redirect()->to(base_url("budget/preparation?proposal_id={$proposalId}"))
                ->with('error', 'Cannot submit to LFC: ' . implode(' | ', $readiness['errors']));
        }

        (new ProposalModel())->update($proposalId, [
            'status'       => 'Submitted_To_LFC',
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url("budget/preparation?proposal_id={$proposalId}"))->with('success', 'Proposal submitted to LFC.');
    }

    public function lfcEvaluate(int $proposalId)
    {
        $recValues = $this->request->getPost('lfc_recommended');
        $lineModel = new LineItemModel();
        if (is_array($recValues)) {
            foreach ($recValues as $lineId => $val) {
                $lineModel->update((int) $lineId, ['lfc_recommended' => round((float) $val, 2)]);
            }
        }
        (new ProposalModel())->update($proposalId, [
            'status'           => 'LFC_Evaluated',
            'lfc_evaluated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url("budget/preparation?proposal_id={$proposalId}"))->with('success', 'LFC recommended figures saved.');
    }

    public function storePlantilla()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $model = new PlantillaModel();
        $row = [
            'fiscal_year_id'         => $fyId,
            'department_id'          => (int) $this->request->getPost('department_id'),
            'item_no_old'            => (string) $this->request->getPost('item_no_old'),
            'item_no_new'            => (string) $this->request->getPost('item_no_new'),
            'position_title'         => (string) $this->request->getPost('position_title'),
            'incumbent_name'         => $this->request->getPost('incumbent_name') ?: null,
            'current_sg'             => (int) ($this->request->getPost('current_sg') ?? 1),
            'current_step'           => (int) ($this->request->getPost('current_step') ?? 1),
            'current_annual_salary'  => (float) ($this->request->getPost('current_annual_salary') ?? 0),
            'proposed_sg'            => (int) ($this->request->getPost('proposed_sg') ?? 1),
            'proposed_step'          => (int) ($this->request->getPost('proposed_step') ?? 1),
            'proposed_annual_salary' => (float) ($this->request->getPost('proposed_annual_salary') ?? 0),
            'pera'                   => (float) ($this->request->getPost('pera') ?? 24000),
            'ra'                     => (float) ($this->request->getPost('ra') ?? 0),
            'ta'                     => (float) ($this->request->getPost('ta') ?? 0),
            'clothing_allowance'     => (float) ($this->request->getPost('clothing_allowance') ?? 7000),
            'mid_year_bonus'         => (float) ($this->request->getPost('mid_year_bonus') ?? 0),
            'year_end_bonus'         => (float) ($this->request->getPost('year_end_bonus') ?? 0),
            'cash_gift'              => (float) ($this->request->getPost('cash_gift') ?? 5000),
            'pei'                    => (float) ($this->request->getPost('pei') ?? 5000),
            'gsis_share'             => (float) ($this->request->getPost('gsis_share') ?? 0),
            'pagibig_share'          => (float) ($this->request->getPost('pagibig_share') ?? 2400),
            'philhealth_share'       => (float) ($this->request->getPost('philhealth_share') ?? 0),
            'ecc_share'              => (float) ($this->request->getPost('ecc_share') ?? 1200),
            'is_waived_ps'           => (int) ($this->request->getPost('is_waived_ps') ?? 0),
        ];
        $row['total_ps_cost'] = $model->computeTotalPsCost($row);
        $model->insert($row);

        return redirect()->to(base_url('budget/preparation#plantilla'))->with('success', 'Plantilla position saved.');
    }

    public function storeIndebtedness()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        (new IndebtednessModel())->insert([
            'fiscal_year_id'              => $fyId,
            'creditor'                    => (string) $this->request->getPost('creditor'),
            'date_contracted'             => (string) $this->request->getPost('date_contracted'),
            'term_years'                  => (int) $this->request->getPost('term_years'),
            'principal_amount'            => (float) $this->request->getPost('principal_amount'),
            'purpose'                     => (string) $this->request->getPost('purpose'),
            'prev_paid_principal'         => (float) ($this->request->getPost('prev_paid_principal') ?? 0),
            'prev_paid_interest'          => (float) ($this->request->getPost('prev_paid_interest') ?? 0),
            'due_principal'               => (float) ($this->request->getPost('due_principal') ?? 0),
            'due_interest'                => (float) ($this->request->getPost('due_interest') ?? 0),
            'remaining_principal_balance' => (float) ($this->request->getPost('remaining_principal_balance') ?? 0),
        ]);

        return redirect()->to(base_url('budget/preparation#indebtedness'))->with('success', 'Loan / indebtedness record saved.');
    }
}
