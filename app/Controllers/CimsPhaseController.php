<?php

namespace App\Controllers;

use Throwable;
use App\Services\Cims\CimsAuditService;

/** Phase 4–7 operational workspaces. Domain writes are explicitly scoped by action. */
class CimsPhaseController extends BaseController
{
    public function collectSurvey()
    {
        try {
            $p = $this->request->getPost(); $db = db_connect(); $user = (int)$this->session->get('userID'); $now = gmdate('Y-m-d H:i:s');
            $assignment = $db->table('cims_survey_assignments a')->select('a.*,v.schema_json')->join('cims_survey_versions v','v.id=a.version_id')->join('cims_surveys s','s.id=v.survey_id')->where('a.id',(int)($p['assignment_id'] ?? 0))->where('a.enumerator_user_id',$user)->where('a.status','assigned')->where('s.status','published')->get()->getRowArray();
            if (!$assignment) throw new \DomainException('This survey assignment is unavailable.');
            $answers = json_decode((string)($p['answers_json'] ?? ''), true); $schema = json_decode($assignment['schema_json'], true);
            if (!is_array($answers) || !is_array($schema['questions'] ?? null)) throw new \DomainException('Survey answers must be a valid JSON object.');
            $allowed = array_column($schema['questions'], null, 'key');
            foreach ($answers as $key => $value) {
                if (!isset($allowed[$key])) throw new \DomainException('Answer contains an unknown question.');
                $q = $allowed[$key];
                if ($value === null || $value === '') { if (!empty($q['required'])) throw new \DomainException('A required answer is missing.'); continue; }
                if ($q['type'] === 'number' && !is_numeric($value)) throw new \DomainException('A numeric answer is invalid.');
                if ($q['type'] === 'boolean' && !is_bool($value)) throw new \DomainException('A yes/no answer is invalid.');
                if ($q['type'] === 'select' && !in_array((string)$value, $q['options'] ?? [], true)) throw new \DomainException('A selected answer is invalid.');
                if ($q['type'] === 'text' && (!is_string($value) || mb_strlen($value) > 2000)) throw new \DomainException('A text answer is invalid.');
            }
            foreach ($schema['questions'] as $q) if (!empty($q['required']) && (!array_key_exists($q['key'],$answers) || $answers[$q['key']] === '' || $answers[$q['key']] === null)) throw new \DomainException('A required answer is missing.');
            $household = !empty($p['household_id']) ? $db->table('cims_households')->where(['id'=>(int)$p['household_id'],'status'=>'active'])->countAllResults() : 0;
            if (!empty($p['household_id']) && !$household) throw new \DomainException('The selected household is unavailable.');
            $clientUuid = trim((string)($p['client_uuid'] ?? ''));
            if ($clientUuid !== '' && !preg_match('/^[0-9a-f-]{36}$/i',$clientUuid)) throw new \DomainException('The offline response identifier is invalid.');
            if ($clientUuid !== '' && $db->table('cims_survey_responses')->where('client_uuid',$clientUuid)->countAllResults()) throw new \DomainException('This offline response was already synchronized.');
            $db->transStart();
            $db->table('cims_survey_responses')->insert(['version_id'=>(int)$assignment['version_id'],'assignment_id'=>(int)$assignment['id'],'household_id'=>!empty($p['household_id'])?(int)$p['household_id']:null,'client_uuid'=>$clientUuid ?: null,'survey_round'=>mb_substr(trim((string)($p['survey_round'] ?? '')),0,50) ?: 'Initial','status'=>'submitted','enumerator_user_id'=>$user,'submitted_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
            $responseId = (int)$db->insertID();
            foreach ($answers as $key=>$value) $db->table('cims_survey_answers')->insert(['response_id'=>$responseId,'question_key'=>$key,'answer_json'=>json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'data_type'=>$allowed[$key]['type'],'created_at'=>$now]);
            $db->transComplete();
            (new CimsAuditService($db))->record($user, 'survey.response_submitted', 'survey_response', $responseId, ['assignment_id' => (int)$assignment['id'], 'household_id' => !empty($p['household_id']) ? (int)$p['household_id'] : null]);
            $this->session->setFlashdata('notif_success','Survey response submitted for review.');
        } catch (Throwable $e) { $this->session->setFlashdata('notif_error',$e->getMessage()); }
        return redirect()->to(base_url('cims/surveys'));
    }

    public function index(string $area)
    {
        return $this->workspace($area);
    }

    public function myAssistance()
    {
        return $this->workspace('assistance', true);
    }

    private function workspace(string $area, bool $mineOnly = false)
    {
        $config = $this->config($area);
        if ($config === null) return $this->response->setStatusCode(404)->setBody('Not found');
        $db = db_connect();
        $permissions = [
            'surveyManage' => $this->can('cims.surveys.manage'), 'surveyCollect' => $this->can('cims.surveys.collect'), 'surveyReview' => $this->can('cims.surveys.review'),
            'assistanceManage' => $this->can('cims.assistance.manage'), 'assistanceApply' => $this->can('cims.assistance.apply'), 'assistanceReview' => $this->can('cims.assistance.review'),
            'assistanceApprove' => $this->can('cims.assistance.approve'), 'assistanceRelease' => $this->can('cims.assistance.release'), 'gisManage' => $this->can('cims.gis.manage'),
        ];
        $query = $db->table($config['table']);
        if ($area === 'surveys' && !$permissions['surveyReview']) $query->where('enumerator_user_id',(int)$this->session->get('userID'));
        if ($area === 'assistance' && ($mineOnly || !$permissions['assistanceReview'])) $query->where('submitted_by',(int)$this->session->get('userID'));
        if ($area === 'mapping') {
            $this->response->getCSP()->addImageSrc('https://*.tile.openstreetmap.org');
            $this->response->getCSP()->addStyleSrcAttr('unsafe-inline');
            $locations = $db->table('cims_household_locations l')
                ->select('l.*, h.household_no, h.reference_label, a.barangay_id, b.name AS barangay_name')
                ->join('cims_households h', 'h.id = l.household_id')
                ->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
                ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
                ->orderBy('l.id', 'DESC')
                ->limit(500)
                ->get()
                ->getResultArray();
            $households = $db->table('cims_households h')
                ->select('h.id, h.household_no, h.reference_label, b.name AS barangay_name')
                ->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
                ->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
                ->where('h.status', 'active')
                ->orderBy('h.id', 'DESC')
                ->limit(500)
                ->get()
                ->getResultArray();
            return view('cims/mapping', array_merge($this->data, [
                'title' => $config['title'],
                'locations' => $locations,
                'households' => $households,
                'barangays' => $db->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
                'canManage' => $permissions['gisManage'],
            ]));
        }
        $rows = $query->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $citizens = $area === 'assistance' ? $db->table('cims_citizens')->select('id, citizen_no, first_name, last_name')->where('record_status', 'active')->orderBy('last_name')->limit(500)->get()->getResultArray() : [];
        $households = in_array($area, ['surveys','assistance','mapping'], true) ? $db->table('cims_households')->select('id, household_no')->where('status', 'active')->orderBy('id', 'DESC')->limit(500)->get()->getResultArray() : [];
        $programs = $area === 'assistance' ? $db->table('cims_programs')->where('status', 'active')->orderBy('name')->get()->getResultArray() : [];
        $users = $area === 'surveys' ? $db->table('users')->select('id, fullname')->orderBy('fullname')->get()->getResultArray() : [];
        $surveys = $area === 'surveys' ? $db->table('cims_surveys s')->select('s.*,v.id AS version_id')->join('cims_survey_versions v','v.survey_id=s.id','left')->orderBy('s.id','DESC')->get()->getResultArray() : [];
        $assignments = $area === 'surveys' ? $db->table('cims_survey_assignments a')->select('a.*,s.title')->join('cims_survey_versions v','v.id=a.version_id')->join('cims_surveys s','s.id=v.survey_id')->where('a.enumerator_user_id',(int)$this->session->get('userID'))->where('a.status','assigned')->get()->getResultArray() : [];
        return view('cims/phase_workspace', array_merge($this->data, [
            'title' => $config['title'], 'area' => $area, 'config' => $config, 'rows' => $rows,
            'citizens' => $citizens, 'households' => $households, 'programs' => $programs, 'users' => $users, 'surveys' => $surveys, 'assignments' => $assignments,
            'permissions' => $permissions,
            'barangays' => $db->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
        ]));
    }

    public function create(string $area)
    {
        try {
            $config = $this->config($area);
            if ($config === null) throw new \DomainException('Unknown CIMS workspace.');
            $post = $this->request->getPost();
            $db = db_connect();
            $now = gmdate('Y-m-d H:i:s');
            if ($area === 'surveys') $this->createSurvey($post, $now);
            elseif ($area === 'assistance') $this->createAssistance($post, $now);
            elseif ($area === 'mapping') $this->createLocation($post, $now);
            else $this->createIntegrationEvent($post, $now);
            $this->session->setFlashdata('notif_success', 'Record saved.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('cims/' . $area));
    }

    public function transition(string $area, int $id, string $action)
    {
        try {
            $db = db_connect(); $actor = (int) $this->session->get('userID'); $now = gmdate('Y-m-d H:i:s');
            if ($area === 'surveys') {
                $response = $db->table('cims_survey_responses')->where('id', $id)->get()->getRowArray();
                if (!$response || $response['status'] !== 'submitted' || !in_array($action, ['approve', 'return'], true)) throw new \DomainException('This survey response cannot be reviewed.');
                $status = $action === 'approve' ? 'approved' : 'returned';
                $note = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 500);
                $db->transStart();
                $db->table('cims_survey_responses')->where('id', $id)->update(['status' => $status, 'reviewed_by' => $actor, 'review_note' => $note, 'updated_at' => $now]);
                $db->table('cims_survey_reviews')->insert(['response_id' => $id, 'reviewer_id' => $actor, 'decision' => $status, 'remarks' => $note ?: null, 'reviewed_at' => $now]);
                $db->transComplete();
                (new CimsAuditService($db))->record($actor, 'survey.response_' . $status, 'survey_response', $id, ['remarks' => $note ?: null]);
            } elseif ($area === 'assistance') {
                $application = $db->table('cims_assistance_applications')->where('id', $id)->get()->getRowArray();
                $post = $this->request->getPost(); $remarks = mb_substr(trim((string) ($post['remarks'] ?? '')), 0, 900);
                $db->transStart();
                if ($action === 'review' && $application && $application['status'] === 'submitted') {
                    if ((int)$application['submitted_by'] === $actor) throw new \DomainException('A separate reviewer must assess the application.');
                    $outcome = ($post['outcome'] ?? '') === 'eligible' ? 'eligible' : 'ineligible';
                    $db->table('cims_assistance_reviews')->insert(['application_id' => $id, 'reviewer_id' => $actor, 'outcome' => $outcome, 'findings' => $remarks ?: null, 'reviewed_at' => $now]);
                    $db->table('cims_assistance_applications')->where('id', $id)->update(['status' => $outcome === 'eligible' ? 'eligible' : 'rejected', 'updated_at' => $now]);
                } elseif ($action === 'approve' && $application && $application['status'] === 'eligible') {
                    $amount = (float) ($post['approved_amount'] ?? 0);
                    $review = $db->table('cims_assistance_reviews')->where('application_id', $id)->orderBy('id', 'DESC')->get()->getRowArray();
                    if (!$review || (int)$review['reviewer_id'] === $actor) throw new \DomainException('A separate approver must decide the reviewed application.');
                    if ($amount <= 0 || $amount > 10000000 || (!empty($application['requested_amount']) && $amount > (float)$application['requested_amount'])) throw new \DomainException('Enter an approved amount within the requested amount.');
                    $db->table('cims_assistance_approvals')->insert(['application_id' => $id, 'approver_id' => $actor, 'decision' => 'approved', 'approved_amount' => $amount, 'decision_at' => $now]);
                    $db->table('cims_assistance_applications')->where('id', $id)->update(['status' => 'approved', 'updated_at' => $now]);
                } elseif ($action === 'release' && $application && $application['status'] === 'approved') {
                    $amount = (float) ($post['amount'] ?? 0); $ref = trim((string) ($post['release_ref'] ?? '')); $received = mb_substr(trim((string) ($post['received_by'] ?? '')), 0, 160);
                    $approval = $db->table('cims_assistance_approvals')->where(['application_id' => $id, 'decision' => 'approved'])->orderBy('id', 'DESC')->get()->getRowArray();
                    $released = (float) $db->table('cims_assistance_releases')->selectSum('amount')->where('application_id', $id)->get()->getRow()->amount;
                    if (!$approval || !$ref || !$received || $amount <= 0 || $amount + $released > (float) $approval['approved_amount']) throw new \DomainException('Release details exceed the approved balance or are incomplete.');
                    $db->table('cims_assistance_releases')->insert(['application_id' => $id, 'release_ref' => $ref, 'amount' => $amount, 'released_at' => $now, 'received_by' => $received, 'acknowledgment_key' => hash('sha256', bin2hex(random_bytes(32)))]);
                    if ($amount + $released >= (float) $approval['approved_amount']) $db->table('cims_assistance_applications')->where('id', $id)->update(['status' => 'released', 'updated_at' => $now]);
                } else throw new \DomainException('This application cannot take that action.');
                $db->transComplete();
                (new CimsAuditService($db))->record($actor, 'assistance.' . $action, 'assistance_application', $id, ['status' => $db->table('cims_assistance_applications')->select('status')->where('id',$id)->get()->getRow('status')]);
            } elseif ($area === 'integrations' && $action === 'retry') {
                $db->table('cims_integration_events')->where(['id' => $id, 'status' => 'failed'])->update(['status' => 'queued', 'last_error' => null]);
                (new CimsAuditService($db))->record($actor, 'integration.event_requeued', 'integration_event', $id);
            } else throw new \DomainException('Unsupported action.');
            $this->session->setFlashdata('notif_success', 'Workflow updated.');
        } catch (Throwable $e) { $this->session->setFlashdata('notif_error', $e->getMessage()); }
        return redirect()->to(base_url('cims/' . $area));
    }

    private function createSurvey(array $p, string $now): void
    {
        $db = db_connect(); $title = trim((string) ($p['title'] ?? ''));
        $questions = json_decode((string) ($p['questions'] ?? ''), true);
        if ($title === '' || !is_array($questions) || count($questions) < 1 || count($questions) > 100) throw new \DomainException('A survey title and 1–100 valid questions are required.');
        $clean = [];
        foreach ($questions as $q) {
            if (!is_array($q) || !preg_match('/^[a-z][a-z0-9_]{1,49}$/', (string) ($q['key'] ?? '')) || trim((string) ($q['label'] ?? '')) === '' || !in_array($q['type'] ?? '', ['text','number','boolean','select'], true)) throw new \DomainException('Each question needs a unique key, label, and supported type.');
            $clean[] = ['key' => $q['key'], 'label' => mb_substr(trim($q['label']), 0, 160), 'type' => $q['type'], 'required' => !empty($q['required']), 'options' => ($q['type'] === 'select' && is_array($q['options'] ?? null)) ? array_slice(array_map('strval', $q['options']), 0, 30) : []];
        }
        if (count(array_unique(array_column($clean, 'key'))) !== count($clean)) throw new \DomainException('Question keys must be unique.');
        if (!empty($p['enumerator_user_id']) && !db_connect()->table('users')->where('id',(int)$p['enumerator_user_id'])->countAllResults()) throw new \DomainException('The selected enumerator account does not exist.');
        if (!empty($p['barangay_id']) && !db_connect()->table('cims_barangays')->where(['id'=>(int)$p['barangay_id'],'active'=>1])->countAllResults()) throw new \DomainException('The selected barangay is unavailable.');
        $db->transStart();
        $db->table('cims_surveys')->insert(['code' => 'SUR-' . strtoupper(bin2hex(random_bytes(4))), 'title' => mb_substr($title,0,160), 'description' => mb_substr(trim((string)($p['description'] ?? '')),0,2000), 'status' => 'published', 'created_by' => (int)$this->session->get('userID'), 'created_at' => $now]);
        $surveyId = (int) $db->insertID(); $schema = json_encode(['questions' => $clean], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $db->table('cims_survey_versions')->insert(['survey_id' => $surveyId, 'version_no' => 1, 'schema_json' => $schema, 'immutable_hash' => hash('sha256', $schema), 'published_at' => $now, 'created_by' => (int)$this->session->get('userID'), 'created_at' => $now]);
        $versionId = (int)$db->insertID();
        if (!empty($p['enumerator_user_id'])) {
            $db->table('cims_survey_assignments')->insert(['version_id' => $versionId, 'enumerator_user_id' => (int)$p['enumerator_user_id'], 'barangay_id' => !empty($p['barangay_id']) ? (int)$p['barangay_id'] : null, 'due_at' => !empty($p['due_at']) ? $p['due_at'] . ' 23:59:59' : null, 'status' => 'assigned', 'created_at' => $now]);
        }
        $db->transComplete();
        (new CimsAuditService($db))->record((int)$this->session->get('userID'), 'survey.published', 'survey', $surveyId, ['version_id' => $versionId, 'assigned' => !empty($p['enumerator_user_id'])]);
    }

    private function createAssistance(array $p, string $now): void
    {
        $db = db_connect(); $actor = (int)$this->session->get('userID');
        if (($p['action'] ?? '') === 'program') {
            $name = trim((string)($p['name'] ?? '')); $code = strtoupper(trim((string)($p['program_code'] ?? '')));
            if ($name === '' || !preg_match('/^[A-Z0-9_-]{2,50}$/', $code)) throw new \DomainException('Enter a program name and a 2–50 character code.');
            $office = trim((string)($p['managing_office'] ?? ''));
            if ($office === '') throw new \DomainException('A managing office is required.');
            $db->table('cims_programs')->insert(['program_code' => $code, 'name' => mb_substr($name,0,160), 'managing_office' => mb_substr($office,0,160), 'fund_source' => mb_substr(trim((string)($p['fund_source'] ?? '')),0,160) ?: null, 'status' => 'active', 'created_by' => $actor, 'created_at' => $now]);
            (new CimsAuditService($db))->record($actor, 'assistance.program_created', 'assistance_program', (int)$db->insertID(), ['program_code' => $code]); return;
        }
        $program = $db->table('cims_programs')->where(['id' => (int)($p['program_id'] ?? 0), 'status' => 'active'])->get()->getRowArray();
        if (!$program || empty($p['citizen_id']) || trim((string)($p['purpose'] ?? '')) === '') throw new \DomainException('Select an active program and citizen and provide the application purpose.');
        if (!$db->table('cims_citizens')->where(['id'=>(int)$p['citizen_id'],'record_status'=>'active'])->countAllResults()) throw new \DomainException('The selected citizen record is unavailable.');
        if (!empty($p['household_id']) && !$db->table('cims_households')->where(['id'=>(int)$p['household_id'],'status'=>'active'])->countAllResults()) throw new \DomainException('The selected household is unavailable.');
        $number = 'AS-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $db->table('cims_assistance_applications')->insert(['application_no' => $number, 'program_id' => (int)$program['id'], 'citizen_id' => (int)$p['citizen_id'], 'household_id' => !empty($p['household_id']) ? (int)$p['household_id'] : null, 'requested_amount' => is_numeric($p['requested_amount'] ?? null) && $p['requested_amount'] > 0 ? (float)$p['requested_amount'] : null, 'purpose' => mb_substr(trim($p['purpose']),0,500), 'status' => 'submitted', 'submitted_by' => $actor, 'submitted_at' => $now, 'updated_at' => $now]);
        (new CimsAuditService($db))->record($actor, 'assistance.application_submitted', 'assistance_application', (int)$db->insertID(), ['program_id' => (int)$program['id'], 'citizen_id' => (int)$p['citizen_id']]);
    }

    private function createLocation(array $p, string $now): void
    {
        $lat = filter_var($p['latitude'] ?? null, FILTER_VALIDATE_FLOAT); $lng = filter_var($p['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        if (empty($p['household_id']) || $lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) throw new \DomainException('Select a household and enter valid coordinates.');
        if (!db_connect()->table('cims_households')->where(['id'=>(int)$p['household_id'],'status'=>'active'])->countAllResults()) throw new \DomainException('The selected household is unavailable.');
        db_connect()->table('cims_household_locations')->insert(['household_id' => (int)$p['household_id'], 'latitude' => $lat, 'longitude' => $lng, 'precision_meters' => max(1,(int)($p['precision_meters'] ?? 100)), 'visibility' => 'restricted', 'recorded_by' => (int)$this->session->get('userID'), 'created_at' => $now]);
        (new CimsAuditService())->record((int)$this->session->get('userID'), 'gis.location_recorded', 'household', (int)$p['household_id'], ['precision_meters' => max(1,(int)($p['precision_meters'] ?? 100))]);
    }

    private function createIntegrationEvent(array $p, string $now): void
    {
        $source = trim((string)($p['source_system'] ?? '')); $type = trim((string)($p['event_type'] ?? '')); $direction = ($p['direction'] ?? '') === 'inbox' ? 'inbox' : 'outbox'; $raw = (string)($p['payload_json'] ?? ''); $payload = strlen($raw) <= 100000 ? json_decode($raw, true) : null;
        if (!preg_match('/^[A-Za-z0-9_.-]{2,80}$/', $source) || !preg_match('/^[A-Za-z0-9_.-]{2,100}$/', $type) || !is_array($payload)) throw new \DomainException('Provide a valid source, event type, and JSON object payload.');
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        db_connect()->table('cims_integration_events')->insert(['event_uuid' => sprintf('%s-%s-%s-%s-%s', bin2hex(random_bytes(4)),bin2hex(random_bytes(2)),bin2hex(random_bytes(2)),bin2hex(random_bytes(2)),bin2hex(random_bytes(6))), 'direction' => $direction, 'source_system' => $source, 'event_type' => $type, 'payload_json' => $json, 'payload_hash' => hash('sha256',$json), 'status' => 'queued', 'attempts' => 0, 'created_at' => $now]);
        (new CimsAuditService())->record((int)$this->session->get('userID'), 'integration.event_queued', 'integration_event', (int)db_connect()->insertID(), ['direction' => $direction, 'source_system' => $source, 'event_type' => $type, 'payload_hash' => hash('sha256',$json)]);
    }

    private function config(string $area): ?array
    {
        return [
            'surveys' => ['title'=>'Field Surveys','table'=>'cims_survey_responses','permission'=>'cims.surveys.manage','columns'=>['id','version_id','household_id','survey_round','status','enumerator_user_id','submitted_at']],
            'assistance' => ['title'=>'Social Assistance','table'=>'cims_assistance_applications','permission'=>'cims.assistance.apply','columns'=>['id','application_no','program_id','citizen_id','requested_amount','status','submitted_at']],
            'mapping' => ['title'=>'Household Mapping','table'=>'cims_household_locations','permission'=>'cims.gis.view','columns'=>['id','household_id','latitude','longitude','precision_meters','visibility','created_at']],
            'integrations' => ['title'=>'Integration Gateway','table'=>'cims_integration_events','permission'=>'cims.integration.manage','columns'=>['id','event_uuid','direction','source_system','event_type','payload_hash','status','attempts','created_at']],
        ][$area] ?? null;
    }

    private function can(string $permission): bool
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return db_connect()->table('cims_role_permissions rp')->join('cims_permissions p','p.id=rp.permission_id')->whereIn('rp.role_id',$roleIds)->where('p.permission_code',$permission)->countAllResults() > 0;
    }
}
