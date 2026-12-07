<?php

namespace App\Controllers\Legislative;

use App\Exceptions\Legislative\LegislativeException;
use App\Models\Legislative\AuditLogModel;
use App\Models\Legislative\AuthorModel;
use App\Models\Legislative\CommitteeActionModel;
use App\Models\Legislative\CommitteeModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\MeasureVersionModel;
use App\Services\Legislative\WorkflowEngineService;
use App\Validation\LegislativeRules;
use CodeIgniter\HTTP\RedirectResponse;

class MeasureController extends BaseLegisController
{
    public function index(): string
    {
        $type   = $this->request->getGet('type');
        $status = $this->request->getGet('status');
        $search = $this->request->getGet('q');

        $measureModel = new MeasureModel();

        return $this->renderLegis('legislative/measures/index', [
            'title'        => 'Legislative Measures',
            'measures'     => $measureModel->getListWithAuthor($type, $status, $search),
            'users'        => $this->getActiveUsers(),
            'filterType'   => $type,
            'filterStatus' => $status,
            'filterSearch' => $search,
        ]);
    }

    public function create(): string
    {
        return $this->renderLegis('legislative/measures/form', [
            'title'   => 'Draft New Legislative Measure',
            'measure' => null,
            'latest'  => null,
            'users'   => $this->getActiveUsers(),
        ]);
    }

    public function store(): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::measureStoreRules())) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $userId = $this->currentUserId();
        $db     = db_connect();
        $db->transException(true)->transStart();

        $measureModel = new MeasureModel();
        $measureId    = (int) $measureModel->insert([
            'type'             => $this->request->getPost('type'),
            'title'            => trim((string) $this->request->getPost('title')),
            'status'           => 'DRAFT',
            'is_appropriation' => (int) ($this->request->getPost('is_appropriation') ?? 0),
            'is_penal'         => (int) ($this->request->getPost('is_penal') ?? 0),
            'is_tax'           => (int) ($this->request->getPost('is_tax') ?? 0),
            'created_by'       => $userId,
        ]);

        $versionModel = new MeasureVersionModel();
        $versionModel->insert([
            'measure_id' => $measureId,
            'version_no' => 1,
            'stage'      => 'Draft',
            'body_html'  => (string) $this->request->getPost('body_html'),
            'remarks'    => trim((string) ($this->request->getPost('remarks') ?? 'Initial draft')),
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $principalId = (int) $this->request->getPost('principal_user_id');
        $authorRole  = (string) ($this->request->getPost('author_role') ?: 'Principal');
        if ($this->hasLegislativeRole('MAYOR') && ! $this->hasLegislativeRole('SB_SECRETARY') && ! $this->hasLegislativeRole('COUNCILOR')) {
            $authorRole = 'Executive_Endorsement';
        }

        $authorModel = new AuthorModel();
        $authorModel->insert([
            'measure_id' => $measureId,
            'user_id'    => $principalId,
            'role'       => $authorRole,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $coAuthors = (array) ($this->request->getPost('co_authors') ?? []);
        foreach ($coAuthors as $coId) {
            $coId = (int) $coId;
            if ($coId > 0 && $coId !== $principalId) {
                $authorModel->insert([
                    'measure_id' => $measureId,
                    'user_id'    => $coId,
                    'role'       => 'Co-Author',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        (new AuditLogModel())->record($measureId, 'NEW', 'DRAFT', $userId, [
            'title' => trim((string) $this->request->getPost('title')),
        ], (string) $this->request->getIPAddress());

        $db->transComplete();

        return redirect()->to(site_url('sb-legislative/measures/' . $measureId))
            ->with('success', 'Legislative measure draft saved.');
    }

    public function show(int $id): string
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Measure not found.');
        }

        $versions = (new MeasureVersionModel())
            ->where('measure_id', $id)
            ->orderBy('version_no', 'DESC')
            ->findAll();

        $auditLogs = (new AuditLogModel())
            ->select('leg_audit_logs.*, u.fullname AS actor_name')
            ->join('users u', 'u.id = leg_audit_logs.acted_by', 'left')
            ->where('leg_audit_logs.measure_id', $id)
            ->orderBy('leg_audit_logs.id', 'DESC')
            ->findAll();

        return $this->renderLegis('legislative/measures/show', [
            'title'            => ($measure['docket_no'] ?: 'DRAFT #' . $id) . ' — Measure Detail',
            'measure'          => $measure,
            'versions'         => $versions,
            'authors'          => (new AuthorModel())->getByMeasure($id),
            'committeeActions' => (new CommitteeActionModel())->getByMeasure($id),
            'committees'       => (new CommitteeModel())->getActiveWithChairs(),
            'auditLogs'        => $auditLogs,
        ]);
    }

    public function edit(int $id): string
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Measure not found.');
        }

        $latest = (new MeasureVersionModel())->getLatestForMeasure($id);

        return $this->renderLegis('legislative/measures/form', [
            'title'   => 'Edit Measure #' . $id,
            'measure' => $measure,
            'latest'  => $latest,
            'users'   => $this->getActiveUsers(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $measureModel = new MeasureModel();
        $measure      = $measureModel->find($id);
        if ($measure === null) {
            return redirect()->back()->with('error', 'Measure not found.');
        }

        if (! $this->validate(LegislativeRules::measureUpdateRules())) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $userId = $this->currentUserId();
        $isOwner = (int) $measure['created_by'] === $userId;
        if (! $this->hasLegislativeRole('SB_SECRETARY') && ! ($isOwner && $measure['status'] === 'DRAFT') && ! $this->hasLegislativeRole('COUNCILOR')) {
            return redirect()->back()->with('error', 'You do not have permission to edit this measure.');
        }

        $stage = (string) ($this->request->getPost('stage') ?: 'Draft');
        if ($measure['status'] === 'IN_COMMITTEE' && $stage === 'Draft') {
            $stage = 'Committee_Amended';
        }

        $measureModel->update($id, [
            'type'             => $this->request->getPost('type'),
            'title'            => trim((string) $this->request->getPost('title')),
            'is_appropriation' => (int) ($this->request->getPost('is_appropriation') ?? $measure['is_appropriation']),
            'is_penal'         => (int) ($this->request->getPost('is_penal') ?? $measure['is_penal']),
            'is_tax'           => (int) ($this->request->getPost('is_tax') ?? $measure['is_tax']),
        ]);

        $versionModel = new MeasureVersionModel();
        $nextNo       = $versionModel->getNextVersionNo($id);
        $versionModel->insert([
            'measure_id' => $id,
            'version_no' => $nextNo,
            'stage'      => $stage,
            'body_html'  => (string) $this->request->getPost('body_html'),
            'remarks'    => trim((string) ($this->request->getPost('remarks') ?? 'Updated version')),
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        (new AuditLogModel())->record($id, (string) $measure['status'], (string) $measure['status'], $userId, [
            'action'     => 'VERSION_SAVED',
            'version_no' => $nextNo,
            'stage'      => $stage,
        ], (string) $this->request->getIPAddress());

        return redirect()->to(site_url('sb-legislative/measures/' . $id))
            ->with('success', "Saved version v{$nextNo} ({$stage}).");
    }

    public function docket(int $id): RedirectResponse
    {
        try {
            $updated = (new WorkflowEngineService())->docketMeasure(
                $id,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->to(site_url('sb-legislative/measures/' . $id))
                ->with('success', 'Measure docketed as ' . $updated['docket_no'] . '.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function attachUrgency(int $id): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::urgencyRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $file = $this->request->getFile('urgency_cert_file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Invalid Certification of Urgency PDF upload.');
        }

        $targetDir = WRITEPATH . 'uploads/legislative/urgency';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }
        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);
        $relPath = 'uploads/legislative/urgency/' . $newName;

        try {
            (new WorkflowEngineService())->attachUrgencyCertification(
                $id,
                $relPath,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->to(site_url('sb-legislative/measures/' . $id))
                ->with('success', 'Mayor Certification of Urgency attached (3-Day Rule waived).');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function diff(int $id): string
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Measure not found.');
        }

        $versionModel = new MeasureVersionModel();
        $versions     = $versionModel->where('measure_id', $id)->orderBy('version_no', 'ASC')->findAll();

        $leftId  = (int) ($this->request->getGet('left') ?? ($versions[0]['id'] ?? 0));
        $rightId = (int) ($this->request->getGet('right') ?? ($versions[count($versions) - 1]['id'] ?? 0));

        $leftVersion  = $leftId > 0 ? $versionModel->find($leftId) : null;
        $rightVersion = $rightId > 0 ? $versionModel->find($rightId) : null;

        $diffRows = $this->computeLineDiff(
            $this->htmlToLines((string) ($leftVersion['body_html'] ?? '')),
            $this->htmlToLines((string) ($rightVersion['body_html'] ?? ''))
        );

        return $this->renderLegis('legislative/measures/diff', [
            'title'        => 'Version Diff — ' . ($measure['docket_no'] ?: 'Measure #' . $id),
            'measure'      => $measure,
            'versions'     => $versions,
            'leftVersion'  => $leftVersion,
            'rightVersion' => $rightVersion,
            'diffRows'     => $diffRows,
        ]);
    }

    public function exportPdf(int $id)
    {
        return redirect()->to(site_url('ordinances/' . $id . '/pdf'));
    }

    /**
     * @return list<string>
     */
    private function htmlToLines(string $html): array
    {
        $normalized = preg_replace('/<\/(p|div|li|h[1-6]|tr|br\s*\/?)>/i', "\n", $html);
        $plain      = html_entity_decode(strip_tags((string) $normalized), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines      = preg_split('/\r\n|\r|\n/', $plain) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $l): bool => $l !== ''));
    }

    /**
     * Simple LCS-based line diff for side-by-side comparison.
     *
     * @param list<string> $left
     * @param list<string> $right
     * @return list<array{type:string,left:?string,right:?string}>
     */
    private function computeLineDiff(array $left, array $right): array
    {
        $n = count($left);
        $m = count($right);
        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $dp[$i][$j] = $left[$i] === $right[$j]
                    ? $dp[$i + 1][$j + 1] + 1
                    : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
            }
        }

        $rows = [];
        $i = 0;
        $j = 0;
        while ($i < $n && $j < $m) {
            if ($left[$i] === $right[$j]) {
                $rows[] = ['type' => 'same', 'left' => $left[$i], 'right' => $right[$j]];
                $i++;
                $j++;
            } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                $rows[] = ['type' => 'removed', 'left' => $left[$i], 'right' => null];
                $i++;
            } else {
                $rows[] = ['type' => 'added', 'left' => null, 'right' => $right[$j]];
                $j++;
            }
        }
        while ($i < $n) {
            $rows[] = ['type' => 'removed', 'left' => $left[$i++], 'right' => null];
        }
        while ($j < $m) {
            $rows[] = ['type' => 'added', 'left' => null, 'right' => $right[$j++]];
        }

        return $rows;
    }
}
