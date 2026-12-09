<?php

namespace App\Controllers\Legislative;

use App\Exceptions\Legislative\LegislativeException;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\TransmittalModel;
use App\Services\Legislative\WorkflowEngineService;
use App\Validation\LegislativeRules;
use CodeIgniter\HTTP\RedirectResponse;

class TransmittalController extends BaseLegisController
{
    public function index(): string
    {
        $measureModel     = new MeasureModel();
        $transmittalModel = new TransmittalModel();

        $transmittals = $transmittalModel
            ->select('leg_transmittals.*, m.docket_no, m.enacted_no, m.title, m.type, m.status, m.is_penal, m.is_tax')
            ->join('leg_measures m', 'm.id = leg_transmittals.measure_id', 'inner')
            ->where('m.deleted_at IS NULL', null, false)
            ->orderBy('leg_transmittals.deadline_date', 'ASC')
            ->findAll();

        $postable = $measureModel
            ->whereIn('status', ['MAYOR_APPROVED', 'LAPSED_INTO_LAW', 'VETO_OVERRIDE_PASSED', 'SP_REVIEWED', 'VALID_BY_LAPSE', 'ADOPTED', 'POSTING_PERIOD'])
            ->orderBy('id', 'DESC')
            ->findAll();

        return $this->renderLegis('legislative/transmittals/index', [
            'title'        => 'Transmittals, SLA & Enactment',
            'transmittals' => $transmittals,
            'postable'     => $postable,
        ]);
    }

    public function transmitToMayor(int $measureId): RedirectResponse
    {
        try {
            (new WorkflowEngineService())->transmitToMayor($measureId, $this->currentUserId(), (string) $this->request->getIPAddress());
            return redirect()->back()->with('success', 'Measure transmitted to Municipal Mayor (10-day SLA started).');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function recordMayorAction(int $measureId): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::mayorActionRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $action       = (string) $this->request->getPost('action');
        $vetoFilePath = null;
        $file         = $this->request->getFile('veto_file');

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = WRITEPATH . 'uploads/legislative/vetoes';
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $newName = $file->getRandomName();
            $file->move($dir, $newName);
            $vetoFilePath = 'uploads/legislative/vetoes/' . $newName;
        }

        try {
            (new WorkflowEngineService())->recordMayorAction(
                $measureId,
                $action,
                (string) $this->request->getPost('date_acted'),
                $vetoFilePath,
                $this->request->getPost('reference_no') ? trim((string) $this->request->getPost('reference_no')) : null,
                $this->request->getPost('remarks') ? trim((string) $this->request->getPost('remarks')) : null,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', "Mayoral action ({$action}) recorded.");
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function transmitToSp(int $measureId): RedirectResponse
    {
        try {
            (new WorkflowEngineService())->transmitToSp($measureId, $this->currentUserId(), (string) $this->request->getIPAddress());
            return redirect()->back()->with('success', 'Measure transmitted to Sangguniang Panlalawigan (30-day SLA started).');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function recordSpAction(int $measureId): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::spActionRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $attachmentPath = null;
        $file           = $this->request->getFile('sp_attachment');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = WRITEPATH . 'uploads/legislative/sp_reviews';
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $newName = $file->getRandomName();
            $file->move($dir, $newName);
            $attachmentPath = 'uploads/legislative/sp_reviews/' . $newName;
        }

        try {
            (new WorkflowEngineService())->recordSpAction(
                $measureId,
                (string) $this->request->getPost('action'),
                (string) $this->request->getPost('date_acted'),
                trim((string) $this->request->getPost('reference_no')),
                $attachmentPath,
                $this->request->getPost('remarks') ? trim((string) $this->request->getPost('remarks')) : null,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', 'SP review action recorded.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function startPosting(int $measureId): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::postingRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            (new WorkflowEngineService())->startPostingPeriod(
                $measureId,
                (string) $this->request->getPost('posting_start_date'),
                $this->request->getPost('newspaper_name') ? trim((string) $this->request->getPost('newspaper_name')) : null,
                $this->request->getPost('publication_date') ?: null,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', '21-day bulletin posting period started.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function enactMeasure(int $measureId): RedirectResponse
    {
        try {
            $enacted = (new WorkflowEngineService())->enactMeasure($measureId, $this->currentUserId(), (string) $this->request->getIPAddress());
            return redirect()->back()->with('success', 'Measure enacted as ' . $enacted['enacted_no'] . ' with QR verification token.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }
}
