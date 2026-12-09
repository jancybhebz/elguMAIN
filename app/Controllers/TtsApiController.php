<?php

namespace App\Controllers;

use App\Config\TtsConfig;
use App\Filters\TtsPermissionFilter;
use App\Libraries\Tts\AudioPostProcessor;
use App\Libraries\Tts\KokoroLocalAdapter;
use App\Libraries\Tts\PiperCliAdapter;
use App\Libraries\Tts\TextChunkerService;
use App\Models\Tts\TtsAuditLogModel;
use App\Models\Tts\TtsGenerationModel;
use App\Models\Tts\TtsJobChunkModel;
use App\Models\Tts\TtsPronunciationModel;
use App\Models\Tts\TtsSettingModel;
use App\Models\Tts\TtsUserQuotaModel;
use App\Models\Tts\TtsVoicePresetModel;
use App\Validation\TtsRules;
use CodeIgniter\HTTP\ResponseInterface;

class TtsApiController extends BaseController
{
    public function synthesize(): ResponseInterface
    {
        if (! $this->checkRateLimit('tts_synth', 30, 60)) {
            return $this->jsonError('RATE_LIMITED', 'Too many synthesis requests. Please wait a moment.', 429);
        }

        $userId = (int) ($this->session->get('userID') ?? 0);
        $input  = $this->getJsonOrPost();
        $rules  = new TtsRules();

        $rawText         = trim((string) ($input['text'] ?? ''));
        $engine          = in_array(($input['engine_driver'] ?? 'kokoro'), ['kokoro', 'piper'], true)
            ? (string) $input['engine_driver']
            : 'kokoro';
        $voiceCode       = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) ($input['voice_code'] ?? 'af_heart')) ?: 'af_heart';
        $speechRate      = (string) ($input['speech_rate'] ?? '1.00');
        $pitchShift      = (string) ($input['pitch_shift'] ?? '0.0');
        $pauseMultiplier = (string) ($input['pause_multiplier'] ?? '1.0');
        $tailPaddingMs   = (string) ($input['tail_padding_ms'] ?? '250');
        $format          = in_array(($input['file_format'] ?? 'mp3_128'), ['mp3_128', 'mp3_192', 'wav_24k'], true)
            ? (string) $input['file_format']
            : 'mp3_128';
        $loudnorm        = ! empty($input['loudnorm']);
        $presetId        = ! empty($input['preset_id']) ? (int) $input['preset_id'] : null;

        if ($rawText === '') {
            return $this->jsonError('VALIDATION_ERROR', 'Input text is required.', 422);
        }

        $err = null;
        if (! $rules->valid_speech_rate($speechRate, $err)
            || ! $rules->valid_pitch_shift($pitchShift, $err)
            || ! $rules->valid_pause_multiplier($pauseMultiplier, $err)
            || ! $rules->valid_tail_padding($tailPaddingMs, $err)) {
            return $this->jsonError('VALIDATION_ERROR', (string) $err, 422);
        }

        $config   = new TtsConfig();
        $settings = $config->getRuntimeSettings();

        $quotaModel  = new TtsUserQuotaModel();
        $genModel    = new TtsGenerationModel();
        $userQuota   = $quotaModel->find($userId);
        $maxReqChars = (int) ($userQuota['max_request_chars'] ?? $settings['tts_max_request_chars'] ?? 25000);
        $dailyLimit  = (int) ($userQuota['daily_char_limit'] ?? $settings['tts_default_daily_quota'] ?? 50000);
        $maxConcJobs = (int) ($userQuota['max_concurrent_jobs'] ?? 3);

        $charCount = mb_strlen($rawText);
        if ($charCount > $maxReqChars) {
            return $this->jsonError('CHAR_LIMIT_EXCEEDED', "Text length ({$charCount}) exceeds maximum allowed ({$maxReqChars}).", 422);
        }

        $chunker        = new TextChunkerService();
        $normResult     = $chunker->normalizeText($rawText, $userId);
        $normalizedText = $normResult['normalized_text'];

        $paramsArray = [
            'engine'           => $engine,
            'voice'            => $voiceCode,
            'rate'             => number_format((float) $speechRate, 2, '.', ''),
            'pitch'            => number_format((float) $pitchShift, 1, '.', ''),
            'pause_multiplier' => number_format((float) $pauseMultiplier, 2, '.', ''),
            'tail_padding_ms'  => (int) $tailPaddingMs,
            'format'           => $format,
            'loudnorm'         => $loudnorm ? 1 : 0,
        ];
        $textSha256   = hash('sha256', $normalizedText);
        $paramsHash   = hash('sha256', json_encode($paramsArray));

        // Deduplication cache check (exempt from daily character quota deduction)
        $cacheHit = $genModel->findCacheHit($textSha256, $paramsHash);
        if ($cacheHit !== null && ! empty($cacheHit['file_relative_path'])) {
            $cachedAbs = $config->getStoragePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $cacheHit['file_relative_path']);
            if (is_file($cachedAbs)) {
                (new TtsAuditLogModel())->recordEvent(
                    (string) $cacheHit['uuid'],
                    'synthesis.cache_hit',
                    $userId,
                    'user',
                    'tts_generations',
                    (int) $cacheHit['id'],
                    ['chars' => $charCount],
                    $this->request->getIPAddress()
                );

                return $this->jsonOk([
                    'uuid'             => $cacheHit['uuid'],
                    'mode'             => 'cache_hit',
                    'status'           => 'completed',
                    'duration_seconds' => (float) $cacheHit['duration_seconds'],
                    'file_size_bytes'  => (int) $cacheHit['file_size_bytes'],
                    'stream_url'       => base_url('tts/stream/' . $cacheHit['uuid']),
                    'download_url'     => base_url('tts/download/' . $cacheHit['uuid']),
                    'quota_deducted'   => false,
                ]);
            }
        }

        // Enforce daily quota & concurrent job limit
        $dailyUsed = $genModel->getUserDailyCharUsage($userId);
        if (($dailyUsed + $charCount) > $dailyLimit) {
            return $this->jsonError('QUOTA_EXCEEDED', "Daily character quota exceeded ({$dailyUsed}/{$dailyLimit} used).", 429);
        }

        $syncThreshold = (int) ($settings['tts_sync_threshold_chars'] ?? 400);
        $isSync        = mb_strlen($normalizedText) <= $syncThreshold && TtsPermissionFilter::userHasPermission('tts.synthesize.sync');

        if (! $isSync) {
            if (! TtsPermissionFilter::userHasPermission('tts.synthesize.queue')) {
                return $this->jsonError('FORBIDDEN', 'You do not have permission to queue long-form TTS jobs.', 403);
            }
            $activeJobs = $genModel->getUserActiveJobCount($userId);
            if ($activeJobs >= $maxConcJobs) {
                return $this->jsonError('CONCURRENT_LIMIT', "Maximum concurrent queued jobs ({$maxConcJobs}) reached.", 429);
            }
        }

        $uuid = $this->generateUuidV4();

        if ($isSync) {
            $tmpDir = $config->getTmpPath() . DIRECTORY_SEPARATOR . $uuid;
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }
            $rawWav = $tmpDir . DIRECTORY_SEPARATOR . 'sync_raw.wav';

            $adapter = $engine === 'piper'
                ? new PiperCliAdapter($config)
                : new KokoroLocalAdapter($config, new PiperCliAdapter($config));

            $cleanText = (string) preg_replace('/\[pause:\d+ms\]/i', ' ', $normalizedText);
            $synthRes  = $adapter->synthesize($cleanText, $voiceCode, (float) $speechRate, $rawWav);

            if (! $synthRes['success']) {
                $this->rrmdir($tmpDir);
                return $this->jsonError('SYNTHESIS_FAILED', (string) ($synthRes['error'] ?? 'Engine synthesis failed.'), 502);
            }

            try {
                $processor = new AudioPostProcessor($config);
                $mastered  = $processor->processSingle(
                    $rawWav,
                    $uuid,
                    $format,
                    (float) $pitchShift,
                    (int) $tailPaddingMs,
                    $loudnorm
                );
            } catch (\Throwable $e) {
                $this->rrmdir($tmpDir);
                return $this->jsonError('AUDIO_PROCESSING_FAILED', $e->getMessage(), 500);
            }

            $this->rrmdir($tmpDir);

            $genId = $genModel->insert([
                'uuid'               => $uuid,
                'user_id'            => $userId,
                'preset_id'          => $presetId,
                'engine_driver'      => $synthRes['engine'],
                'voice_code'         => $synthRes['voice_code'],
                'input_text'         => $rawText,
                'normalized_text'    => $normalizedText,
                'text_sha256'        => $textSha256,
                'parameters_hash'    => $paramsHash,
                'file_relative_path' => $mastered['file_relative_path'],
                'file_format'        => $format,
                'file_size_bytes'    => $mastered['file_size_bytes'],
                'duration_seconds'   => $mastered['duration_seconds'],
                'total_chunks'       => 1,
                'completed_chunks'   => 1,
                'status'             => 'completed',
            ], true);

            (new TtsAuditLogModel())->recordEvent(
                $uuid,
                'synthesis.sync_completed',
                $userId,
                'user',
                'tts_generations',
                (int) $genId,
                ['engine' => $synthRes['engine'], 'failover' => $synthRes['failover'] ?? false, 'chars' => $charCount],
                $this->request->getIPAddress()
            );

            return $this->jsonOk([
                'uuid'             => $uuid,
                'mode'             => 'sync',
                'status'           => 'completed',
                'engine_used'      => $synthRes['engine'],
                'failover'         => $synthRes['failover'] ?? false,
                'duration_seconds' => $mastered['duration_seconds'],
                'file_size_bytes'  => $mastered['file_size_bytes'],
                'stream_url'       => base_url('tts/stream/' . $uuid),
                'download_url'     => base_url('tts/download/' . $uuid),
                'quota_deducted'   => true,
            ]);
        }

        // Queued path
        $targetChars = (int) ($settings['tts_chunk_target_chars'] ?? 380);
        $chunks      = $chunker->chunkText($normalizedText, $targetChars, (float) $pauseMultiplier, (int) $tailPaddingMs);
        if ($chunks === []) {
            return $this->jsonError('CHUNKING_FAILED', 'No speakable chunks generated from input.', 422);
        }

        $genId = $genModel->insert([
            'uuid'             => $uuid,
            'user_id'          => $userId,
            'preset_id'        => $presetId,
            'engine_driver'    => $engine,
            'voice_code'       => $voiceCode,
            'input_text'       => $rawText,
            'normalized_text'  => $normalizedText,
            'text_sha256'      => $textSha256,
            'parameters_hash'  => $paramsHash,
            'file_format'      => $format,
            'total_chunks'     => count($chunks),
            'completed_chunks' => 0,
            'status'           => 'queued',
            'error_message'    => json_encode([
                'speech_rate'     => (float) $speechRate,
                'pitch_shift'     => (float) $pitchShift,
                'tail_padding_ms' => (int) $tailPaddingMs,
                'loudnorm'        => $loudnorm,
            ]),
        ], true);

        $chunkModel = new TtsJobChunkModel();
        $now        = date('Y-m-d H:i:s');
        foreach ($chunks as $chunk) {
            $chunkModel->insert([
                'generation_id'  => (int) $genId,
                'chunk_index'    => $chunk['chunk_index'],
                'chunk_text'     => $chunk['chunk_text'],
                'pause_after_ms' => $chunk['pause_after_ms'],
                'status'         => 'pending',
                'attempt_count'  => 0,
                'updated_at'     => $now,
            ]);
        }

        (new TtsAuditLogModel())->recordEvent(
            $uuid,
            'synthesis.queued',
            $userId,
            'user',
            'tts_generations',
            (int) $genId,
            ['chunks' => count($chunks), 'chars' => $charCount, 'engine' => $engine],
            $this->request->getIPAddress()
        );

        return $this->jsonOk([
            'uuid'         => $uuid,
            'mode'         => 'queued',
            'status'       => 'queued',
            'total_chunks' => count($chunks),
            'status_url'   => base_url('tts/api/status/' . $uuid),
        ], 202);
    }

    public function preview(): ResponseInterface
    {
        if (! $this->checkRateLimit('tts_preview', 20, 60)) {
            return $this->jsonError('RATE_LIMITED', 'Too many preview requests.', 429);
        }

        $userId = (int) ($this->session->get('userID') ?? 0);
        $input  = $this->getJsonOrPost();
        $text   = mb_substr(trim((string) ($input['text'] ?? 'Maayong araw, Paete! This is a voice audition preview.')), 0, 250);
        $engine = in_array(($input['engine_driver'] ?? 'kokoro'), ['kokoro', 'piper'], true) ? (string) $input['engine_driver'] : 'kokoro';
        $voice  = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) ($input['voice_code'] ?? 'af_heart')) ?: 'af_heart';
        $rate   = max(0.75, min(1.50, (float) ($input['speech_rate'] ?? 1.0)));

        $chunker    = new TextChunkerService();
        $normalized = $chunker->normalizeText($text, $userId)['normalized_text'];
        $clean      = (string) preg_replace('/\[pause:\d+ms\]/i', ' ', $normalized);

        $config  = new TtsConfig();
        $tmpFile = $config->getTmpPath() . DIRECTORY_SEPARATOR . 'preview_' . bin2hex(random_bytes(8)) . '.wav';
        $adapter = $engine === 'piper'
            ? new PiperCliAdapter($config)
            : new KokoroLocalAdapter($config, new PiperCliAdapter($config));

        $res = $adapter->synthesize($clean, $voice, $rate, $tmpFile);
        if (! $res['success'] || ! is_file($tmpFile)) {
            @unlink($tmpFile);
            return $this->jsonError('PREVIEW_FAILED', (string) ($res['error'] ?? 'Preview synthesis failed.'), 502);
        }

        $audioBase64 = base64_encode((string) file_get_contents($tmpFile));
        @unlink($tmpFile);

        return $this->jsonOk([
            'mime_type'    => 'audio/wav',
            'audio_base64' => $audioBase64,
            'engine_used'  => $res['engine'],
        ]);
    }

    public function status(string $uuid): ResponseInterface
    {
        $gen = (new TtsGenerationModel())->findByUuid($uuid);
        if ($gen === null) {
            return $this->jsonError('NOT_FOUND', 'Generation job not found.', 404);
        }

        $userId = (int) ($this->session->get('userID') ?? 0);
        if ((int) $gen['user_id'] !== $userId && ! TtsPermissionFilter::userHasPermission('tts.audit.view')) {
            return $this->jsonError('FORBIDDEN', 'Access denied.', 403);
        }

        $total     = max(1, (int) $gen['total_chunks']);
        $completed = (int) $gen['completed_chunks'];
        $percent   = $gen['status'] === 'completed' ? 100 : (int) min(99, floor(($completed / $total) * 100));

        return $this->jsonOk([
            'uuid'             => $gen['uuid'],
            'status'           => $gen['status'],
            'total_chunks'     => (int) $gen['total_chunks'],
            'completed_chunks' => $completed,
            'progress_percent' => $percent,
            'duration_seconds' => (float) $gen['duration_seconds'],
            'file_size_bytes'  => (int) $gen['file_size_bytes'],
            'stream_url'       => $gen['status'] === 'completed' ? base_url('tts/stream/' . $gen['uuid']) : null,
            'download_url'     => $gen['status'] === 'completed' ? base_url('tts/download/' . $gen['uuid']) : null,
            'error_message'    => $gen['status'] === 'failed' ? $gen['error_message'] : null,
        ]);
    }

    public function cancel(string $uuid): ResponseInterface
    {
        $genModel = new TtsGenerationModel();
        $gen      = $genModel->findByUuid($uuid);
        if ($gen === null) {
            return $this->jsonError('NOT_FOUND', 'Generation job not found.', 404);
        }

        $userId = (int) ($this->session->get('userID') ?? 0);
        if ((int) $gen['user_id'] !== $userId && ! TtsPermissionFilter::userHasPermission('tts.settings.manage')) {
            return $this->jsonError('FORBIDDEN', 'Access denied.', 403);
        }

        if (! in_array($gen['status'], ['queued', 'processing'], true)) {
            return $this->jsonError('INVALID_STATE', 'Only queued or processing jobs can be cancelled.', 409);
        }

        $genModel->update((int) $gen['id'], ['status' => 'cancelled']);
        (new TtsAuditLogModel())->recordEvent(
            $uuid,
            'synthesis.cancelled',
            $userId,
            'user',
            'tts_generations',
            (int) $gen['id'],
            [],
            $this->request->getIPAddress()
        );

        return $this->jsonOk(['uuid' => $uuid, 'status' => 'cancelled']);
    }

    public function retry(string $uuid): ResponseInterface
    {
        if (! $this->checkRateLimit('tts_synth', 30, 60)) {
            return $this->jsonError('RATE_LIMITED', 'Too many synthesis requests. Please wait a moment.', 429);
        }

        $genModel = new TtsGenerationModel();
        $gen      = $genModel->findByUuid($uuid);
        if ($gen === null) {
            return $this->jsonError('NOT_FOUND', 'Generation job not found.', 404);
        }

        $userId = (int) ($this->session->get('userID') ?? 0);
        $ownerId = (int) $gen['user_id'];
        if ($ownerId !== $userId && ! TtsPermissionFilter::userHasPermission('tts.settings.manage')) {
            return $this->jsonError('FORBIDDEN', 'Access denied.', 403);
        }

        if (! in_array($gen['status'], ['failed', 'cancelled'], true)) {
            return $this->jsonError('INVALID_STATE', 'Only failed or cancelled jobs can be retried.', 409);
        }

        $config      = new TtsConfig();
        $settings    = $config->getRuntimeSettings();
        $quotaModel  = new TtsUserQuotaModel();
        $userQuota   = $quotaModel->find($ownerId);
        $dailyLimit  = (int) ($userQuota['daily_char_limit'] ?? $settings['tts_default_daily_quota'] ?? 50000);
        $maxConcJobs = (int) ($userQuota['max_concurrent_jobs'] ?? 3);

        if ($gen['status'] === 'cancelled') {
            $charCount = mb_strlen((string) ($gen['input_text'] ?? ''));
            $dailyUsed = $genModel->getUserDailyCharUsage($ownerId);
            if (($dailyUsed + $charCount) > $dailyLimit) {
                return $this->jsonError('QUOTA_EXCEEDED', "Daily character quota exceeded ({$dailyUsed}/{$dailyLimit} used).", 429);
            }
        }

        if ($genModel->getUserActiveJobCount($ownerId) >= $maxConcJobs) {
            return $this->jsonError('CONCURRENT_LIMIT', "Maximum concurrent queued jobs ({$maxConcJobs}) reached.", 429);
        }

        $metaParams = json_decode((string) ($gen['error_message'] ?? ''), true);
        if (! is_array($metaParams)) {
            $metaParams = [
                'speech_rate'     => 1.0,
                'pitch_shift'     => 0.0,
                'tail_padding_ms' => 250,
                'loudnorm'        => ($settings['tts_default_loudnorm'] ?? '1') === '1',
            ];
        }

        $genId      = (int) $gen['id'];
        $chunkModel = new TtsJobChunkModel();
        $now        = date('Y-m-d H:i:s');
        $existing   = $chunkModel->getByGeneration($genId);

        if ($existing !== []) {
            $chunkModel->where('generation_id', $genId)->set([
                'status'          => 'pending',
                'attempt_count'   => 0,
                'chunk_file_path' => null,
                'updated_at'      => $now,
            ])->update();
            $totalChunks = count($existing);
        } else {
            $targetChars = (int) ($settings['tts_chunk_target_chars'] ?? 380);
            $chunks      = (new TextChunkerService())->chunkText(
                (string) ($gen['normalized_text'] ?? $gen['input_text'] ?? ''),
                $targetChars,
                1.0,
                (int) ($metaParams['tail_padding_ms'] ?? 250)
            );
            if ($chunks === []) {
                return $this->jsonError('CHUNKING_FAILED', 'No speakable chunks generated from input.', 422);
            }
            foreach ($chunks as $chunk) {
                $chunkModel->insert([
                    'generation_id'  => $genId,
                    'chunk_index'    => $chunk['chunk_index'],
                    'chunk_text'     => $chunk['chunk_text'],
                    'pause_after_ms' => $chunk['pause_after_ms'],
                    'status'         => 'pending',
                    'attempt_count'  => 0,
                    'updated_at'     => $now,
                ]);
            }
            $totalChunks = count($chunks);
        }

        $genModel->update($genId, [
            'status'           => 'queued',
            'total_chunks'     => $totalChunks,
            'completed_chunks' => 0,
            'worker_locked_at' => null,
            'error_message'    => json_encode($metaParams),
        ]);

        (new TtsAuditLogModel())->recordEvent(
            $uuid,
            'synthesis.retried',
            $userId,
            'user',
            'tts_generations',
            $genId,
            ['previous_status' => $gen['status'], 'chunks' => $totalChunks],
            $this->request->getIPAddress()
        );

        return $this->jsonOk([
            'uuid'         => $uuid,
            'mode'         => 'queued',
            'status'       => 'queued',
            'total_chunks' => $totalChunks,
            'status_url'   => base_url('tts/api/status/' . $uuid),
        ], 202);
    }

    public function history(): ResponseInterface
    {
        $userId   = (int) ($this->session->get('userID') ?? 0);
        $genModel = new TtsGenerationModel();
        $status   = trim((string) ($this->request->getGet('status') ?? ''));
        $search   = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $genModel->where('user_id', $userId);
        if ($status !== '' && in_array($status, ['queued', 'processing', 'completed', 'failed', 'cancelled'], true)) {
            $builder->where('status', $status);
        }
        if ($search !== '') {
            $builder->like('input_text', $search);
        }

        $rows = $builder->orderBy('id', 'DESC')->findAll(50);

        return $this->jsonOk(['items' => $rows]);
    }

    public function deleteHistory(string $uuid): ResponseInterface
    {
        $genModel = new TtsGenerationModel();
        $gen      = $genModel->findByUuid($uuid);
        if ($gen === null) {
            return $this->jsonError('NOT_FOUND', 'Generation not found.', 404);
        }

        $userId = (int) ($this->session->get('userID') ?? 0);
        if ((int) $gen['user_id'] !== $userId && ! TtsPermissionFilter::userHasPermission('tts.settings.manage')) {
            return $this->jsonError('FORBIDDEN', 'Access denied.', 403);
        }

        if (! empty($gen['file_relative_path'])) {
            $abs = (new TtsConfig())->getStoragePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $gen['file_relative_path']);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        $genModel->delete((int) $gen['id']);
        (new TtsAuditLogModel())->recordEvent(
            $uuid,
            'generation.deleted',
            $userId,
            'user',
            'tts_generations',
            (int) $gen['id'],
            [],
            $this->request->getIPAddress()
        );

        return $this->jsonOk(['uuid' => $uuid, 'deleted' => true]);
    }

    public function savePreset(): ResponseInterface
    {
        $userId = (int) ($this->session->get('userID') ?? 0);
        $input  = $this->getJsonOrPost();
        $rules  = new TtsRules();

        $name     = trim((string) ($input['preset_name'] ?? ''));
        $isShared = ! empty($input['is_shared']) ? 1 : 0;
        if ($isShared === 1 && ! TtsPermissionFilter::userHasPermission('tts.presets.shared')) {
            return $this->jsonError('FORBIDDEN', 'You do not have permission to create shared presets.', 403);
        }

        if ($name === '' || mb_strlen($name) > 120) {
            return $this->jsonError('VALIDATION_ERROR', 'Preset name is required (max 120 chars).', 422);
        }

        $err = null;
        $rate  = (string) ($input['speech_rate'] ?? '1.00');
        $pitch = (string) ($input['pitch_shift'] ?? '0.0');
        $pad   = (string) ($input['silence_padding_ms'] ?? '250');
        if (! $rules->valid_speech_rate($rate, $err)
            || ! $rules->valid_pitch_shift($pitch, $err)
            || ! $rules->valid_tail_padding($pad, $err)) {
            return $this->jsonError('VALIDATION_ERROR', (string) $err, 422);
        }

        $presetModel = new TtsVoicePresetModel();
        $id          = $presetModel->insert([
            'user_id'            => $isShared ? null : $userId,
            'preset_name'        => $name,
            'engine_driver'      => in_array(($input['engine_driver'] ?? 'kokoro'), ['kokoro', 'piper'], true) ? $input['engine_driver'] : 'kokoro',
            'voice_code'         => preg_replace('/[^a-zA-Z0-9._-]/', '', (string) ($input['voice_code'] ?? 'af_heart')) ?: 'af_heart',
            'language_code'      => preg_replace('/[^a-zA-Z-]/', '', (string) ($input['language_code'] ?? 'en-us')) ?: 'en-us',
            'speech_rate'        => number_format((float) $rate, 2, '.', ''),
            'pitch_shift'        => number_format((float) $pitch, 1, '.', ''),
            'silence_padding_ms' => (int) $pad,
            'is_shared'          => $isShared,
        ], true);

        return $this->jsonOk(['preset' => $presetModel->find($id)], 201);
    }

    public function savePronunciation(): ResponseInterface
    {
        $userId = (int) ($this->session->get('userID') ?? 0);
        $input  = $this->getJsonOrPost();
        $model  = new TtsPronunciationModel();
        $rules  = new TtsRules();

        $action = (string) ($input['action'] ?? 'upsert');
        $id     = ! empty($input['id']) ? (int) $input['id'] : null;

        if ($action === 'delete' && $id !== null) {
            $existing = $model->find($id);
            if ($existing === null) {
                return $this->jsonError('NOT_FOUND', 'Rule not found.', 404);
            }
            $isGlobal = $existing['user_id'] === null;
            if ($isGlobal && ! TtsPermissionFilter::userHasPermission('tts.lexicon.global')) {
                return $this->jsonError('FORBIDDEN', 'Cannot delete global lexicon rule.', 403);
            }
            if (! $isGlobal && (int) $existing['user_id'] !== $userId) {
                return $this->jsonError('FORBIDDEN', 'Cannot delete another user rule.', 403);
            }
            $model->delete($id);
            return $this->jsonOk(['deleted' => true, 'id' => $id]);
        }

        if ($action === 'toggle' && $id !== null) {
            $existing = $model->find($id);
            if ($existing === null) {
                return $this->jsonError('NOT_FOUND', 'Rule not found.', 404);
            }
            $isGlobal = $existing['user_id'] === null;
            if ($isGlobal && ! TtsPermissionFilter::userHasPermission('tts.lexicon.global')) {
                return $this->jsonError('FORBIDDEN', 'Cannot modify global lexicon rule.', 403);
            }
            if (! $isGlobal && (int) $existing['user_id'] !== $userId) {
                return $this->jsonError('FORBIDDEN', 'Cannot modify another user rule.', 403);
            }
            $nextState = (int) $existing['is_active'] === 1 ? 0 : 1;
            $model->update($id, ['is_active' => $nextState]);
            return $this->jsonOk(['id' => $id, 'is_active' => $nextState]);
        }

        $scope   = ($input['scope'] ?? 'personal') === 'global' ? 'global' : 'personal';
        if ($scope === 'global' && ! TtsPermissionFilter::userHasPermission('tts.lexicon.global')) {
            return $this->jsonError('FORBIDDEN', 'You do not have permission to manage global lexicon rules.', 403);
        }

        $pattern     = trim((string) ($input['term_pattern'] ?? ''));
        $replacement = trim((string) ($input['phonetic_replacement'] ?? ''));
        $isRegex     = ! empty($input['is_regex']) ? 1 : 0;
        $priority    = max(1, min(9999, (int) ($input['priority_order'] ?? 100)));

        if ($pattern === '' || $replacement === '') {
            return $this->jsonError('VALIDATION_ERROR', 'Term pattern and phonetic replacement are required.', 422);
        }

        if ($isRegex === 1) {
            $err = null;
            if (! $rules->valid_safe_regex($pattern, $err)) {
                return $this->jsonError('UNSAFE_REGEX', (string) $err, 422);
            }
        }

        $data = [
            'user_id'              => $scope === 'global' ? null : $userId,
            'term_pattern'         => $pattern,
            'phonetic_replacement' => $replacement,
            'is_regex'             => $isRegex,
            'priority_order'       => $priority,
            'is_active'            => isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1,
        ];

        if ($id !== null) {
            $model->update($id, $data);
            $savedId = $id;
        } else {
            $savedId = (int) $model->insert($data, true);
        }

        return $this->jsonOk(['rule' => $model->find($savedId)], $id ? 200 : 201);
    }

    public function testPronunciation(): ResponseInterface
    {
        $userId = (int) ($this->session->get('userID') ?? 0);
        $input  = $this->getJsonOrPost();
        $sample = (string) ($input['text'] ?? '');

        $chunker = new TextChunkerService();
        $res     = $chunker->normalizeText($sample, $userId);
        $chunks  = $chunker->chunkText($res['normalized_text']);

        return $this->jsonOk([
            'original_text'   => $sample,
            'normalized_text' => $res['normalized_text'],
            'rules_applied'   => $res['rules_applied'],
            'chunk_count'     => count($chunks),
            'chunks'          => $chunks,
        ]);
    }

    public function saveSettings(): ResponseInterface
    {
        $userId = (int) ($this->session->get('userID') ?? 0);
        $input  = $this->getJsonOrPost();
        $rules  = new TtsRules();

        $endpoint = trim((string) ($input['tts_kokoro_endpoint'] ?? 'http://127.0.0.1:8880'));
        $err      = null;
        if (! $rules->valid_kokoro_endpoint($endpoint, $err)) {
            return $this->jsonError('SSRF_BLOCKED', (string) $err, 422);
        }

        $syncChars = (int) ($input['tts_sync_threshold_chars'] ?? 400);
        $maxChars  = (int) ($input['tts_max_request_chars'] ?? 25000);
        if (! $rules->valid_sync_lt_max($syncChars, $maxChars, $err)) {
            return $this->jsonError('VALIDATION_ERROR', (string) $err, 422);
        }

        foreach (['tts_piper_bin_path', 'tts_ffmpeg_bin_path'] as $binKey) {
            if (! empty($input[$binKey])) {
                $pathVal = trim((string) $input[$binKey]);
                if (preg_match('/[;&|`$><\r\n\0]/', $pathVal) === 1 || str_contains($pathVal, '..')) {
                    return $this->jsonError('INVALID_PATH', "Invalid characters in {$binKey}.", 422);
                }
            }
        }

        $settingMap = [
            'tts_primary_engine'       => 'engine',
            'tts_fallback_engine'      => 'engine',
            'tts_auto_failover'        => 'engine',
            'tts_kokoro_endpoint'      => 'engine',
            'tts_kokoro_timeout_sec'   => 'engine',
            'tts_piper_bin_path'       => 'engine',
            'tts_piper_models_dir'     => 'engine',
            'tts_ffmpeg_bin_path'      => 'audio',
            'tts_default_format'       => 'audio',
            'tts_default_loudnorm'     => 'audio',
            'tts_sync_threshold_chars' => 'queue',
            'tts_chunk_target_chars'   => 'queue',
            'tts_max_request_chars'    => 'quota',
            'tts_default_daily_quota'  => 'quota',
            'tts_retention_days'       => 'storage',
            'tts_role_permission_map'  => 'engine',
        ];

        $model = new TtsSettingModel();
        foreach ($settingMap as $key => $group) {
            if (array_key_exists($key, $input)) {
                $val = is_array($input[$key]) ? json_encode($input[$key], JSON_UNESCAPED_SLASHES) : (string) $input[$key];
                $model->upsertSetting($key, $val, $group, $userId);
            }
        }

        (new TtsConfig())->invalidateCache();

        (new TtsAuditLogModel())->recordEvent(
            $this->generateUuidV4(),
            'settings.updated',
            $userId,
            'user',
            'tts_settings',
            null,
            ['updated_keys' => array_keys(array_intersect_key($input, $settingMap))],
            $this->request->getIPAddress()
        );

        return $this->jsonOk(['saved' => true]);
    }

    public function healthProbe(): ResponseInterface
    {
        $config = new TtsConfig();
        $kokoro = (new KokoroLocalAdapter($config))->healthCheck();
        $piper  = (new PiperCliAdapter($config))->healthCheck();
        $ffmpeg = (new AudioPostProcessor($config))->healthCheck();

        $heartbeat = null;
        try {
            $heartbeat = cache()->get('tts_worker_heartbeat');
        } catch (\Throwable) {
        }

        $workerOk = is_array($heartbeat) && isset($heartbeat['timestamp']) && (time() - (int) $heartbeat['timestamp']) <= 120;

        return $this->jsonOk([
            'kokoro' => $kokoro,
            'piper'  => $piper,
            'ffmpeg' => $ffmpeg,
            'worker' => [
                'ok'         => $workerOk,
                'engine'     => 'queue_worker',
                'latency_ms' => 0,
                'detail'     => $workerOk
                    ? ('Last heartbeat ' . date('H:i:s', (int) $heartbeat['timestamp']))
                    : 'No active worker heartbeat in last 120s',
            ],
        ]);
    }

    private function getJsonOrPost(): array
    {
        $contentType = $this->request->getHeaderLine('Content-Type');
        if (str_contains($contentType, 'application/json')) {
            $decoded = $this->request->getJSON(true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return (array) $this->request->getPost();
    }

    private function checkRateLimit(string $bucket, int $capacity, int $seconds): bool
    {
        $userId = (int) ($this->session->get('userID') ?? 0);
        $key    = $bucket . '_' . $userId;
        return service('throttler')->check($key, $capacity, $seconds);
    }

    private function jsonOk(array $data, int $statusCode = 200): ResponseInterface
    {
        $csrfHash = csrf_hash();
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('X-CSRF-TOKEN', $csrfHash)
            ->setJSON([
                'status' => 'ok',
                'data'   => $data,
                'meta'   => ['csrf_hash' => $csrfHash],
                'errors' => [],
            ]);
    }

    private function jsonError(string $code, string $message, int $statusCode = 400): ResponseInterface
    {
        $csrfHash = csrf_hash();
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('X-CSRF-TOKEN', $csrfHash)
            ->setJSON([
                'status' => 'error',
                'data'   => null,
                'meta'   => ['csrf_hash' => $csrfHash],
                'errors' => [['code' => $code, 'message' => $message]],
            ]);
    }

    private function generateUuidV4(): string
    {
        $data    = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->rrmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
