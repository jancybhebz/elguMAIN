<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\AuditLogModel;
use App\Models\Legislative\CommitteeModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\ReferralModel;
use App\Models\Legislative\SettingsModel;
use App\Services\Legislative\LegislativeWorkflow;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class MeasureController extends BaseLegisController
{
    public function index(): string
    {
        $type = $this->request->getGet('type');
        $status = $this->request->getGet('status');
        $rawSearch = $this->request->getGet('q');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $type = is_string($type) && in_array($type, ['ORDINANCE', 'RESOLUTION'], true) ? $type : null;
        $status = is_string($status) && array_key_exists($status, LegislativeWorkflow::STATUS_LABELS) ? $status : null;
        $search = mb_substr($search, 0, 100);
        $pageSize = 20;
        $model = new MeasureModel();
        $total = $model->countListWithAuthor($type, $status, $search);
        $totalPages = max(1, (int) ceil($total / $pageSize));
        $rawPage = $this->request->getGet('page');
        $requestedPage = is_scalar($rawPage) ? (int) $rawPage : 1;
        $page = min($totalPages, max(1, $requestedPage));

        $measures = $model->getListWithAuthor(
            is_string($type) ? $type : null,
            is_string($status) ? $status : null,
            $search,
            $pageSize,
            ($page - 1) * $pageSize
        );

        return $this->legisView('measures/index', [
            'title'        => 'Ordinances & Resolutions',
            'measures'     => $measures,
            'filterType'   => $type,
            'filterStatus' => $status,
            'search'       => $search,
            'page'         => $page,
            'pageSize'     => $pageSize,
            'total'        => $total,
            'totalPages'   => $totalPages,
            'firstResult'  => $total === 0 ? 0 : (($page - 1) * $pageSize) + 1,
            'lastResult'   => min($page * $pageSize, $total),
            'statusLabels' => LegislativeWorkflow::STATUS_LABELS,
        ]);
    }

    public function create(): string
    {
        return $this->legisView('measures/form', [
            'title'   => 'Draft New Legislative Measure',
            'measure' => null,
            'users'   => $this->getActiveUsers(),
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'type'         => 'required|in_list[ORDINANCE,RESOLUTION]',
            'title'        => 'required|min_length[5]',
            'content_body' => 'required|min_length[10]',
            'author_id'    => 'required|integer',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $workflow = new LegislativeWorkflow();
        $model = new MeasureModel();
        $auditModel = new AuditLogModel();

        $attachmentPath = $this->handlePdfUpload('attachment');
        $coAuthors = $this->request->getPost('co_authors');
        $coAuthorsJson = is_array($coAuthors)
            ? json_encode(array_values(array_map('intval', $coAuthors)))
            : json_encode([]);

        $trackingNo = $workflow->generateTrackingNo();
        $id = $model->insert([
            'tracking_no'      => $trackingNo,
            'type'             => $this->request->getPost('type'),
            'is_appropriation' => $this->request->getPost('is_appropriation') ? 1 : 0,
            'is_urgent'        => $this->request->getPost('is_urgent') ? 1 : 0,
            'title'            => trim((string) $this->request->getPost('title')),
            'content_body'     => (string) $this->request->getPost('content_body'),
            'attachment_path'  => $attachmentPath,
            'author_id'        => (int) $this->request->getPost('author_id'),
            'co_authors'       => $coAuthorsJson,
            'status'           => 'DRAFT',
        ], true);

        $auditModel->insert([
            'measure_id' => $id,
            'user_id'    => $this->currentUserId(),
            'action'     => 'Draft Created',
            'old_status' => null,
            'new_status' => 'DRAFT',
            'remarks'    => 'Tracking No: ' . $trackingNo,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('legislative/measures/' . $id))->with('success', 'Legislative measure drafted (' . $trackingNo . ').');
    }

    public function show(int $id): string
    {
        $measure = (new MeasureModel())->getDetail($id);
        if ($measure === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $settings = (new SettingsModel())->getAllMap();
        $referrals = (new ReferralModel())->getByMeasure($id);
        $hasReportedOut = false;
        foreach ($referrals as $r) {
            if (($r['report_status'] ?? '') === 'REPORTED_OUT') {
                $hasReportedOut = true;
                break;
            }
        }

        $nextStatuses = [];
        foreach (LegislativeWorkflow::TRANSITIONS[$measure['status']] ?? [] as $target) {
            [$ok] = LegislativeWorkflow::canTransition($measure, $target, $hasReportedOut);
            if ($ok) {
                $nextStatuses[] = $target;
            }
        }

        return $this->legisView('measures/show', [
            'title'         => $measure['tracking_no'] . ' — Measure Detail',
            'measure'       => $measure,
            'referrals'     => $referrals,
            'committees'    => (new CommitteeModel())->where('is_active', 1)->findAll(),
            'auditLogs'     => (new AuditLogModel())->getByMeasure($id),
            'nextStatuses'  => $nextStatuses,
            'statusLabels'  => LegislativeWorkflow::STATUS_LABELS,
            'mayorTracker'  => LegislativeWorkflow::getMayorActionStatus($measure, (int) ($settings['mayor_action_days'] ?? 10)),
            'spTracker'     => LegislativeWorkflow::getSpTransmittalStatus($measure, (int) ($settings['sp_transmittal_days'] ?? 3)),
        ]);
    }

    public function edit(int $id): string
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->legisView('measures/form', [
            'title'   => 'Edit ' . $measure['tracking_no'],
            'measure' => $measure,
            'users'   => $this->getActiveUsers(),
        ]);
    }

    public function update(int $id)
    {
        $model = new MeasureModel();
        $measure = $model->find($id);
        if ($measure === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate([
            'type'         => 'required|in_list[ORDINANCE,RESOLUTION]',
            'title'        => 'required|min_length[5]',
            'content_body' => 'required|min_length[10]',
            'author_id'    => 'required|integer',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $coAuthors = $this->request->getPost('co_authors');
        $update = [
            'type'             => $this->request->getPost('type'),
            'is_appropriation' => $this->request->getPost('is_appropriation') ? 1 : 0,
            'is_urgent'        => $this->request->getPost('is_urgent') ? 1 : 0,
            'title'            => trim((string) $this->request->getPost('title')),
            'content_body'     => (string) $this->request->getPost('content_body'),
            'author_id'        => (int) $this->request->getPost('author_id'),
            'co_authors'       => is_array($coAuthors) ? json_encode(array_values(array_map('intval', $coAuthors))) : json_encode([]),
        ];

        $newAttachment = $this->handlePdfUpload('attachment');
        if ($newAttachment !== null) {
            $update['attachment_path'] = $newAttachment;
        }

        $model->update($id, $update);
        (new AuditLogModel())->insert([
            'measure_id' => $id,
            'user_id'    => $this->currentUserId(),
            'action'     => 'Measure Updated',
            'old_status' => $measure['status'],
            'new_status' => $measure['status'],
            'remarks'    => 'Content/metadata edited',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('legislative/measures/' . $id))->with('success', 'Measure updated.');
    }

    public function transition(int $id)
    {
        $target = (string) $this->request->getPost('target_status');
        $remarks = trim((string) $this->request->getPost('remarks'));

        try {
            (new LegislativeWorkflow())->transition(
                $id,
                $target,
                $this->currentUserId(),
                'Stage Transition: ' . (LegislativeWorkflow::STATUS_LABELS[$target] ?? $target),
                $remarks !== '' ? $remarks : null
            );

            return redirect()->to(base_url('legislative/measures/' . $id))->with('success', 'Measure transitioned to ' . ($target) . '.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function executiveAction(int $id)
    {
        $decision = (string) $this->request->getPost('decision');
        $remarks = trim((string) $this->request->getPost('remarks'));

        if (! in_array($decision, ['APPROVE', 'VETO'], true)) {
            return redirect()->back()->with('error', 'Invalid executive decision.');
        }

        try {
            $target = $decision === 'APPROVE' ? 'ENACTED' : 'VETOED';
            $extra = $decision === 'VETO' ? ['veto_reason' => $remarks] : [];
            (new LegislativeWorkflow())->transition(
                $id,
                $target,
                $this->currentUserId(),
                $decision === 'APPROVE' ? 'Municipal Mayor Approved' : 'Municipal Mayor Vetoed',
                $remarks !== '' ? $remarks : null,
                $extra
            );

            return redirect()->to(base_url('legislative/measures/' . $id))->with('success', 'Executive action recorded.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function spAction(int $id)
    {
        $target = (string) $this->request->getPost('target_status');
        $remarks = trim((string) $this->request->getPost('sp_remarks'));

        if (! in_array($target, ['TRANSMITTED_SP', 'SP_APPROVED'], true)) {
            return redirect()->back()->with('error', 'Invalid Sangguniang Panlalawigan action.');
        }

        try {
            (new LegislativeWorkflow())->transition(
                $id,
                $target,
                $this->currentUserId(),
                $target === 'TRANSMITTED_SP' ? 'Transmitted to Sangguniang Panlalawigan' : 'SP Review Completed',
                $remarks !== '' ? $remarks : null,
                $remarks !== '' ? ['sp_remarks' => $remarks] : []
            );

            return redirect()->to(base_url('legislative/measures/' . $id))->with('success', 'Sangguniang Panlalawigan status updated.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function downloadAttachment(int $id)
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null || empty($measure['attachment_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = WRITEPATH . $measure['attachment_path'];
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null);
    }

    public function downloadEnactedPdf(int $id)
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null || empty($measure['final_pdf_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = WRITEPATH . $measure['final_pdf_path'];
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null);
    }

    private function handlePdfUpload(string $field): ?string
    {
        $file = $this->request->getFile($field);
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        if ($file->getMimeType() !== 'application/pdf') {
            return null;
        }

        $dir = WRITEPATH . 'uploads/legislative/attachments/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($dir, $newName);

        return 'uploads/legislative/attachments/' . $newName;
    }
}
