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
     * Tests SFTP authentication and directory access against the configured FreePBX host.
     *
     * @return array{ok: bool, latency_ms: int, message: string}
     */
    public function testConnection(): array
    {
        $start      = microtime(true);
        $host       = trim((string) $this->settings->getValue('tts_sftp_host', $this->config->sftpHost));
        $port       = max(1, (int) $this->settings->getValue('tts_sftp_port', $this->config->sftpPort));
        $user       = trim((string) $this->settings->getValue('tts_sftp_user', $this->config->sftpUser));
        $privateKey = $this->normalizePrivateKey((string) $this->settings->getValue('tts_sftp_private_key', ''));
        $remoteDir  = rtrim((string) $this->settings->getValue('tts_sftp_remote_path', $this->config->sftpRemotePath), '/');

        if ($host === '' || $user === '' || $privateKey === '') {
            return [
                'ok'         => false,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'message'    => 'Missing SFTP host, user, or private key in TTS & Voice Prompts settings.',
            ];
        }

        $keyFile = $this->createSecureTempKeyFile($privateKey);
        if ($keyFile === null) {
            return [
                'ok'         => false,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'message'    => 'Unable to create temporary SFTP private key file.',
            ];
        }

        try {
            $errMsg = '';
            if (function_exists('ssh2_connect') && function_exists('ssh2_sftp')) {
                $ok = $this->probeViaPhpSsh2($host, $port, $user, $keyFile, $errMsg);
            } else {
                $ok = $this->runSftpBatch($host, $port, $user, $keyFile, "ls\n", $errMsg);
            }

            return [
                'ok'         => $ok,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'message'    => $ok
                    ? "SFTP connected to {$user}@{$host}:{$port} (remote base: {$remoteDir})."
                    : $errMsg,
            ];
        } finally {
            @unlink($keyFile);
        }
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
        $privateKey = $this->normalizePrivateKey((string) $this->settings->getValue('tts_sftp_private_key', ''));
        $remoteDir  = rtrim((string) $this->settings->getValue('tts_sftp_remote_path', $this->config->sftpRemotePath), '/');
        $remoteFile = $remoteDir . '/' . $slug . '.wav';
        $pbxSoundPath = 'custom/lgu/' . $slug;

        if ($host === '' || $user === '' || $privateKey === '') {
            $err = 'Missing SFTP host, user, or private key in TTS settings.';
            $this->prompts->update($promptId, ['deploy_status' => 'failed', 'last_error' => $err]);
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => $err];
        }

        $keyFile = $this->createSecureTempKeyFile($privateKey);
        if ($keyFile === null) {
            return ['ok' => false, 'pbx_sound_path' => null, 'message' => 'Unable to create temporary SFTP key file.'];
        }

        try {
            $ok = false;
            $errMsg = '';

            if (function_exists('ssh2_connect') && function_exists('ssh2_sftp')) {
                $ok = $this->uploadViaPhpSsh2($host, $port, $user, $keyFile, $localPath, $remoteFile, $slug . '.wav', $errMsg);
            } else {
                $ok = $this->uploadViaCliSftp($host, $port, $user, $keyFile, $localPath, $remoteDir, $slug . '.wav', $errMsg);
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
                    'message'        => "Deployed {$slug}.wav to {$host} ({$pbxSoundPath}).",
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

    private function normalizePrivateKey(string $rawKey): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawKey));
        return $normalized !== '' ? ($normalized . "\n") : '';
    }

    private function createSecureTempKeyFile(string $privateKey): ?string
    {
        $keyFile = tempnam(sys_get_temp_dir(), 'pbx_sftp_key_');
        if ($keyFile === false) {
            return null;
        }

        file_put_contents($keyFile, $privateKey);

        if (PHP_OS_FAMILY === 'Windows') {
            $user = trim((string) @shell_exec('whoami')) ?: get_current_user();
            @exec(sprintf('icacls %s /inheritance:r /grant:r %s:R 2>&1', escapeshellarg($keyFile), escapeshellarg($user)));
        } else {
            @chmod($keyFile, 0600);
        }

        return $keyFile;
    }

    private function probeViaPhpSsh2(string $host, int $port, string $user, string $keyFile, string &$errMsg): bool
    {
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

        return true;
    }

    private function uploadViaPhpSsh2(
        string $host,
        int $port,
        string $user,
        string $keyFile,
        string $localPath,
        string $remoteFile,
        string $chrootFileName,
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

        // Try full remote path first, then chroot root (/slug.wav)
        $stream = @fopen('ssh2.sftp://' . intval($sftp) . $remoteFile, 'w');
        if (! $stream) {
            $stream = @fopen('ssh2.sftp://' . intval($sftp) . '/' . $chrootFileName, 'w');
        }
        if (! $stream) {
            $errMsg = "Unable to open remote SFTP path {$remoteFile} (or chroot /{$chrootFileName}).";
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

    private function uploadViaCliSftp(
        string $host,
        int $port,
        string $user,
        string $keyFile,
        string $localPath,
        string $remoteDir,
        string $remoteFileName,
        string &$errMsg
    ): bool {
        $localEsc = str_replace('\\', '/', $localPath);

        // Attempt 1: chroot root (`lgu-tts-deploy` chrooted to /var/lib/asterisk/sounds/en/custom/lgu/)
        $chrootBatch = sprintf("put \"%s\" \"%s\"\nbye\n", $localEsc, $remoteFileName);
        if ($this->runSftpBatch($host, $port, $user, $keyFile, $chrootBatch, $errMsg)) {
            return true;
        }

        // Attempt 2: non-chrooted account with explicit remote directory
        if ($remoteDir !== '' && $remoteDir !== '/') {
            $fullBatch = sprintf("cd \"%s\"\nput \"%s\" \"%s\"\nbye\n", $remoteDir, $localEsc, $remoteFileName);
            $err2 = '';
            if ($this->runSftpBatch($host, $port, $user, $keyFile, $fullBatch, $err2)) {
                return true;
            }
            $errMsg = $err2 ?: $errMsg;
        }

        return false;
    }

    private function runSftpBatch(
        string $host,
        int $port,
        string $user,
        string $keyFile,
        string $batchCommands,
        string &$errMsg
    ): bool {
        $batchFile = tempnam(sys_get_temp_dir(), 'pbx_sftp_batch_');
        if ($batchFile === false) {
            $errMsg = 'Unable to create temporary SFTP batch file.';
            return false;
        }

        file_put_contents($batchFile, $batchCommands);
        $nullDev = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';

        try {
            $cmd = sprintf(
                'sftp -b %s -P %d -i %s -o StrictHostKeyChecking=no -o UserKnownHostsFile=%s -o ConnectTimeout=4 -o BatchMode=yes -o IdentitiesOnly=yes %s@%s 2>&1',
                escapeshellarg($batchFile),
                $port,
                escapeshellarg($keyFile),
                escapeshellarg($nullDev),
                escapeshellarg($user),
                escapeshellarg($host)
            );
            @exec($cmd, $output, $code);
            if ($code === 0) {
                return true;
            }
            $errMsg = 'SFTP failed: ' . trim(implode(' | ', $output));
            return false;
        } finally {
            @unlink($batchFile);
        }
    }
}
