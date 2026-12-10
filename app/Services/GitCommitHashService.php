<?php

namespace App\Services;

class GitCommitHashService
{
    public function shortHash(): string
    {
        $configuredHash = trim((string) env('APP_COMMIT_HASH', ''));
        if ($configuredHash !== '') {
            return $this->shorten($configuredHash);
        }

        $gitDirectory = $this->gitDirectory();
        if ($gitDirectory === null) {
            return 'unknown';
        }

        $head = @file_get_contents($gitDirectory . DIRECTORY_SEPARATOR . 'HEAD');
        if (! is_string($head)) {
            return 'unknown';
        }

        $head = trim($head);
        if (preg_match('/\A[0-9a-f]{40}\z/i', $head) === 1) {
            return $this->shorten($head);
        }

        if (preg_match('/\Aref:\s*(.+)\z/', $head, $matches) !== 1) {
            return 'unknown';
        }

        $reference = trim($matches[1]);
        foreach (array_unique([$gitDirectory, $this->commonGitDirectory($gitDirectory)]) as $directory) {
            if (! is_string($directory)) {
                continue;
            }

            $referencePath = $directory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $reference);
            $hash = @file_get_contents($referencePath);
            if (is_string($hash) && preg_match('/\A[0-9a-f]{40}\s*\z/i', trim($hash)) === 1) {
                return $this->shorten(trim($hash));
            }

            $packedHash = $this->packedReference($directory, $reference);
            if ($packedHash !== null) {
                return $this->shorten($packedHash);
            }
        }

        return 'unknown';
    }

    private function gitDirectory(): ?string
    {
        $gitPath = ROOTPATH . '.git';
        if (is_dir($gitPath)) {
            return realpath($gitPath) ?: $gitPath;
        }

        if (! is_file($gitPath)) {
            return null;
        }

        $contents = @file_get_contents($gitPath);
        if (! is_string($contents) || preg_match('/\Agitdir:\s*(.+)\s*\z/i', trim($contents), $matches) !== 1) {
            return null;
        }

        $path = trim($matches[1]);
        if (! $this->isAbsolutePath($path)) {
            $path = ROOTPATH . $path;
        }

        $resolvedPath = realpath($path);
        return $resolvedPath !== false && is_dir($resolvedPath) ? $resolvedPath : null;
    }

    private function commonGitDirectory(string $gitDirectory): ?string
    {
        $commonDirectoryFile = $gitDirectory . DIRECTORY_SEPARATOR . 'commondir';
        if (! is_file($commonDirectoryFile)) {
            return null;
        }

        $path = trim((string) @file_get_contents($commonDirectoryFile));
        if ($path === '') {
            return null;
        }

        if (! $this->isAbsolutePath($path)) {
            $path = $gitDirectory . DIRECTORY_SEPARATOR . $path;
        }

        $resolvedPath = realpath($path);
        return $resolvedPath !== false && is_dir($resolvedPath) ? $resolvedPath : null;
    }

    private function packedReference(string $gitDirectory, string $reference): ?string
    {
        $packedReferences = @file($gitDirectory . DIRECTORY_SEPARATOR . 'packed-refs', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($packedReferences)) {
            return null;
        }

        foreach ($packedReferences as $line) {
            if (str_starts_with($line, '#') || str_starts_with($line, '^')) {
                continue;
            }

            if (preg_match('/\A([0-9a-f]{40})\s+' . preg_quote($reference, '/') . '\z/i', $line, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/\A[A-Za-z]:[\\\\\/]/', $path) === 1 || str_starts_with($path, '\\\\');
    }

    private function shorten(string $hash): string
    {
        return preg_match('/\A[0-9a-f]{7,40}\z/i', $hash) === 1 ? substr($hash, 0, 7) : 'unknown';
    }
}
