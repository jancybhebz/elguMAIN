<?php

namespace App\Services\Legislative;

use App\Services\TdmsTextExtractor;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class LibraryArchiveDocumentService
{
    private const ALLOWED_EXTENSIONS = [
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv',
        'pdf', 'jpg', 'jpeg', 'png', 'tif', 'tiff',
    ];

    /** @return array{token:string,text:string} */
    public function process(UploadedFile $upload, int $userId): array
    {
        if (! $upload->isValid() || $upload->hasMoved()) {
            throw new RuntimeException('Choose a valid file to process.');
        }
        if ($upload->getSize() > 20 * 1024 * 1024) {
            throw new RuntimeException('The maximum upload size is 20 MB.');
        }

        $extension = strtolower($upload->getClientExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException('This file format is not supported. Upload a common Office/OpenDocument file, PDF, or scan image.');
        }
        $this->validateMime($upload->getTempName(), $extension);

        $token = bin2hex(random_bytes(24));
        $directory = WRITEPATH . 'legislative-library' . DIRECTORY_SEPARATOR . 'pending' . DIRECTORY_SEPARATOR . $userId;
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Private document storage could not be prepared.');
        }

        $work = $directory . DIRECTORY_SEPARATOR . $token;
        if (! mkdir($work, 0700)) {
            throw new RuntimeException('Private document processing storage could not be prepared.');
        }
        $pdfPath = $work . DIRECTORY_SEPARATOR . 'document.pdf';

        try {
            if ($extension === 'pdf') {
                if (! copy($upload->getTempName(), $pdfPath)) {
                    throw new RuntimeException('The PDF could not be copied to private storage.');
                }
            } else {
                $this->convertToPdf($upload, $extension, $work, $pdfPath);
            }

            $extracted = (new TdmsTextExtractor())->extract($pdfPath, 'pdf');
            $text = trim((string) ($extracted['text'] ?? ''));
            if ($text === '') {
                throw new RuntimeException('No text could be recognized. Check that the document is readable and try again.');
            }

            session()->setTempdata('leg_library_upload_' . $token, $pdfPath, 3600);
            $this->removeStalePending($directory, $work);

            return ['token' => $token, 'text' => $text];
        } catch (\Throwable $e) {
            $this->removeDirectory($work);
            throw $e;
        }
    }

    public function consume(string $token, int $userId, string $targetPath): void
    {
        if (! preg_match('/\A[a-f0-9]{48}\z/', $token)) {
            throw new RuntimeException('Process a document before saving this entry.');
        }
        $source = session()->getTempdata('leg_library_upload_' . $token);
        $expectedDirectory = realpath(WRITEPATH . 'legislative-library' . DIRECTORY_SEPARATOR . 'pending' . DIRECTORY_SEPARATOR . $userId);
        $sourceDirectory = is_string($source) ? realpath(dirname($source)) : false;
        if (! is_string($source) || ! is_file($source) || $expectedDirectory === false || $sourceDirectory === false
            || ! str_starts_with($sourceDirectory . DIRECTORY_SEPARATOR, $expectedDirectory . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('The processed PDF expired. Upload the document again.');
        }
        $directory = dirname($targetPath);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Private archive storage could not be prepared.');
        }
        if (! rename($source, $targetPath)) {
            throw new RuntimeException('The processed PDF could not be moved into the archive.');
        }
        session()->removeTempdata('leg_library_upload_' . $token);
        $this->removeDirectory(dirname($source));
    }

    public function removeStoredFile(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') return;
        $base = realpath(WRITEPATH . 'legislative-library' . DIRECTORY_SEPARATOR . 'files');
        $path = realpath(WRITEPATH . $relativePath);
        if ($base !== false && $path !== false && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path)) {
            @unlink($path);
        }
    }

    private function validateMime(string $path, string $extension): void
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        $valid = match ($extension) {
            'pdf' => $mime === 'application/pdf',
            'jpg', 'jpeg' => in_array($mime, ['image/jpeg', 'image/pjpeg'], true),
            'png' => $mime === 'image/png',
            'tif', 'tiff' => in_array($mime, ['image/tiff', 'image/x-tiff'], true),
            'doc' => in_array($mime, ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'], true),
            'docx', 'xlsx', 'pptx' => in_array($mime, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'], true),
            'odt' => in_array($mime, ['application/zip', 'application/vnd.oasis.opendocument.text'], true),
            'ods' => in_array($mime, ['application/zip', 'application/vnd.oasis.opendocument.spreadsheet'], true),
            'odp' => in_array($mime, ['application/zip', 'application/vnd.oasis.opendocument.presentation'], true),
            'xls' => in_array($mime, ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'], true),
            'ppt' => in_array($mime, ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'], true),
            'rtf' => in_array($mime, ['text/rtf', 'application/rtf', 'text/plain'], true),
            'txt', 'csv' => in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/octet-stream'], true),
            default => false,
        };
        if (! $valid) throw new RuntimeException('The uploaded file content does not match its file extension.');
    }

    private function convertToPdf(UploadedFile $upload, string $extension, string $directory, string $pdfPath): void
    {
        $input = $directory . DIRECTORY_SEPARATOR . 'source.' . $extension;
        if (! copy($upload->getTempName(), $input)) throw new RuntimeException('The uploaded file could not be staged for conversion.');
        $binary = $this->libreOfficeBinary();
        $profilePath = str_replace('\\', '/', $directory . DIRECTORY_SEPARATOR . 'lo-profile');
        $profile = 'file://' . (preg_match('/\A[A-Za-z]:\//', $profilePath) === 1 ? '/' : '') . $profilePath;
        $this->run([$binary, '-env:UserInstallation=' . $profile, '--headless', '--convert-to', 'pdf', '--outdir', $directory, $input], 'PDF conversion is unavailable. Install LibreOffice and configure TDMS_LIBREOFFICE_BIN.');
        $generated = $directory . DIRECTORY_SEPARATOR . 'source.pdf';
        if (! is_file($generated) || filesize($generated) < 8) throw new RuntimeException('The selected file could not be converted to PDF.');
        if ($generated !== $pdfPath && ! rename($generated, $pdfPath)) throw new RuntimeException('The converted PDF could not be saved.');
        @unlink($input);
    }

    private function run(array $command, string $unavailable): void
    {
        $pipes = [];
        $process = @proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, WRITEPATH);
        if (! is_resource($process)) throw new RuntimeException($unavailable);
        fclose($pipes[0]);
        stream_get_contents($pipes[1]); fclose($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]); fclose($pipes[2]);
        $status = proc_close($process);
        if ($status !== 0) throw new RuntimeException($unavailable . ($stderr !== '' ? ' ' . mb_substr(trim($stderr), 0, 250) : ''));
    }

    private function libreOfficeBinary(): string
    {
        $configured = trim((string) (getenv('TDMS_LIBREOFFICE_BIN') ?: ''));
        $windows = PHP_OS_FAMILY === 'Windows';
        $candidates = [];

        if ($windows) {
            if ($configured !== '' && (str_contains($configured, '/') || str_contains($configured, '\\'))) {
                if (! is_file($configured)) throw new RuntimeException('TDMS_LIBREOFFICE_BIN does not point to an existing LibreOffice executable.');
                return $configured;
            }
            foreach (['ProgramFiles', 'ProgramFiles(x86)', 'ProgramW6432'] as $variable) {
                $root = getenv($variable);
                if (is_string($root) && $root !== '') $candidates[] = rtrim($root, '\\/') . DIRECTORY_SEPARATOR . 'LibreOffice' . DIRECTORY_SEPARATOR . 'program' . DIRECTORY_SEPARATOR . 'soffice.exe';
            }
            $candidates[] = 'soffice.exe';
            $candidates[] = 'libreoffice.exe';
            if ($configured !== '') $candidates[] = $configured;
        } else {
            if ($configured !== '') $candidates[] = $configured;
            $candidates[] = 'libreoffice';
        }

        foreach ($candidates as $candidate) {
            if (str_contains($candidate, DIRECTORY_SEPARATOR) || str_contains($candidate, '/') || str_contains($candidate, '\\')) {
                if (is_file($candidate)) return $candidate;
                continue;
            }
            $resolved = $this->findExecutableOnPath($candidate);
            if ($resolved !== null) return $resolved;
        }

        throw new RuntimeException('LibreOffice is not installed or could not be found. Install it on the application server or set TDMS_LIBREOFFICE_BIN to the full soffice executable path.');
    }

    private function findExecutableOnPath(string $name): ?string
    {
        $extensions = PHP_OS_FAMILY === 'Windows' ? ['', '.exe', '.com', '.bat', '.cmd'] : [''];
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
            if ($directory === '') continue;
            foreach ($extensions as $extension) {
                $candidate = rtrim($directory, '\\/') . DIRECTORY_SEPARATOR . $name . $extension;
                if (is_file($candidate)) return $candidate;
            }
        }
        return null;
    }

    private function removeStalePending(string $userDirectory, string $keep): void
    {
        foreach (glob($userDirectory . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $directory) {
            if ($directory !== $keep && filemtime($directory) !== false && filemtime($directory) < time() - 86400) $this->removeDirectory($directory);
        }
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $path) {
            if (is_dir($path)) $this->removeDirectory($path);
            else @unlink($path);
        }
        @rmdir($directory);
    }
}
