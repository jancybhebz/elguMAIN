<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxSettingModel;
use App\Models\PbxTtsPromptModel;
use Config\Freepbx as FreepbxConfig;

class PbxSoundDeployer
{
    private PbxSettingModel $settings;
    private PbxTtsPromptModel $prompts;
    private FreepbxConfig $config;

    public function __construct(?PbxSettingModel $settings = null, ?PbxTtsPromptModel $prompts = null)
    {
        $this->settings = $settings ?? new PbxSettingModel();
        $this->prompts  = $prompts ?? new PbxTtsPromptModel();
        $this->config   = config(FreepbxConfig::class);
    }

    /**
     * Deploys a synthesized WAV file from writable/pbx_tts_cache/ to FreePBX via SFTP.
     *
     * @return array{ok: bool, pbx_sound_path: ?string, message: string}
     */
    public function deployPrompt(int $promptId): array
    {
        if (! $this->settings->isMasterEnabled()) {
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => 'FreePBX integration is disabled (master_enabled = 0).'];
        }

        $prompt = $this->prompts->find($promptId);
        if ($prompt === null) {
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => 'TTS prompt not found.'];
        }

        $slug = preg_replace('/[^a-z0-9_\-]/i', '_', (string) $prompt['prompt_slug']) ?: ('prompt_' . $promptId);
        $localPath = ROOTPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $prompt['local_cache_path']), DIRECTORY_SEPARATOR);

        if (empty($prompt['local_cache_path']) || ! is_file($localPath)) {
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => 'Local synthesized WAV not found. Synthesize the prompt first.'];
        }

        $host       = trim((string) $this->settings->getValue('tts_sftp_host', $this->config->sftpHost));
        $port       = max(1, (int) $this->settings->getValue('tts_sftp_port', $this->config->sftpPort));
        $user       = trim((string) $this->settings->getValue('tts_sftp_user', $this->config->sftpUser));
        $privateKey = trim((string) $this->settings->getValue('tts_sftp_private_key', ''));
        $remoteDir  = rtrim((string) $this->settings->getValue('tts_sftp_remote_path', $this->config->sftpRemotePath), '/');
        $remoteFile = $remoteDir . '/' . $slug . '.wav';
        $pbxSoundPath = 'custom/lgu/' . $slug;

        if ($host === '' || $user === '' || $privateKey === '') {
            $err = 'Missing SFTP host, user, or private key in TTS settings.';
            $this->prompts->update($promptId, ['deploy_status' => 'failed', 'last_error' => $err]);
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => $err];
        }

        $keyFile = tempnam(sys_get_temp_dir(), 'pbx_sftp_key_');
        if ($keyFile === false) {
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => 'Unable to create temporary SFTP key file.'];
        }

        try {
            file_put_contents($keyFile, $privateKey . "\n");
            @chmod($keyFile, 0600);

            $ok = false;
            $errMsg = '';

            if (function_exists('ssh2_connect') && function_exists('ssh2_sftp')) {
                $ok = $this->uploadViaPhpSsh2($host, $port, $user, $keyFile, $localPath, $remoteFile, $errMsg);
            } else {
                $ok = $this->uploadViaCliScp($host, $port, $user, $keyFile, $localPath, $remoteFile, $errMsg);
            }

            if ($ok) {
                $this->prompts->update($promptId, [
                    'pbx_sound_path'   => $pbxSoundPath,
                    'deploy_status'    => 'deployed',
                    'last_error'       => null,
                    'last_deployed_at' => date('Y-m-d H:i:s'),
                ]);
                return [
                    'ok'             => true,
                    'pbx_sound_path' => $pbxSoundPath,
                    'message'        => "Deployed {$slug}.wav to {$host}:{$remoteFile}.",
                ];
            }

            $this->prompts->update($promptId, [
                'deploy_status' => 'failed',
                'last_error'    => substr($errMsg, 0, 250),
            ]);
            log_message('warning', '[PBX_SFTP] Deploy failed: ' . $errMsg);
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => $errMsg];
        } finally {
            @unlink($keyFile);
        }
    }

    private function uploadViaPhpSsh2(
        string $host,
        int $port,
        string $user,
        string $keyFile,
        string $localPath,
        string $remoteFile,
        string &$errMsg
    ): bool {
        $pubFile = $keyFile . '.pub';
        $conn = @ssh2_connect($host, $port);
        if (! $conn) {
            $errMsg = "SSH2 connect failed to {$host}:{$port}.";
            return false;
        }

        $authed = file_exists($pubFile)
            ? @ssh2_auth_pubkey_file($conn, $user, $pubFile, $keyFile)
            : @ssh2_auth_pubkey_file($conn, $user, $keyFile, $keyFile);

        if (! $authed) {
            $errMsg = "SSH2 public-key authentication failed for {$user}@{$host}.";
            return false;
        }

        $sftp = @ssh2_sftp($conn);
        if (! $sftp) {
            $errMsg = 'Failed initializing SFTP subsystem.';
            return false;
        }

        $stream = @fopen('ssh2.sftp://' . intval($sftp) . $remoteFile, 'w');
        if (! $stream) {
            $errMsg = "Unable to open remote SFTP path {$remoteFile}.";
            return false;
        }

        $data = file_get_contents($localPath);
        $written = $data !== false ? @fwrite($stream, $data) : false;
        @fclose($stream);

        if ($written === false) {
            $errMsg = 'Failed writing audio bytes over SFTP.';
            return false;
        }

        return true;
    }

    private function uploadViaCliScp(
        string $host,
        int $port,
        string $user,
        string $keyFile,
        string $localPath,
        string $remoteFile,
        string &$errMsg
    ): bool {
        $cmd = sprintf(
            'scp -P %d -i %s -o StrictHostKeyChecking=no -o ConnectTimeout=4 -o BatchMode=yes %s %s@%s:%s 2>&1',
            $port,
            escapeshellarg($keyFile),
            escapeshellarg($localPath),
            escapeshellarg($user),
            escapeshellarg($host),
            escapeshellarg($remoteFile)
        );
        @exec($cmd, $output, $code);
        if ($code === 0) {
            return true;
        }
        $errMsg = 'SCP/SFTP upload failed: ' . implode(' ', $output);
        return false;
    }
}
