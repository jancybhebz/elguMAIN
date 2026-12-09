<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\SessionAgendaModel;
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\SettingsModel;
use App\Models\Legislative\VoteModel;
use App\Services\Legislative\LegislativeWorkflow;
use App\Services\Legislative\VotingCalculator;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class VotingController extends BaseLegisController
{
    public function rollCall(int $sessionId): string
    {
        $session = (new SessionModel())->find($sessionId);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $settings = (new SettingsModel())->getAllMap();
        $totalMembers = (int) ($settings['total_regular_members'] ?? 10);
        $agenda = (new SessionAgendaModel())->getBySession($sessionId);

        $activeMeasure = null;
        $votes = [];
        $evaluation = null;
        if (! empty($session['active_measure_id']) && ! empty($session['active_vote_context'])) {
            $activeMeasure = (new MeasureModel())->find((int) $session['active_measure_id']);
            $votes = (new VoteModel())->getVotesForMeasure(
                $sessionId,
                (int) $session['active_measure_id'],
                (string) $session['active_vote_context']
            );
            $evaluation = VotingCalculator::evaluate($votes, $totalMembers, (string) $session['active_vote_context']);
        }

        return $this->legisView('voting/roll_call', [
            'title'         => 'Live Roll-Call Voting — ' . $session['session_no'],
            'session'       => $session,
            'agenda'        => $agenda,
            'activeMeasure' => $activeMeasure,
            'votes'         => $votes,
            'evaluation'    => $evaluation,
            'users'         => $this->getActiveUsers(),
            'totalMembers'  => $totalMembers,
            'currentUserId' => $this->currentUserId(),
        ]);
    }

    public function liveState(int $sessionId)
    {
        $session = (new SessionModel())->find($sessionId);
        if ($session === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false]);
        }

        $settings = (new SettingsModel())->getAllMap();
        $totalMembers = (int) ($settings['total_regular_members'] ?? 10);

        $activeMeasure = null;
        $votes = [];
        $evaluation = null;

        if (! empty($session['active_measure_id']) && ! empty($session['active_vote_context'])) {
            $activeMeasure = (new MeasureModel())->select('id, tracking_no, type, title, status')
                ->find((int) $session['active_measure_id']);
            $votes = (new VoteModel())->getVotesForMeasure(
                $sessionId,
                (int) $session['active_measure_id'],
                (string) $session['active_vote_context']
            );
            $evaluation = VotingCalculator::evaluate($votes, $totalMembers, (string) $session['active_vote_context']);
        }

        return $this->response->setJSON([
            'success'             => true,
            'session_status'      => $session['status'],
            'quorum_count'        => (int) $session['quorum_count'],
            'active_measure'      => $activeMeasure,
            'active_vote_context' => $session['active_vote_context'],
            'voting_locked'       => ! empty($session['voting_locked']),
            'votes'               => $votes,
            'evaluation'          => $evaluation,
        ]);
    }

    public function setActiveMeasure(int $sessionId)
    {
        $sessionModel = new SessionModel();
        $session = $sessionModel->find($sessionId);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $measureId = (int) $this->request->getPost('measure_id');
        $context = (string) $this->request->getPost('vote_context');

        if ($measureId <= 0 || ! in_array($context, ['SECOND_READING', 'THIRD_READING', 'VETO_OVERRIDE'], true)) {
            return redirect()->back()->with('error', 'Select a valid measure and voting stage.');
        }

        $sessionModel->update($sessionId, [
            'active_measure_id'   => $measureId,
            'active_vote_context' => $context,
            'voting_locked'       => 0,
        ]);

        return redirect()->to(base_url('legislative/sessions/' . $sessionId . '/roll-call'))->with('success', 'Active floor vote opened.');
    }

    public function castVote(int $sessionId)
    {
        $session = (new SessionModel())->find($sessionId);
        if ($session === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Session not found.']);
        }

        if ($session['status'] !== 'ONGOING') {
            return redirect()->back()->with('error', 'Session must be ONGOING to cast votes.');
        }
        if (! empty($session['voting_locked'])) {
            return redirect()->back()->with('error', 'Voting is already locked for this measure.');
        }
        if (empty($session['active_measure_id']) || empty($session['active_vote_context'])) {
            return redirect()->back()->with('error', 'No active measure is open for voting.');
        }

        $councilorId = (int) ($this->request->getPost('councilor_id') ?: $this->currentUserId());
        if ($councilorId !== $this->currentUserId() && ! $this->hasLegisPermission('legis.voting.manage')) {
            return redirect()->back()->with('error', 'You can only cast your own vote.');
        }

        $voteValue = strtoupper((string) $this->request->getPost('vote'));
        if (! in_array($voteValue, ['AYE', 'NAY', 'ABSTAIN', 'ABSENT'], true)) {
            return redirect()->back()->with('error', 'Invalid vote option.');
        }

        $isTiebreaker = ($councilorId === (int) $session['presiding_officer_id']) ? 1 : 0;

        $voteModel = new VoteModel();
        $existing = $voteModel->where([
            'session_id'   => $sessionId,
            'measure_id'   => (int) $session['active_measure_id'],
            'vote_context' => (string) $session['active_vote_context'],
            'councilor_id' => $councilorId,
        ])->first();

        $payload = [
            'session_id'    => $sessionId,
            'measure_id'    => (int) $session['active_measure_id'],
            'vote_context'  => (string) $session['active_vote_context'],
            'councilor_id'  => $councilorId,
            'is_tiebreaker' => $isTiebreaker,
            'vote'          => $voteValue,
            'voted_at'      => gmdate('Y-m-d H:i:s'),
        ];

        if ($existing === null) {
            $voteModel->insert($payload);
        } else {
            $voteModel->update($existing['id'], $payload);
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true]);
        }

        return redirect()->to(base_url('legislative/sessions/' . $sessionId . '/roll-call'))->with('success', 'Vote recorded.');
    }

    public function lockVote(int $sessionId)
    {
        $sessionModel = new SessionModel();
        $session = $sessionModel->find($sessionId);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $sessionModel->update($sessionId, ['voting_locked' => 1]);

        $measureId = (int) ($session['active_measure_id'] ?? 0);
        $context = (string) ($session['active_vote_context'] ?? '');
        if ($measureId > 0 && $context !== '') {
            $settings = (new SettingsModel())->getAllMap();
            $totalMembers = (int) ($settings['total_regular_members'] ?? 10);
            $votes = (new VoteModel())->getVotesForMeasure($sessionId, $measureId, $context);
            $eval = VotingCalculator::evaluate($votes, $totalMembers, $context);

            if ($eval['passed']) {
                $target = match ($context) {
                    'SECOND_READING' => 'CALENDARED_3RD',
                    'THIRD_READING'  => 'APPROVED_SB',
                    'VETO_OVERRIDE'  => 'OVERRIDE_PASSED',
                    default          => null,
                };
                if ($target !== null) {
                    try {
                        $workflow = new LegislativeWorkflow();
                        $workflow->transition(
                            $measureId,
                            $target,
                            $this->currentUserId(),
                            'Roll-Call Passed (' . $context . ')',
                            "AYE: {$eval['ayes']}, NAY: {$eval['nays']}, ABSTAIN: {$eval['abstain']}"
                        );

                        // Auto-enact Resolutions upon 3rd Reading SB approval
                        $measure = (new MeasureModel())->find($measureId);
                        if ($target === 'APPROVED_SB' && $measure !== null && $measure['type'] === 'RESOLUTION') {
                            $workflow->transition($measureId, 'ENACTED', $this->currentUserId(), 'Resolution Enacted by SB');
                        }
                        if ($target === 'OVERRIDE_PASSED') {
                            $workflow->transition($measureId, 'ENACTED', $this->currentUserId(), 'Enacted Over Executive Veto (2/3 Vote)');
                        }
                    } catch (Throwable) {
                    }
                }
            }
        }

        return redirect()->to(base_url('legislative/sessions/' . $sessionId . '/roll-call'))->with('success', 'Roll-call voting locked and tallied.');
    }
}
