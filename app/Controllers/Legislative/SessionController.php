<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\SessionAgendaModel;
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\SettingsModel;
use App\Services\Legislative\LegislativePdfService;
use App\Services\Legislative\VotingCalculator;
use CodeIgniter\Exceptions\PageNotFoundException;

class SessionController extends BaseLegisController
{
    public function index(): string
    {
        $settings = (new SettingsModel())->getAllMap();
        $totalMembers = (int) ($settings['total_regular_members'] ?? 10);

        return $this->legisView('sessions/index', [
            'title'          => 'SB Sessions & Order of Business',
            'sessions'       => (new SessionModel())->getAllWithPresiding(),
            'users'          => $this->getActiveUsers(),
            'requiredQuorum' => VotingCalculator::calculateQuorum($totalMembers),
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'session_no'           => 'required|min_length[2]|max_length[50]',
            'session_type'         => 'required|in_list[REGULAR,SPECIAL]',
            'session_date'         => 'required',
            'presiding_officer_id' => 'required|integer',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $id = (new SessionModel())->insert([
            'session_no'           => trim((string) $this->request->getPost('session_no')),
            'session_type'         => $this->request->getPost('session_type'),
            'session_date'         => date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('session_date'))),
            'venue'                => trim((string) $this->request->getPost('venue')) ?: 'SB Session Hall',
            'presiding_officer_id' => (int) $this->request->getPost('presiding_officer_id'),
            'attendance'           => json_encode([]),
            'quorum_count'         => 0,
            'status'               => 'SCHEDULED',
        ], true);

        return redirect()->to(base_url('legislative/sessions/' . $id))->with('success', 'SB Session scheduled.');
    }

    public function show(int $id): string
    {
        $session = (new SessionModel())->find($id);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $settings = (new SettingsModel())->getAllMap();
        $totalMembers = (int) ($settings['total_regular_members'] ?? 10);
        $requiredQuorum = VotingCalculator::calculateQuorum($totalMembers);

        $attendance = json_decode((string) ($session['attendance'] ?? '[]'), true);
        if (! is_array($attendance)) {
            $attendance = [];
        }

        $calendarMeasures = (new MeasureModel())
            ->whereIn('status', ['DRAFT', 'CALENDARED_1ST', 'COMMITTEE_REPORTED', 'CALENDARED_2ND', 'CALENDARED_3RD', 'VETOED'])
            ->orderBy('id', 'DESC')
            ->findAll();

        return $this->legisView('sessions/show', [
            'title'            => $session['session_no'] . ' — Order of Business',
            'session'          => $session,
            'agenda'           => (new SessionAgendaModel())->getBySession($id),
            'attendance'       => $attendance,
            'users'            => $this->getActiveUsers(),
            'calendarMeasures' => $calendarMeasures,
            'requiredQuorum'   => $requiredQuorum,
            'hasQuorum'        => (int) $session['quorum_count'] >= $requiredQuorum,
        ]);
    }

    public function saveAttendance(int $id)
    {
        $sessionModel = new SessionModel();
        $session = $sessionModel->find($id);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $statuses = $this->request->getPost('attendance_status');
        $users = $this->getActiveUsers();
        $userNames = [];
        foreach ($users as $u) {
            $userNames[(int) $u['id']] = $u['fullname'];
        }

        $records = [];
        $presentCount = 0;
        if (is_array($statuses)) {
            foreach ($statuses as $userId => $status) {
                $uid = (int) $userId;
                $st = in_array($status, ['PRESENT', 'ABSENT', 'ON_LEAVE'], true) ? $status : 'ABSENT';
                if ($st === 'PRESENT') {
                    $presentCount++;
                }
                $records[] = [
                    'user_id'  => $uid,
                    'fullname' => $userNames[$uid] ?? ('Member #' . $uid),
                    'status'   => $st,
                ];
            }
        }

        $sessionModel->update($id, [
            'attendance'   => json_encode($records),
            'quorum_count' => $presentCount,
        ]);

        return redirect()->to(base_url('legislative/sessions/' . $id))->with('success', 'Attendance updated (' . $presentCount . ' present).');
    }

    public function addAgendaItem(int $id)
    {
        $measureId = (int) $this->request->getPost('measure_id');
        $section = (string) $this->request->getPost('order_section');
        $sequence = max(1, (int) $this->request->getPost('sequence_no'));

        if ($measureId <= 0 || ! in_array($section, ['FIRST_READING', 'COMMITTEE_REPORTS', 'UNFINISHED_BUSINESS', 'SECOND_READING', 'THIRD_READING'], true)) {
            return redirect()->back()->with('error', 'Invalid agenda item.');
        }

        (new SessionAgendaModel())->insert([
            'session_id'    => $id,
            'measure_id'    => $measureId,
            'order_section' => $section,
            'sequence_no'   => $sequence,
        ]);

        return redirect()->to(base_url('legislative/sessions/' . $id))->with('success', 'Measure added to Order of Business.');
    }

    public function updateAgendaNote(int $sessionId, int $agendaId)
    {
        $note = trim((string) $this->request->getPost('floor_action_note'));
        (new SessionAgendaModel())->update($agendaId, ['floor_action_note' => $note !== '' ? $note : null]);

        return redirect()->to(base_url('legislative/sessions/' . $sessionId))->with('success', 'Floor action note saved.');
    }

    public function removeAgendaItem(int $sessionId, int $agendaId)
    {
        (new SessionAgendaModel())->where(['id' => $agendaId, 'session_id' => $sessionId])->delete();

        return redirect()->to(base_url('legislative/sessions/' . $sessionId))->with('success', 'Agenda item removed.');
    }

    public function changeStatus(int $id)
    {
        $sessionModel = new SessionModel();
        $session = $sessionModel->find($id);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $newStatus = (string) $this->request->getPost('status');
        if (! in_array($newStatus, ['SCHEDULED', 'ONGOING', 'ADJOURNED'], true)) {
            return redirect()->back()->with('error', 'Invalid session status.');
        }

        $update = ['status' => $newStatus];
        if ($newStatus === 'ADJOURNED') {
            $update['voting_locked'] = 1;
        }
        $sessionModel->update($id, $update);

        if ($newStatus === 'ADJOURNED') {
            (new LegislativePdfService())->generateSessionMinutesPdf($id);
        }

        return redirect()->to(base_url('legislative/sessions/' . $id))->with('success', 'Session status set to ' . $newStatus . '.');
    }

    public function minutesPdf(int $id)
    {
        $session = (new SessionModel())->find($id);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $relPath = (new LegislativePdfService())->generateSessionMinutesPdf($id);
        if ($relPath === null || ! is_file(WRITEPATH . $relPath)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download(WRITEPATH . $relPath, null);
    }
}
