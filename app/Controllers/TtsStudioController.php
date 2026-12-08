<?php

namespace App\Controllers;

use App\Config\TtsConfig;
use App\Filters\TtsPermissionFilter;
use App\Libraries\Tts\KokoroLocalAdapter;
use App\Libraries\Tts\PiperCliAdapter;
use App\Models\Tts\TtsGenerationModel;
use App\Models\Tts\TtsPronunciationModel;
use App\Models\Tts\TtsUserQuotaModel;
use App\Models\Tts\TtsVoicePresetModel;
use Config\Database;

class TtsStudioController extends BaseController
{
    public function index(): string
    {
        $userId      = (int) ($this->session->get('userID') ?? 0);
        $config      = new TtsConfig();
        $settings    = $config->getRuntimeSettings();
        $presetModel = new TtsVoicePresetModel();
        $genModel    = new TtsGenerationModel();
        $quotaModel  = new TtsUserQuotaModel();

        $kokoro = new KokoroLocalAdapter($config);
        $piper  = new PiperCliAdapter($config);

        $userQuota   = $quotaModel->find($userId);
        $dailyLimit  = (int) ($userQuota['daily_char_limit'] ?? $settings['tts_default_daily_quota'] ?? 50000);
        $dailyUsed   = $genModel->getUserDailyCharUsage($userId);
        $activeJobs  = $genModel->getUserActiveJobCount($userId);
        $maxReqChars = (int) ($userQuota['max_request_chars'] ?? $settings['tts_max_request_chars'] ?? 25000);

        $recentHistory = $genModel
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll(25);

        return view('tts/studio', array_merge($this->data, [
            'title'          => 'Voice Synthesis Studio',
            'segment'        => 'tts',
            'subsegment'     => '',
            'settings'       => $settings,
            'presets'        => $presetModel->getAccessibleForUser($userId),
            'kokoroVoices'   => $kokoro->listVoices(),
            'piperVoices'    => $piper->listVoices(),
            'dailyLimit'     => $dailyLimit,
            'dailyUsed'      => $dailyUsed,
            'activeJobs'     => $activeJobs,
            'maxRequestChars' => $maxReqChars,
            'recentHistory'  => $recentHistory,
            'permissions'    => TtsPermissionFilter::resolveUserPermissions(),
        ]));
    }

    public function pronunciations(): string
    {
        $userId = (int) ($this->session->get('userID') ?? 0);
        $model  = new TtsPronunciationModel();

        $globalRules = $model->where('user_id', null)
            ->orderBy('priority_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $personalRules = $model->where('user_id', $userId)
            ->orderBy('priority_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        return view('tts/pronunciations', array_merge($this->data, [
            'title'         => 'Pronunciation Lexicon',
            'segment'       => 'tts',
            'subsegment'    => 'pronunciations',
            'globalRules'   => $globalRules,
            'personalRules' => $personalRules,
            'permissions'   => TtsPermissionFilter::resolveUserPermissions(),
        ]));
    }

    public function settings(): string
    {
        $config   = new TtsConfig();
        $settings = $config->getRuntimeSettings();

        $roles = [];
        try {
            $db = Database::connect();
            if ($db->tableExists('user_role')) {
                $roles = $db->table('user_role')->select('id, role_name')->orderBy('id', 'ASC')->get()->getResultArray();
            }
        } catch (\Throwable) {
        }

        $roleMap = json_decode((string) ($settings['tts_role_permission_map'] ?? '{}'), true);
        if (! is_array($roleMap)) {
            $roleMap = [];
        }

        return view('tts/settings', array_merge($this->data, [
            'title'       => 'TTS Engine & Quota Settings',
            'segment'     => 'tts',
            'subsegment'  => 'settings',
            'settings'    => $settings,
            'systemRoles' => $roles,
            'roleMap'     => $roleMap,
            'permissions' => TtsPermissionFilter::resolveUserPermissions(),
        ]));
    }
}
