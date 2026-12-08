<?php

namespace App\Controllers;

use App\Libraries\Freepbx\AmiOriginateClient;
use App\Libraries\Freepbx\BroadcastReportExporter;
use App\Libraries\Freepbx\CdrSyncService;
use App\Libraries\Freepbx\FreepbxClient;
use App\Libraries\Freepbx\PbxSoundDeployer;
use App\Libraries\Freepbx\PrivacyMaskingHelper;
use App\Libraries\Freepbx\TtsSynthesizerService;
use App\Models\PbxBroadcastCampaignModel;
use App\Models\PbxBroadcastRecipientModel;
use App\Models\PbxCallLogModel;
use App\Models\PbxDepartmentMappingModel;
use App\Models\PbxPermissionModel;
use App\Models\PbxSettingModel;
use App\Models\PbxTtsPromptModel;
use App\Models\PbxUserExtensionModel;
use Config\Freepbx as FreepbxConfig;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class PbxAdminController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if ($request instanceof IncomingRequest && $request->isAJAX()) {
            $this->response->setHeader(csrf_header(), csrf_hash());
        }
    }

    public function saveSettings()
    {
        $settings = new PbxSettingModel();
        $userId = (int) (session()->get('userID') ?? 0);
        $post = $this->request->getPost();

        $batch = [
            // Connection & Auth
            'master_enabled'  => ['group' => 'connection', 'value' => ! empty($post['master_enabled']), 'type' => 'bool'],
            'base_url'        => ['group' => 'connection', 'value' => trim((string) ($post['base_url'] ?? '')), 'type' => 'string'],
            'oauth_token_url' => ['group' => 'connection', 'value' => trim((string) ($post['oauth_token_url'] ?? '')), 'type' => 'string'],
            'graphql_url'     => ['group' => 'connection', 'value' => trim((string) ($post['graphql_url'] ?? '')), 'type' => 'string'],
            'oauth_scopes'    => ['group' => 'connection', 'value' => trim((string) ($post['oauth_scopes'] ?? '')), 'type' => 'string'],
            'client_id'       => ['group' => 'connection', 'value' => trim((string) ($post['client_id'] ?? '')), 'type' => 'string'],
            'client_secret'   => ['group' => 'connection', 'value' => (string) ($post['client_secret'] ?? ''), 'type' => 'encrypted'],
            'verify_ssl'      => ['group' => 'connection', 'value' => ! empty($post['verify_ssl']), 'type' => 'bool'],
            'http_timeout'    => ['group' => 'connection', 'value' => max(1, (int) ($post['http_timeout'] ?? 4)), 'type' => 'int'],
            'ami_host'        => ['group' => 'connection', 'value' => trim((string) ($post['ami_host'] ?? '')), 'type' => 'string'],
            'ami_port'        => ['group' => 'connection', 'value' => max(1, (int) ($post['ami_port'] ?? 5038)), 'type' => 'int'],
            'ami_user'        => ['group' => 'connection', 'value' => trim((string) ($post['ami_user'] ?? '')), 'type' => 'string'],
            'ami_secret'      => ['group' => 'connection', 'value' => (string) ($post['ami_secret'] ?? ''), 'type' => 'encrypted'],
            'pbx_timezone'    => ['group' => 'connection', 'value' => trim((string) ($post['pbx_timezone'] ?? 'Asia/Manila')), 'type' => 'string'],

            // Routing & CDR Sync
            'cdr_sync_enabled'     => ['group' => 'routing', 'value' => ! empty($post['cdr_sync_enabled']), 'type' => 'bool'],
            'cdr_lookback_minutes' => ['group' => 'routing', 'value' => max(1, (int) ($post['cdr_lookback_minutes'] ?? 5)), 'type' => 'int'],
            'recordings_base_path' => ['group' => 'routing', 'value' => trim((string) ($post['recordings_base_path'] ?? '/var/spool/asterisk/monitor')), 'type' => 'string'],

            // Webhooks
            'webhook_enabled'       => ['group' => 'webhooks', 'value' => ! empty($post['webhook_enabled']), 'type' => 'bool'],
            'webhook_secret'        => ['group' => 'webhooks', 'value' => (string) ($post['webhook_secret'] ?? ''), 'type' => 'encrypted'],
            'webhook_allowed_ips'   => ['group' => 'webhooks', 'value' => trim((string) ($post['webhook_allowed_ips'] ?? '192.168.10.45')), 'type' => 'string'],
            'screenpop_transport'   => ['group' => 'webhooks', 'value' => in_array(($post['screenpop_transport'] ?? 'sse'), ['sse', 'poll'], true) ? $post['screenpop_transport'] : 'sse', 'type' => 'string'],
            'screenpop_ttl_seconds' => ['group' => 'webhooks', 'value' => max(10, (int) ($post['screenpop_ttl_seconds'] ?? 45)), 'type' => 'int'],

            // TTS & SFTP
            'tts_engine'             => ['group' => 'tts', 'value' => trim((string) ($post['tts_engine'] ?? 'local_piper')), 'type' => 'string'],
            'tts_default_language'   => ['group' => 'tts', 'value' => trim((string) ($post['tts_default_language'] ?? 'fil-PH')), 'type' => 'string'],
            'tts_default_voice'      => ['group' => 'tts', 'value' => trim((string) ($post['tts_default_voice'] ?? 'fil-PH-Standard-A')), 'type' => 'string'],
            'tts_api_endpoint'       => ['group' => 'tts', 'value' => trim((string) ($post['tts_api_endpoint'] ?? '')), 'type' => 'string'],
            'tts_api_key'            => ['group' => 'tts', 'value' => (string) ($post['tts_api_key'] ?? ''), 'type' => 'encrypted'],
            'tts_sftp_host'          => ['group' => 'tts', 'value' => trim((string) ($post['tts_sftp_host'] ?? '192.168.10.45')), 'type' => 'string'],
            'tts_sftp_port'          => ['group' => 'tts', 'value' => max(1, (int) ($post['tts_sftp_port'] ?? 22)), 'type' => 'int'],
            'tts_sftp_user'          => ['group' => 'tts', 'value' => trim((string) ($post['tts_sftp_user'] ?? 'lgu-tts-deploy')), 'type' => 'string'],
            'tts_sftp_private_key'   => ['group' => 'tts', 'value' => (string) ($post['tts_sftp_private_key'] ?? ''), 'type' => 'encrypted'],
            'tts_sftp_remote_path'   => ['group' => 'tts', 'value' => trim((string) ($post['tts_sftp_remote_path'] ?? '/var/lib/asterisk/sounds/en/custom/lgu')), 'type' => 'string'],
            'tts_max_trunk_channels' => ['group' => 'tts', 'value' => max(1, (int) ($post['tts_max_trunk_channels'] ?? 5)), 'type' => 'int'],

            // Safeguards
            'allowed_dial_regex'           => ['group' => 'safeguards', 'value' => trim((string) ($post['allowed_dial_regex'] ?? '')), 'type' => 'string'],
            'privacy_mask_exports_default' => ['group' => 'safeguards', 'value' => ! empty($post['privacy_mask_exports_default']), 'type' => 'bool'],
            'privacy_mask_mswdo_strict'    => ['group' => 'safeguards', 'value' => ! empty($post['privacy_mask_mswdo_strict']), 'type' => 'bool'],
        ];

        $settings->saveBatch($batch, $userId > 0 ? $userId : null);
        (new PbxPermissionModel())->logAudit('settings_updated', 'pbx_settings', null, null, 'Updated FreePBX system preferences.');

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'message' => 'FreePBX settings saved.']);
        }

        session()->setFlashdata('notif_success', 'FreePBX Integration settings saved.');
        return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
    }

    public function testConnection()
    {
        $client = new FreepbxClient();
        $ami    = new AmiOriginateClient();

        $apiResult = $client->testConnection();
        $amiResult = $ami->testConnection();

        $allOk = $apiResult['oauth']['ok'] && $apiResult['graphql']['ok'] && $amiResult['ok'];

        return $this->response->setJSON([
            'success' => $allOk,
            'oauth'   => $apiResult['oauth'],
            'graphql' => $apiResult['graphql'],
            'ami'     => $amiResult,
        ]);
    }

    public function regenerateWebhookSecret()
    {
        $secret = bin2hex(random_bytes(32));
        $settings = new PbxSettingModel();
        $userId = (int) (session()->get('userID') ?? 0);
        $settings->setSetting('webhooks', 'webhook_secret', $secret, 'encrypted', $userId > 0 ? $userId : null);
        (new PbxPermissionModel())->logAudit('webhook_secret_regenerated', 'pbx_settings', null, null, 'Regenerated FreePBX webhook HMAC secret.');

        return $this->response->setJSON([
            'success' => true,
            'secret'  => $secret,
            'message' => 'New webhook secret generated and saved.',
        ]);
    }

    public function syncDirectory()
    {
        $client = new FreepbxClient();
        $ext = $client->fetchAllExtensions();
        $rg  = $client->fetchAllRingGroups();
        $q   = $client->fetchAllQueues();

        return $this->response->setJSON([
            'success'     => $ext['ok'] || $rg['ok'] || $q['ok'],
            'extensions'  => $ext['items'],
            'ring_groups' => $rg['items'],
            'queues'      => $q['items'],
            'errors'      => array_filter([$ext['error'], $rg['error'], $q['error']]),
        ]);
    }

    public function saveDepartmentMapping()
    {
        $model = new PbxDepartmentMappingModel();
        $id = (int) $this->request->getPost('id');
        $data = [
            'office_code'            => strtoupper(trim((string) $this->request->getPost('office_code'))),
            'office_name'            => trim((string) $this->request->getPost('office_name')),
            'destination_type'       => (string) $this->request->getPost('destination_type'),
            'pbx_destination_number' => trim((string) $this->request->getPost('pbx_destination_number')),
            'inbound_did'            => trim((string) $this->request->getPost('inbound_did')) ?: null,
            'failover_number'        => trim((string) $this->request->getPost('failover_number')) ?: null,
            'auto_create_ticket'     => ! empty($this->request->getPost('auto_create_ticket')) ? 1 : 0,
            'is_active'              => ! empty($this->request->getPost('is_active')) ? 1 : 0,
        ];

        try {
            if ($id > 0) {
                $model->update($id, $data);
            } else {
                $model->insert($data);
            }
            session()->setFlashdata('notif_success', 'Department PBX routing mapping saved.');
        } catch (\Throwable $e) {
            session()->setFlashdata('notif_error', 'Failed saving mapping: ' . $e->getMessage());
        }

        return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
    }

    public function deleteDepartmentMapping(int $id)
    {
        (new PbxDepartmentMappingModel())->delete($id);
        session()->setFlashdata('notif_success', 'Department routing mapping removed.');
        return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
    }

    public function saveUserExtension()
    {
        $model = new PbxUserExtensionModel();
        $userId = (int) $this->request->getPost('user_id');
        $assignedBy = (int) (session()->get('userID') ?? 0);

        if ($userId <= 0) {
            session()->setFlashdata('notif_error', 'Please select a valid staff user.');
            return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
        }

        $data = [
            'user_id'              => $userId,
            'pbx_extension'        => trim((string) $this->request->getPost('pbx_extension')),
            'office_code'          => strtoupper(trim((string) $this->request->getPost('office_code'))) ?: null,
            'caller_id_label'      => trim((string) $this->request->getPost('caller_id_label')) ?: null,
            'enable_screenpop'     => ! empty($this->request->getPost('enable_screenpop')) ? 1 : 0,
            'enable_click_to_call' => ! empty($this->request->getPost('enable_click_to_call')) ? 1 : 0,
            'is_primary_desk'      => ! empty($this->request->getPost('is_primary_desk')) ? 1 : 0,
            'assigned_by'          => $assignedBy > 0 ? $assignedBy : null,
        ];

        $existing = $model->where('user_id', $userId)->first();
        if ($existing !== null) {
            $model->update($existing['id'], $data);
        } else {
            $model->insert($data);
        }

        session()->setFlashdata('notif_success', 'Agent extension assignment saved.');
        return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
    }

    public function deleteUserExtension(int $id)
    {
        (new PbxUserExtensionModel())->delete($id);
        session()->setFlashdata('notif_success', 'Agent extension assignment removed.');
        return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
    }

    public function saveTtsPrompt()
    {
        $model = new PbxTtsPromptModel();
        $tts   = new TtsSynthesizerService();
        $userId = (int) (session()->get('userID') ?? 0);
        $id = (int) $this->request->getPost('id');

        $rawScript = trim((string) $this->request->getPost('raw_script'));
        $rate      = (float) ($this->request->getPost('speaking_rate') ?? 0.95);
        $lang      = trim((string) ($this->request->getPost('language_code') ?? 'fil-PH'));
        $voice     = trim((string) ($this->request->getPost('voice_id') ?? ''));
        $ssml      = $tts->compileSsml($rawScript, $rate);
        $hash      = $tts->computeTextHash($ssml, $lang, $voice, $rate);

        $slug = strtolower(preg_replace('/[^a-z0-9_\-]+/i', '_', trim((string) $this->request->getPost('prompt_slug'))) ?? '');
        if ($slug === '') {
            $slug = 'lgu_prompt_' . time();
        }

        $data = [
            'prompt_slug'     => $slug,
            'title'           => trim((string) $this->request->getPost('title')),
            'office_code'     => strtoupper(trim((string) $this->request->getPost('office_code'))) ?: null,
            'prompt_category' => (string) ($this->request->getPost('prompt_category') ?? 'outbound_notice'),
            'language_code'   => $lang,
            'voice_id'        => $voice ?: null,
            'speaking_rate'   => number_format($rate, 2, '.', ''),
            'raw_script'      => $rawScript,
            'compiled_ssml'   => $ssml,
            'text_hash'       => $hash,
            'updated_by'      => $userId > 0 ? $userId : null,
        ];

        if ($id > 0) {
            $existing = $model->find($id);
            if ($existing !== null && ($existing['text_hash'] ?? '') !== $hash && ($existing['deploy_status'] ?? '') === 'deployed') {
                $data['deploy_status'] = 'outdated';
            }
            $model->update($id, $data);
        } else {
            $data['deploy_status'] = 'draft';
            $data['created_by']    = $userId > 0 ? $userId : null;
            $model->insert($data);
            $id = (int) $model->getInsertID();
        }

        if (! empty($this->request->getPost('studio_generation_id'))) {
            $res = $tts->importFromStudioGeneration($id, (int) $this->request->getPost('studio_generation_id'));
            session()->setFlashdata($res['ok'] ? 'notif_success' : 'notif_error', $res['message']);
        } elseif (! empty($this->request->getPost('synthesize_now'))) {
            $res = $tts->synthesizePrompt($id);
            session()->setFlashdata($res['ok'] ? 'notif_success' : 'notif_error', $res['message']);
        } else {
            session()->setFlashdata('notif_success', 'TTS prompt saved.');
        }

        return redirect()->to(base_url('system-preferences') . '#freepbx-integration');
    }

    public function previewSsml()
    {
        $raw  = (string) ($this->request->getPost('raw_script') ?? '');
        $rate = (float) ($this->request->getPost('speaking_rate') ?? 0.95);
        $ssml = (new TtsSynthesizerService())->compileSsml($raw, $rate);

        return $this->response->setJSON(['success' => true, 'ssml' => $ssml]);
    }

    public function synthesizeTtsPrompt(int $id)
    {
        $res = (new TtsSynthesizerService())->synthesizePrompt($id);
        return $this->response->setJSON(['success' => $res['ok'], 'message' => $res['message'], 'cache_path' => $res['cache_path']]);
    }

    public function deployTtsPrompt(int $id)
    {
        $res = (new PbxSoundDeployer())->deployPrompt($id);
        return $this->response->setJSON(['success' => $res['ok'], 'message' => $res['message'], 'pbx_sound_path' => $res['pbx_sound_path']]);
    }

    public function testSftp()
    {
        $res = (new PbxSoundDeployer())->testConnection();
        return $this->response->setJSON([
            'success'    => $res['ok'],
            'latency_ms' => $res['latency_ms'],
            'message'    => $res['message'],
        ]);
    }

    public function importStudioTts(int $id)
    {
        $genId = (int) ($this->request->getPost('generation_id') ?? 0);
        $res = (new TtsSynthesizerService())->importFromStudioGeneration($id, $genId);
        return $this->response->setJSON([
            'success'    => $res['ok'],
            'cache_path' => $res['cache_path'],
            'message'    => $res['message'],
        ]);
    }

    public function previewTtsAudio(int $id)
    {
        $prompt = (new PbxTtsPromptModel())->find($id);
        if ($prompt === null || empty($prompt['local_cache_path'])) {
            return $this->response->setStatusCode(404)->setBody('Audio not synthesized yet.');
        }

        $path = ROOTPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $prompt['local_cache_path']), DIRECTORY_SEPARATOR);
        $realBase = realpath(WRITEPATH . 'pbx_tts_cache');
        $realFile = realpath($path);

        if ($realBase === false || $realFile === false || ! str_starts_with($realFile, $realBase) || ! is_file($realFile)) {
            return $this->response->setStatusCode(404)->setBody('Audio file not found.');
        }

        return $this->response
            ->setHeader('Content-Type', 'audio/wav')
            ->setHeader('Content-Length', (string) filesize($realFile))
            ->setBody((string) file_get_contents($realFile));
    }

    public function triggerCdrSync()
    {
        $res = (new CdrSyncService())->sync();
        return $this->response->setJSON([
            'success' => $res['ok'],
            'synced'  => $res['synced'],
            'message' => $res['message'],
        ]);
    }

    public function callLogs()
    {
        $userId = (int) (session()->get('userID') ?? 0);
        $permModel = new PbxPermissionModel();
        $settingModel = new PbxSettingModel();
        $callModel = new PbxCallLogModel();

        $filter = trim((string) ($this->request->getGet('filter') ?? ''));
        $office = strtoupper(trim((string) ($this->request->getGet('office') ?? '')));

        $kpi = $callModel->getKpiSummary($userId, $permModel);

        $query = $callModel->scopedForUser($userId, $permModel);
        if ($filter === 'unresolved_missed') {
            $query->whereIn('disposition', ['NO ANSWER', 'BUSY'])->where('linked_reference_id', null);
        }
        if ($office !== '') {
            $query->where('office_code', $office);
        }

        $logs = $query->orderBy('call_started_at', 'DESC')->findAll(250);

        foreach ($logs as &$log) {
            $mask = PrivacyMaskingHelper::shouldMask($log['office_code'], $permModel, $settingModel);
            $log['_is_masked']            = $mask;
            $log['display_caller_number'] = $mask ? PrivacyMaskingHelper::maskPhone($log['caller_number']) : $log['caller_number'];
            $log['display_caller_name']   = $mask ? PrivacyMaskingHelper::maskName($log['caller_name']) : $log['caller_name'];
        }
        unset($log);

        return view('admin/pbx/call_logs', array_merge($this->data, [
            'title'          => 'LGU Call Logs',
            'segment'        => 'admin',
            'subsegment'     => 'pbx/call-logs',
            'kpi'            => $kpi,
            'logs'           => $logs,
            'activeFilter'   => $filter,
            'activeOffice'   => $office,
            'canUnmask'      => $permModel->userHasAny(['pbx.pii.unmask']),
            'canPlayAudio'   => $permModel->userHasAny(['pbx.recordings.play']),
            'canOriginate'   => $permModel->userHasAny(['pbx.calls.originate']) && $settingModel->isMasterEnabled(),
            'masterEnabled'  => $settingModel->isMasterEnabled(),
            'officeMappings' => (new PbxDepartmentMappingModel())->getActiveMappings(),
        ]));
    }

    public function callThread(string $linkedId)
    {
        $userId = (int) (session()->get('userID') ?? 0);
        $permModel = new PbxPermissionModel();
        $settingModel = new PbxSettingModel();

        $legs = (new PbxCallLogModel())
            ->scopedForUser($userId, $permModel)
            ->where('pbx_linkedid', $linkedId)
            ->orderBy('call_started_at', 'ASC')
            ->findAll();

        foreach ($legs as &$leg) {
            $mask = PrivacyMaskingHelper::shouldMask($leg['office_code'], $permModel, $settingModel);
            $leg['caller_number'] = $mask ? PrivacyMaskingHelper::maskPhone($leg['caller_number']) : $leg['caller_number'];
            $leg['caller_name']   = $mask ? PrivacyMaskingHelper::maskName($leg['caller_name']) : $leg['caller_name'];
        }
        unset($leg);

        return $this->response->setJSON(['success' => true, 'legs' => $legs]);
    }

    public function revealCallLog(int $id)
    {
        $userId = (int) (session()->get('userID') ?? 0);
        $permModel = new PbxPermissionModel();

        if (! $permModel->userHasAny(['pbx.pii.unmask'])) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Missing pbx.pii.unmask permission.']);
        }

        $log = (new PbxCallLogModel())->scopedForUser($userId, $permModel)->find($id);
        if ($log === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Call log not found.']);
        }

        $permModel->logAudit('pii_reveal', 'call_log', $id, $log['office_code'], 'Revealed caller PII in Call Logs viewer.');

        return $this->response->setJSON([
            'success'       => true,
            'caller_number' => $log['caller_number'],
            'caller_name'   => $log['caller_name'],
        ]);
    }

    public function linkCallCase(int $id)
    {
        $userId = (int) (session()->get('userID') ?? 0);
        $permModel = new PbxPermissionModel();
        $callModel = new PbxCallLogModel();

        $log = $callModel->scopedForUser($userId, $permModel)->find($id);
        if ($log === null) {
            session()->setFlashdata('notif_error', 'Call log not found.');
            return redirect()->to(base_url('admin/pbx/call-logs'));
        }

        $refType = trim((string) $this->request->getPost('linked_reference_type'));
        $refId   = (int) $this->request->getPost('linked_reference_id');
        if ($refType === '' || $refId <= 0) {
            session()->setFlashdata('notif_error', 'Reference type and ID are required.');
            return redirect()->to(base_url('admin/pbx/call-logs'));
        }

        $callModel->update($id, [
            'linked_reference_type' => $refType,
            'linked_reference_id'   => $refId,
            'handled_by_user_id'    => $log['handled_by_user_id'] ?: ($userId > 0 ? $userId : null),
        ]);
        $permModel->logAudit('call_linked_case', 'call_log', $id, $log['office_code'], "Linked to {$refType}#{$refId}");

        session()->setFlashdata('notif_success', "Call linked to {$refType} #{$refId}.");
        return redirect()->to(base_url('admin/pbx/call-logs'));
    }

    public function streamRecording(int $id)
    {
        $userId = (int) (session()->get('userID') ?? 0);
        $permModel = new PbxPermissionModel();
        $settingModel = new PbxSettingModel();

        $log = (new PbxCallLogModel())->scopedForUser($userId, $permModel)->find($id);
        if ($log === null || empty($log['recording_file'])) {
            return $this->response->setStatusCode(404)->setBody('Recording not found.');
        }

        $baseDir = rtrim((string) $settingModel->getValue('recordings_base_path', '/var/spool/asterisk/monitor'), '/\\');
        $rel = ltrim(str_replace(['..', "\0"], '', (string) $log['recording_file']), '/\\');
        $fullPath = $baseDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);

        $realBase = realpath($baseDir);
        $realFile = realpath($fullPath);

        if ($realBase === false || $realFile === false || ! str_starts_with($realFile, $realBase) || ! is_file($realFile)) {
            return $this->response->setStatusCode(404)->setBody('Recording file unavailable on storage.');
        }

        $size = filesize($realFile);
        $ext = strtolower(pathinfo($realFile, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'mp3'  => 'audio/mpeg',
            'ogg'  => 'audio/ogg',
            default => 'audio/wav',
        };

        $rangeHeader = $this->request->getHeaderLine('Range');
        $start = 0;
        $end = $size - 1;
        $status = 200;

        if (preg_match('/bytes=(\d*)-(\d*)/', $rangeHeader, $m)) {
            $status = 206;
            if ($m[1] !== '') {
                $start = (int) $m[1];
            }
            if ($m[2] !== '') {
                $end = min($end, (int) $m[2]);
            }
            if ($start > $end || $start >= $size) {
                return $this->response->setStatusCode(416)->setHeader('Content-Range', "bytes */{$size}");
            }
        }

        $length = ($end - $start) + 1;
        $fh = fopen($realFile, 'rb');
        fseek($fh, $start);
        $chunk = fread($fh, $length);
        fclose($fh);

        $resp = $this->response
            ->setStatusCode($status)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Accept-Ranges', 'bytes')
            ->setHeader('Content-Length', (string) $length)
            ->setHeader('Cache-Control', 'private, no-store');

        if ($status === 206) {
            $resp->setHeader('Content-Range', "bytes {$start}-{$end}/{$size}");
        }

        return $resp->setBody($chunk === false ? '' : $chunk);
    }

    public function broadcasts()
    {
        $campaignModel  = new PbxBroadcastCampaignModel();
        $recipientModel = new PbxBroadcastRecipientModel();
        $promptModel    = new PbxTtsPromptModel();
        $settingModel   = new PbxSettingModel();
        $cfg            = config(FreepbxConfig::class);

        $campaigns = $campaignModel->orderBy('id', 'DESC')->findAll(100);
        $activeChannels = $recipientModel->where('queue_status', 'dialing')->countAllResults();
        $maxChannels = max(1, (int) $settingModel->getValue('tts_max_trunk_channels', 5));

        return view('admin/pbx/broadcasts', array_merge($this->data, [
            'title'          => 'TTS Broadcast Campaigns',
            'segment'        => 'admin',
            'subsegment'     => 'pbx/broadcasts',
            'campaigns'      => $campaigns,
            'prompts'        => $promptModel->getDeployedPrompts(),
            'barangays'      => $cfg->paeteBarangays,
            'activeChannels' => $activeChannels,
            'maxChannels'    => $maxChannels,
            'masterEnabled'  => $settingModel->isMasterEnabled(),
            'canUnmask'      => (new PbxPermissionModel())->userHasAny(['pbx.pii.unmask']),
            'offices'        => $this->ApplicationModel->getOffices(true),
        ]));
    }

    public function createBroadcast()
    {
        $campaignModel  = new PbxBroadcastCampaignModel();
        $recipientModel = new PbxBroadcastRecipientModel();
        $ami            = new AmiOriginateClient();
        $userId         = (int) (session()->get('userID') ?? 0);

        $title      = trim((string) $this->request->getPost('title'));
        $officeCode = strtoupper(trim((string) $this->request->getPost('office_code')));
        $promptId   = (int) $this->request->getPost('tts_prompt_id');

        if ($title === '' || $officeCode === '' || $promptId <= 0) {
            session()->setFlashdata('notif_error', 'Title, office, and deployed TTS prompt are required.');
            return redirect()->to(base_url('admin/pbx/broadcasts'));
        }

        $scheduledAt = trim((string) $this->request->getPost('scheduled_at'));
        $status = $scheduledAt !== '' ? 'scheduled' : (! empty($this->request->getPost('start_immediately')) ? 'running' : 'draft');

        $campaignId = (int) $campaignModel->insert([
            'campaign_code'        => 'BCAST-' . date('Ymd-His'),
            'office_code'          => $officeCode,
            'title'                => $title,
            'tts_prompt_id'        => $promptId,
            'callback_extension'   => trim((string) $this->request->getPost('callback_extension')) ?: null,
            'repeat_count'         => max(1, min(5, (int) ($this->request->getPost('repeat_count') ?? 2))),
            'max_concurrent_calls' => max(1, min(10, (int) ($this->request->getPost('max_concurrent_calls') ?? 3))),
            'max_retries'          => max(0, min(5, (int) ($this->request->getPost('max_retries') ?? 2))),
            'retry_delay_minutes'  => max(1, (int) ($this->request->getPost('retry_delay_minutes') ?? 10)),
            'status'               => $status,
            'scheduled_at'         => $scheduledAt !== '' ? date('Y-m-d H:i:s', strtotime($scheduledAt)) : null,
            'created_by'           => $userId > 0 ? $userId : null,
            'approved_by'          => $userId > 0 ? $userId : null,
        ], true);

        $rows = [];
        $quickList = trim((string) $this->request->getPost('quick_recipients'));
        $defaultBrgy = trim((string) $this->request->getPost('default_barangay')) ?: null;
        if ($quickList !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $quickList) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = array_map('trim', explode(',', $line));
                $phone = $ami->normalizeDialString($parts[0] ?? '');
                if ($ami->isAllowedNumber($phone)) {
                    $rows[] = [
                        'campaign_id'    => $campaignId,
                        'phone_number'   => $phone,
                        'recipient_name' => $parts[1] ?? null,
                        'barangay_code'  => $parts[2] ?? $defaultBrgy,
                        'queue_status'   => 'pending',
                    ];
                }
            }
        }

        $csvFile = $this->request->getFile('recipients_csv');
        if ($csvFile && $csvFile->isValid() && ! $csvFile->hasMoved()) {
            $fh = fopen($csvFile->getTempName(), 'r');
            if ($fh !== false) {
                $lineIdx = 0;
                while (($cols = fgetcsv($fh)) !== false) {
                    $lineIdx++;
                    $phone = $ami->normalizeDialString((string) ($cols[0] ?? ''));
                    if ($lineIdx === 1 && ! $ami->isAllowedNumber($phone)) {
                        continue;
                    }
                    if ($ami->isAllowedNumber($phone)) {
                        $rows[] = [
                            'campaign_id'    => $campaignId,
                            'phone_number'   => $phone,
                            'recipient_name' => trim((string) ($cols[1] ?? '')) ?: null,
                            'barangay_code'  => trim((string) ($cols[2] ?? '')) ?: $defaultBrgy,
                            'queue_status'   => 'pending',
                        ];
                    }
                }
                fclose($fh);
            }
        }

        $selectedBrgys = (array) ($this->request->getPost('barangays') ?? []);
        if ($selectedBrgys !== [] && $rows === []) {
            $db = db_connect();
            if ($db->tableExists('cims_citizens')) {
                $citizens = $db->table('cims_citizens')
                    ->select('full_name, contact_number, barangay')
                    ->whereIn('barangay', $selectedBrgys)
                    ->where('contact_number IS NOT NULL', null, false)
                    ->limit(500)
                    ->get()
                    ->getResultArray();
                foreach ($citizens as $c) {
                    $phone = $ami->normalizeDialString((string) ($c['contact_number'] ?? ''));
                    if ($ami->isAllowedNumber($phone)) {
                        $rows[] = [
                            'campaign_id'    => $campaignId,
                            'phone_number'   => $phone,
                            'recipient_name' => $c['full_name'] ?? null,
                            'barangay_code'  => $c['barangay'] ?? null,
                            'queue_status'   => 'pending',
                        ];
                    }
                }
            }
        }

        if ($rows !== []) {
            $recipientModel->insertBatch($rows);
        }
        $campaignModel->refreshCounters($campaignId);

        session()->setFlashdata('notif_success', 'Broadcast campaign created with ' . count($rows) . ' recipient(s).');
        return redirect()->to(base_url('admin/pbx/broadcasts'));
    }

    public function broadcastAction(int $id, string $action)
    {
        $model = new PbxBroadcastCampaignModel();
        $campaign = $model->find($id);
        if ($campaign === null) {
            return redirect()->to(base_url('admin/pbx/broadcasts'));
        }

        $next = match ($action) {
            'start', 'resume' => 'running',
            'pause'           => 'paused',
            'cancel'          => 'cancelled',
            default           => null,
        };

        if ($next !== null) {
            $model->update($id, ['status' => $next]);
            if ($next === 'cancelled') {
                (new PbxBroadcastRecipientModel())
                    ->where('campaign_id', $id)
                    ->where('queue_status', 'pending')
                    ->set(['queue_status' => 'cancelled'])
                    ->update();
                $model->refreshCounters($id);
            }
            session()->setFlashdata('notif_success', 'Campaign status updated to ' . ucfirst($next) . '.');
        }

        return redirect()->to(base_url('admin/pbx/broadcasts'));
    }

    public function exportBroadcastPdf(int $id)
    {
        $unmasked = $this->request->getGet('unmasked') === '1';
        $pdf = (new BroadcastReportExporter())->renderPdf($id, $unmasked);
        if ($pdf === null) {
            return $this->response->setStatusCode(404)->setBody('Campaign not found.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="broadcast_after_action_' . $id . '.pdf"')
            ->setBody($pdf);
    }

    public function exportBroadcastExcel(int $id)
    {
        $unmasked = $this->request->getGet('unmasked') === '1';
        $xlsx = (new BroadcastReportExporter())->renderExcel($id, $unmasked);
        if ($xlsx === null) {
            return $this->response->setStatusCode(404)->setBody('Campaign not found.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="broadcast_report_' . $id . '.xlsx"')
            ->setBody($xlsx);
    }
}
