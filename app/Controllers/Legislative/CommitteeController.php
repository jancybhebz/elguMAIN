<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\CommitteeModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\ReferralModel;
use App\Services\Legislative\LegislativeWorkflow;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class CommitteeController extends BaseLegisController
{
    public function index(): string
    {
        return $this->legisView('committees/index', [
            'title'      => 'SB Standing & Special Committees',
            'committees' => (new CommitteeModel())->getAllWithChairs(),
            'users'      => $this->getActiveUsers(),
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'name'           => 'required|min_length[3]|max_length[150]',
            'chairperson_id' => 'required|integer',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $members = $this->request->getPost('members');
        (new CommitteeModel())->insert([
            'name'           => trim((string) $this->request->getPost('name')),
            'chairperson_id' => (int) $this->request->getPost('chairperson_id'),
            'vice_chair_id'  => $this->request->getPost('vice_chair_id') ? (int) $this->request->getPost('vice_chair_id') : null,
            'members'        => is_array($members) ? json_encode(array_values(array_map('intval', $members))) : json_encode([]),
            'is_active'      => 1,
        ]);

        return redirect()->to(base_url('legislative/committees'))->with('success', 'Committee saved.');
    }

    public function referrals(): string
    {
        $mineOnly = $this->request->getGet('mine') === '1';
        $referrals = (new ReferralModel())->getPendingForDashboard($mineOnly ? $this->currentUserId() : null);

        return $this->legisView('committees/referrals', [
            'title'     => 'Committee Referrals & Reports',
            'referrals' => $referrals,
            'mineOnly'  => $mineOnly,
        ]);
    }

    public function referMeasure()
    {
        $measureId = (int) $this->request->getPost('measure_id');
        $committeeId = (int) $this->request->getPost('committee_id');
        $isLead = $this->request->getPost('is_lead') ? 1 : 0;

        if ($measureId <= 0 || $committeeId <= 0) {
            return redirect()->back()->with('error', 'Select both a measure and a committee.');
        }

        $referralModel = new ReferralModel();
        $referralModel->insert([
            'measure_id'    => $measureId,
            'committee_id'  => $committeeId,
            'is_lead'       => $isLead,
            'referred_date' => gmdate('Y-m-d'),
            'report_status' => 'PENDING',
        ]);

        $measure = (new MeasureModel())->find($measureId);
        if ($measure !== null && $measure['status'] === 'CALENDARED_1ST') {
            try {
                (new LegislativeWorkflow())->transition(
                    $measureId,
                    'IN_COMMITTEE',
                    $this->currentUserId(),
                    'Referred to Committee',
                    'Referred after 1st Reading'
                );
            } catch (Throwable) {
                // Keep referral even if status is already IN_COMMITTEE
            }
        }

        return redirect()->to(base_url('legislative/measures/' . $measureId))->with('success', 'Measure referred to committee.');
    }

    public function submitReport(int $referralId)
    {
        $referralModel = new ReferralModel();
        $referral = $referralModel->find($referralId);
        if ($referral === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $status = (string) $this->request->getPost('report_status');
        if (! in_array($status, ['PENDING', 'HEARING_SCHEDULED', 'REPORTED_OUT'], true)) {
            return redirect()->back()->with('error', 'Invalid committee report status.');
        }

        $update = [
            'report_no'       => trim((string) $this->request->getPost('report_no')) ?: null,
            'report_status'   => $status,
            'recommendations' => trim((string) $this->request->getPost('recommendations')) ?: null,
        ];

        $reportFile = $this->movePdf('report_file', 'reports');
        if ($reportFile !== null) {
            $update['report_file_path'] = $reportFile;
        }
        $minutesFile = $this->movePdf('minutes_file', 'hearing_minutes');
        if ($minutesFile !== null) {
            $update['minutes_file_path'] = $minutesFile;
        }

        $referralModel->update($referralId, $update);

        if ($status === 'REPORTED_OUT') {
            $measure = (new MeasureModel())->find((int) $referral['measure_id']);
            if ($measure !== null && $measure['status'] === 'IN_COMMITTEE') {
                try {
                    (new LegislativeWorkflow())->transition(
                        (int) $referral['measure_id'],
                        'COMMITTEE_REPORTED',
                        $this->currentUserId(),
                        'Committee Report Submitted',
                        'Report No: ' . ($update['report_no'] ?? 'N/A')
                    );
                } catch (Throwable) {
                }
            }
        }

        return redirect()->back()->with('success', 'Committee referral updated.');
    }

    public function downloadFile(int $referralId, string $kind)
    {
        $referral = (new ReferralModel())->find($referralId);
        if ($referral === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $relPath = $kind === 'minutes' ? ($referral['minutes_file_path'] ?? '') : ($referral['report_file_path'] ?? '');
        if ($relPath === '' || ! is_file(WRITEPATH . $relPath)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download(WRITEPATH . $relPath, null);
    }

    private function movePdf(string $field, string $subdir): ?string
    {
        $file = $this->request->getFile($field);
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        if ($file->getMimeType() !== 'application/pdf') {
            return null;
        }

        $dir = WRITEPATH . 'uploads/legislative/' . $subdir . '/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = $file->getRandomName();
        $file->move($dir, $name);

        return 'uploads/legislative/' . $subdir . '/' . $name;
    }
}
