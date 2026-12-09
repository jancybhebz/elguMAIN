<?php

namespace App\Controllers\Legislative;

use App\Exceptions\Legislative\LegislativeException;
use App\Libraries\Legislative\DocketGenerator;
use App\Models\Legislative\CommitteeActionModel;
use App\Models\Legislative\CommitteeModel;
use App\Models\Legislative\MeasureModel;
use App\Services\Legislative\WorkflowEngineService;
use App\Validation\LegislativeRules;
use CodeIgniter\HTTP\RedirectResponse;

class CommitteeController extends BaseLegisController
{
    public function index(): string
    {
        $committeeModel = new CommitteeModel();
        $actionModel    = new CommitteeActionModel();
        $measureModel   = new MeasureModel();

        $actions = $actionModel
            ->select('leg_committee_actions.*, m.docket_no, m.title AS measure_title, m.status AS measure_status, c.code AS committee_code, c.name AS committee_name')
            ->join('leg_measures m', 'm.id = leg_committee_actions.measure_id', 'inner')
            ->join('leg_committees c', 'c.id = leg_committee_actions.committee_id', 'inner')
            ->where('m.deleted_at IS NULL', null, false)
            ->orderBy('leg_committee_actions.id', 'DESC')
            ->findAll();

        return $this->renderLegis('legislative/committees/index', [
            'title'            => 'SB Committees & Referrals',
            'committees'       => $committeeModel->getActiveWithChairs(),
            'committeeActions' => $actions,
            'referrable'       => $measureModel->whereIn('status', ['DOCKETED', 'FIRST_READING', 'IN_COMMITTEE'])->findAll(),
            'users'            => $this->getActiveUsers(),
        ]);
    }

    public function store(): RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY')) {
            return redirect()->back()->with('error', '[LEG_AUTH_002] Only the SB Secretary may create committees.');
        }

        if (! $this->validate(LegislativeRules::committeeRules())) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        (new CommitteeModel())->insert([
            'code'               => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'               => trim((string) $this->request->getPost('name')),
            'chair_user_id'      => $this->request->getPost('chair_user_id') ?: null,
            'vice_chair_user_id' => $this->request->getPost('vice_chair_user_id') ?: null,
            'is_mandatory'       => (int) ($this->request->getPost('is_mandatory') ?? 0),
            'is_active'          => 1,
        ]);

        return redirect()->to(site_url('sb-legislative/committees'))
            ->with('success', 'Committee saved.');
    }

    public function update(int $id): RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY')) {
            return redirect()->back()->with('error', '[LEG_AUTH_002] Only the SB Secretary may update committees.');
        }

        if (! $this->validate(LegislativeRules::committeeRules())) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        (new CommitteeModel())->update($id, [
            'code'               => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'               => trim((string) $this->request->getPost('name')),
            'chair_user_id'      => $this->request->getPost('chair_user_id') ?: null,
            'vice_chair_user_id' => $this->request->getPost('vice_chair_user_id') ?: null,
            'is_mandatory'       => (int) ($this->request->getPost('is_mandatory') ?? 0),
            'is_active'          => (int) ($this->request->getPost('is_active') ?? 1),
        ]);

        return redirect()->to(site_url('sb-legislative/committees'))
            ->with('success', 'Committee updated.');
    }

    public function refer(): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::referMeasureRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            (new WorkflowEngineService())->referToCommittee(
                (int) $this->request->getPost('measure_id'),
                (int) $this->request->getPost('committee_id'),
                (string) $this->request->getPost('referral_date'),
                $this->request->getPost('remarks') ? trim((string) $this->request->getPost('remarks')) : null,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', 'Measure referred to committee.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function scheduleHearing(int $actionId): RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY') && ! $this->hasLegislativeRole('COMMITTEE_STAFF') && ! $this->hasLegislativeRole('COUNCILOR')) {
            return redirect()->back()->with('error', '[LEG_AUTH_003] Unauthorized to schedule public hearing.');
        }

        if (! $this->validate(LegislativeRules::hearingRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        (new CommitteeActionModel())->update($actionId, [
            'hearing_date'  => $this->request->getPost('hearing_date'),
            'hearing_venue' => trim((string) $this->request->getPost('hearing_venue')),
            'remarks'       => $this->request->getPost('remarks') ? trim((string) $this->request->getPost('remarks')) : null,
        ]);

        return redirect()->back()->with('success', 'Public hearing scheduled.');
    }

    public function submitReport(int $actionId): RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY') && ! $this->hasLegislativeRole('COMMITTEE_STAFF') && ! $this->hasLegislativeRole('COUNCILOR')) {
            return redirect()->back()->with('error', '[LEG_AUTH_003] Unauthorized to upload committee report.');
        }

        $actionModel = new CommitteeActionModel();
        $action      = $actionModel->find($actionId);
        if ($action === null) {
            return redirect()->back()->with('error', 'Committee referral not found.');
        }

        if (! $this->validate(LegislativeRules::committeeReportRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $file = $this->request->getFile('report_file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Invalid Committee Report PDF upload.');
        }

        $targetDir = WRITEPATH . 'uploads/legislative/reports';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }
        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        $committee = (new CommitteeModel())->find((int) $action['committee_id']);
        $db        = db_connect();
        $db->transException(true)->transStart();

        $reportNo = $action['report_no'] ?: (new DocketGenerator($db))->nextCommitteeReportNo((string) ($committee['code'] ?? 'COM'));

        $actionModel->update($actionId, [
            'report_no'      => $reportNo,
            'recommendation' => $this->request->getPost('recommendation'),
            'report_file'    => 'uploads/legislative/reports/' . $newName,
            'remarks'        => $this->request->getPost('remarks') ? trim((string) $this->request->getPost('remarks')) : $action['remarks'],
            'submitted_by'   => $this->currentUserId(),
        ]);

        $db->transComplete();

        return redirect()->back()->with('success', "Committee Report {$reportNo} uploaded.");
    }

    public function calendarSecondReading(int $actionId): RedirectResponse
    {
        try {
            $measure = (new WorkflowEngineService())->calendarSecondReading(
                $actionId,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->to(site_url('sb-legislative/measures/' . $measure['id']))
                ->with('success', 'Measure endorsed and calendared for 2nd Reading (CALENDARED_2ND).');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }
}
