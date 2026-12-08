<?php

namespace App\Controllers;

use App\Config\TtsConfig;
use App\Filters\TtsPermissionFilter;
use App\Models\Tts\TtsAuditLogModel;
use App\Models\Tts\TtsGenerationModel;
use CodeIgniter\HTTP\ResponseInterface;

class TtsDownloadController extends BaseController
{
    public function stream(string $uuid): ResponseInterface
    {
        $resolved = $this->resolveAuthorizedAudio($uuid);
        if ($resolved instanceof ResponseInterface) {
            return $resolved;
        }

        $filePath = $resolved['file_path'];
        $mime     = $resolved['mime'];
        $fileSize = (int) filesize($filePath);

        $rangeHeader = $this->request->getHeaderLine('Range');
        if ($rangeHeader !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $m)) {
            $start = $m[1] !== '' ? (int) $m[1] : 0;
            $end   = $m[2] !== '' ? min((int) $m[2], $fileSize - 1) : ($fileSize - 1);

            if ($start > $end || $start >= $fileSize) {
                return $this->response
                    ->setStatusCode(416)
                    ->setHeader('Content-Range', "bytes */{$fileSize}");
            }

            $length = $end - $start + 1;
            $fp     = fopen($filePath, 'rb');
            fseek($fp, $start);
            $chunk = fread($fp, $length);
            fclose($fp);

            return $this->response
                ->setStatusCode(206)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Accept-Ranges', 'bytes')
                ->setHeader('Content-Range', "bytes {$start}-{$end}/{$fileSize}")
                ->setHeader('Content-Length', (string) $length)
                ->setBody((string) $chunk);
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Accept-Ranges', 'bytes')
            ->setHeader('Content-Length', (string) $fileSize)
            ->setBody((string) file_get_contents($filePath));
    }

    public function download(string $uuid): ResponseInterface
    {
        $resolved = $this->resolveAuthorizedAudio($uuid);
        if ($resolved instanceof ResponseInterface) {
            return $resolved;
        }

        $gen      = $resolved['generation'];
        $filePath = $resolved['file_path'];
        $ext      = $gen['file_format'] === 'wav_24k' ? 'wav' : 'mp3';
        $filename = 'paete-tts-' . $gen['uuid'] . '.' . $ext;

        $genModel = new TtsGenerationModel();
        $genModel->update((int) $gen['id'], [
            'download_count' => (int) $gen['download_count'] + 1,
        ]);

        $userId = (int) ($this->session->get('userID') ?? 0);
        (new TtsAuditLogModel())->recordEvent(
            (string) $gen['uuid'],
            'audio.downloaded',
            $userId,
            'user',
            'tts_generations',
            (int) $gen['id'],
            ['format' => $gen['file_format']],
            $this->request->getIPAddress()
        );

        return $this->response
            ->download($filePath, null)
            ->setFileName($filename);
    }

    /**
     * @return ResponseInterface|array{generation: array<string, mixed>, file_path: string, mime: string}
     */
    private function resolveAuthorizedAudio(string $uuid): ResponseInterface|array
    {
        $genModel = new TtsGenerationModel();
        $gen      = $genModel->findByUuid($uuid);

        if ($gen === null || $gen['status'] !== 'completed' || empty($gen['file_relative_path'])) {
            return $this->response->setStatusCode(404)->setBody('Audio file not found.');
        }

        $userId    = (int) ($this->session->get('userID') ?? 0);
        $isOwner   = (int) $gen['user_id'] === $userId;
        $isAuditor = TtsPermissionFilter::userHasPermission('tts.audit.view')
            || TtsPermissionFilter::userHasPermission('tts.settings.manage');

        if (! $isOwner && ! $isAuditor) {
            return $this->response->setStatusCode(403)->setBody('Forbidden.');
        }

        $config   = new TtsConfig();
        $filePath = $config->getStoragePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $gen['file_relative_path']);
        if (! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('Audio binary missing on disk.');
        }

        $mime = $gen['file_format'] === 'wav_24k' ? 'audio/wav' : 'audio/mpeg';

        return [
            'generation' => $gen,
            'file_path'  => $filePath,
            'mime'       => $mime,
        ];
    }
}
