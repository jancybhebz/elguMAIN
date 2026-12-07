<?php

namespace App\Controllers\Legislative;

use App\Exceptions\Legislative\LegislativeException;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\MeasureVersionModel;
use App\Models\Legislative\SessionModel;
use App\Services\Legislative\QuorumVoteService;
use App\Services\Legislative\WorkflowEngineService;
use App\Validation\LegislativeRules;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class SessionController extends BaseLegisController
{
    public const OOB_SECTIONS = [
        '1'  => 'I. Call to Order',
        '2'  => 'II. Prayer & National Anthem',
        '3'  => 'III. Roll Call & Determination of Quorum',
        '4'  => 'IV. Reading & Approval of Previous Minutes',
        '5'  => 'V. First Reading & Referral to Committees',
        '6'  => 'VI. Committee Reports',
        '7'  => 'VII. Second Reading (Period of Sponsorship & Debate)',
        '8'  => 'VIII. Third & Final Reading',
        '9'  => 'IX. Unfinished Business / Veto Overrides',
        '10' => 'X. Adjournment',
    ];

    public function index(): string
    {
        $sessionModel = new SessionModel();

        return $this->renderLegis('legislative/sessions/index', [
            'title'    => 'SB Sessions & Order of Business',
            'sessions' => $sessionModel->getAllWithPresiding(),
            'users'    => $this->getActiveUsers(),
        ]);
    }

    public function store(): RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY')) {
            return redirect()->back()->with('error', '[LEG_AUTH_002] Only SB Secretary may schedule sessions.');
        }

        if (! $this->validate(LegislativeRules::sessionStoreRules())) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $defaultOob = [
            'roll_call' => [
                'total_members'    => count((new QuorumVoteService())->getCouncilorMembers()),
                'present_user_ids' => [],
            ],
            'sections' => array_fill_keys(array_keys(self::OOB_SECTIONS), []),
        ];

        $id = (int) (new SessionModel())->insert([
            'session_no'             => trim((string) $this->request->getPost('session_no')),
            'session_date'           => $this->request->getPost('session_date'),
            'type'                   => $this->request->getPost('type'),
            'status'                 => 'SCHEDULED',
            'presiding_officer_id'   => (int) $this->request->getPost('presiding_officer_id'),
            'order_of_business_json' => json_encode($defaultOob, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->to(site_url('sb-legislative/sessions/' . $id . '/builder'))
            ->with('success', 'Session scheduled. Build the Order of Business below.');
    }

    public function builder(int $id): string
    {
        $session = (new SessionModel())->find($id);
        if ($session === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Session not found.');
        }

        $oob = json_decode((string) ($session['order_of_business_json'] ?? '{}'), true) ?: [];
        if (empty($oob['sections'])) {
            $oob['sections'] = array_fill_keys(array_keys(self::OOB_SECTIONS), []);
        }

        $measures = (new MeasureModel())
            ->whereIn('status', ['DOCKETED', 'FIRST_READING', 'IN_COMMITTEE', 'CALENDARED_2ND', 'SECOND_READING', 'THIRD_READING', 'VETOED'])
            ->orderBy('id', 'DESC')
            ->findAll();

        $workflow   = new WorkflowEngineService();
        $measureMap = [];
        foreach ($measures as $m) {
            $m['three_day']           = $workflow->evaluateThreeDayRule($m, (string) $session['session_date']);
            $measureMap[(int) $m['id']] = $m;
        }

        return $this->renderLegis('legislative/sessions/builder', [
            'title'       => 'Order of Business Builder — ' . $session['session_no'],
            'session'     => $session,
            'oob'         => $oob,
            'sections'    => self::OOB_SECTIONS,
            'measures'    => $measures,
            'measureMap'  => $measureMap,
        ]);
    }

    public function saveOrderOfBusiness(int $id): ResponseInterface|RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Only SB Secretary may update Order of Business.']);
        }

        $sessionModel = new SessionModel();
        $session      = $sessionModel->find($id);
        if ($session === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Session not found.']);
        }

        $oob = json_decode((string) ($session['order_of_business_json'] ?? '{}'), true) ?: [];
        $payload = $this->request->getJSON(true);
        if (is_array($payload) && isset($payload['sections'])) {
            $oob['sections'] = $payload['sections'];
        } elseif ($this->request->getPost('sections_json')) {
            $decoded = json_decode((string) $this->request->getPost('sections_json'), true);
            if (is_array($decoded)) {
                $oob['sections'] = $decoded;
            }
        }

        $sessionModel->update($id, [
            'order_of_business_json' => json_encode($oob, JSON_UNESCAPED_UNICODE),
        ]);

        if ($this->request->isAJAX() || $this->request->getHeaderLine('Content-Type') === 'application/json') {
            return $this->response->setJSON(['success' => true, 'message' => 'Order of Business saved.']);
        }

        return redirect()->back()->with('success', 'Order of Business saved.');
    }

    public function plenary(int $id): string
    {
        $session = (new SessionModel())->find($id);
        if ($session === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Session not found.');
        }

        $oob = json_decode((string) ($session['order_of_business_json'] ?? '{}'), true) ?: [];
        $quorumService = new QuorumVoteService();
        $workflow      = new WorkflowEngineService();

        $councilors     = $quorumService->getCouncilorMembers();
        $presentIds     = array_map('intval', (array) ($oob['roll_call']['present_user_ids'] ?? []));
        $totalMembers   = $quorumService->getTotalMembersCount($session);
        $presentCount   = $quorumService->getPresentMembersCount($session);
        $quorum         = $quorumService->computeQuorum($totalMembers, $presentCount);

        $slottedIds = [];
        foreach ((array) ($oob['sections'] ?? []) as $items) {
            foreach ((array) $items as $item) {
                $mid = is_array($item) ? (int) ($item['measure_id'] ?? 0) : (int) $item;
                if ($mid > 0) {
                    $slottedIds[] = $mid;
                }
            }
        }
        $slottedIds = array_values(array_unique($slottedIds));

        $slottedMeasures = [];
        if ($slottedIds !== []) {
            $rows         = (new MeasureModel())->whereIn('id', $slottedIds)->findAll();
            $versionModel = new MeasureVersionModel();
            foreach ($rows as $row) {
                $mid                  = (int) $row['id'];
                $row['latest_version'] = $versionModel->getLatestForMeasure($mid);
                $row['three_day']      = $workflow->evaluateThreeDayRule($row, (string) $session['session_date']);
                $stage                 = $row['status'] === 'VETOED' ? 'Veto_Override' : ($row['status'] === 'SECOND_READING' ? '2nd' : '3rd');
                $row['vote_eval']      = $quorumService->evaluateVotes($id, $mid, $stage);
                $row['reading_stage']  = $stage;
                $slottedMeasures[]     = $row;
            }
        }

        return $this->renderLegis('legislative/sessions/plenary', [
            'title'           => 'Live Plenary Console — ' . $session['session_no'],
            'session'         => $session,
            'oob'             => $oob,
            'councilors'      => $councilors,
            'presentIds'      => $presentIds,
            'quorum'          => $quorum,
            'slottedMeasures' => $slottedMeasures,
        ]);
    }

    public function updateStatus(int $id): RedirectResponse
    {
        if (! $this->hasLegislativeRole('SB_SECRETARY') && ! $this->hasLegislativeRole('VICE_MAYOR')) {
            return redirect()->back()->with('error', '[LEG_AUTH_002] Unauthorized to change session state or roll call.');
        }

        $sessionModel = new SessionModel();
        $session      = $sessionModel->find($id);
        if ($session === null) {
            return redirect()->back()->with('error', 'Session not found.');
        }

        $updates = [];
        $status  = $this->request->getPost('status');
        if ($status && in_array($status, ['SCHEDULED', 'IN_SESSION', 'VOTING_OPEN', 'VOTING_LOCKED', 'ADJOURNED'], true)) {
            $updates['status'] = $status;
        }

        $presentUserIds = $this->request->getPost('present_user_ids');
        if ($presentUserIds !== null || $this->request->getPost('update_roll_call')) {
            $oob = json_decode((string) ($session['order_of_business_json'] ?? '{}'), true) ?: [];
            $oob['roll_call'] = [
                'total_members'    => max(1, (int) ($this->request->getPost('total_members') ?: count((new QuorumVoteService())->getCouncilorMembers()))),
                'present_user_ids' => array_values(array_unique(array_map('intval', (array) ($presentUserIds ?? [])))),
            ];
            $updates['order_of_business_json'] = json_encode($oob, JSON_UNESCAPED_UNICODE);
        }

        if ($updates !== []) {
            $sessionModel->update($id, $updates);
        }

        return redirect()->back()->with('success', 'Session state / roll call updated.');
    }

    public function floorTransition(int $id): RedirectResponse
    {
        $measureId    = (int) $this->request->getPost('measure_id');
        $targetStatus = (string) $this->request->getPost('target_status');

        try {
            (new WorkflowEngineService())->executeFloorTransition(
                $id,
                $measureId,
                $targetStatus,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', "Measure transitioned to {$targetStatus}.");
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function saveFloorAmendment(int $id): RedirectResponse
    {
        $measureId = (int) $this->request->getPost('measure_id');
        $bodyHtml  = (string) $this->request->getPost('body_html');
        $remarks   = trim((string) ($this->request->getPost('remarks') ?? 'Floor amendment'));

        try {
            (new WorkflowEngineService())->saveFloorAmendment(
                $id,
                $measureId,
                $bodyHtml,
                $remarks,
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', '2nd Reading floor amendment snapshot saved.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function recordVote(int $id): RedirectResponse
    {
        if (! $this->validate(LegislativeRules::voteRecordRules())) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            (new QuorumVoteService())->recordVote(
                $id,
                (int) $this->request->getPost('measure_id'),
                (string) $this->request->getPost('reading_stage'),
                (int) $this->request->getPost('user_id'),
                (string) $this->request->getPost('vote'),
                (bool) $this->request->getPost('is_tie_breaker'),
                $this->currentUserId(),
                (string) $this->request->getIPAddress()
            );

            return redirect()->back()->with('success', 'Nominal vote recorded.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }

    public function lockVotes(int $id): RedirectResponse
    {
        $measureId    = (int) $this->request->getPost('measure_id');
        $readingStage = (string) $this->request->getPost('reading_stage');

        try {
            (new QuorumVoteService())->lockVotes($id, $measureId, $readingStage, $this->currentUserId());
            return redirect()->back()->with('success', 'Votes locked for this reading stage.');
        } catch (LegislativeException $e) {
            return redirect()->back()->with('error', "[{$e->getErrorCode()}] {$e->getMessage()}");
        }
    }
}
