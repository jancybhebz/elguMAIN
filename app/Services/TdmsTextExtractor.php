<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/** Extracts searchable text from locally stored TDMS documents. */
class TdmsTextExtractor
{
    /** @return array{text:string,method:string} */
    public function extract(string $path, string $extension): array
    {
        $extension = strtolower($extension);
        if ($extension === 'txt') return ['text' => $this->readText($path), 'method' => 'text'];
        if ($extension === 'docx') return ['text' => $this->docxText($path), 'method' => 'text'];
        if ($extension === 'xlsx') return ['text' => $this->xlsxText($path), 'method' => 'text'];
        if ($extension === 'doc') {
            $converted = $this->convertLegacyDoc($path);
            try { return ['text' => $this->docxText($converted), 'method' => 'text']; }
            finally { @unlink($converted); @rmdir(dirname($converted)); }
        }
        if ($extension === 'pdf') {
            $text = $this->commandOutput('pdftotext', ['-layout', '-enc', 'UTF-8', $path, '-'], 'PDF text extraction is unavailable. Install Poppler and configure TDMS_PDFTOTEXT_BIN.');
            if (trim($text) !== '') return ['text' => $text, 'method' => 'text'];
            return ['text' => $this->ocrPdf($path), 'method' => 'ocr'];
        }
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'tif', 'tiff'], true)) {
            return ['text' => $this->commandOutput('tesseract', [$path, 'stdout', '-l', $this->language(), 'txt'], 'OCR is unavailable. Install Tesseract and configure TDMS_TESSERACT_BIN.'), 'method' => 'ocr'];
        }
        throw new RuntimeException('Text extraction is not supported for this file type.');
    }

    private function docxText(string $path): string
    {
        $zip = $this->openZip($path);
        try {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml === false) throw new RuntimeException('The DOCX document body could not be read.');
            return $this->xmlText($xml, '//*[local-name()="t"]');
        } finally { $zip->close(); }
    }

    private function xlsxText(string $path): string
    {
        $zip = $this->openZip($path);
        try {
            $shared = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $root = $this->xml($sharedXml);
                foreach ($root->xpath('//*[local-name()="si"]') ?: [] as $item) {
                    $shared[] = implode('', array_map(static fn($node) => (string) $node, $item->xpath('.//*[local-name()="t"]') ?: []));
                }
            }
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (is_string($name) && preg_match('~\Axl/worksheets/sheet\d+\.xml\z~', $name)) $names[] = $name;
            }
            sort($names, SORT_NATURAL);
            $values = [];
            foreach ($names as $name) {
                $xml = $zip->getFromName($name);
                if ($xml === false) continue;
                $sheet = $this->xml($xml);
                foreach ($sheet->xpath('//*[local-name()="c"]') ?: [] as $cell) {
                    $raw = (string) ($cell->xpath('./*[local-name()="v"]')[0] ?? '');
                    if ((string) $cell['t'] === 's') $raw = $shared[(int) $raw] ?? '';
                    elseif ((string) $cell['t'] === 'inlineStr') $raw = implode('', array_map(static fn($node) => (string) $node, $cell->xpath('.//*[local-name()="t"]') ?: []));
                    if ($raw !== '') $values[] = $raw;
                }
            }
            return implode("\n", $values);
        } finally { $zip->close(); }
    }

    private function ocrPdf(string $path): string
    {
        $base = WRITEPATH . 'tdms-ocr-' . bin2hex(random_bytes(8));
        $this->commandOutput('pdftoppm', ['-r', '200', '-png', $path, $base], 'Scanned PDF OCR is unavailable. Install Poppler and configure TDMS_PDFTOPPM_BIN.');
        $text = [];
        try {
            foreach (glob($base . '-*.png') ?: [] as $image) {
                $text[] = $this->commandOutput('tesseract', [$image, 'stdout', '-l', $this->language(), 'txt'], 'OCR is unavailable. Install Tesseract and configure TDMS_TESSERACT_BIN.');
            }
        } finally { foreach (glob($base . '-*') ?: [] as $generated) @unlink($generated); }
        if ($text === []) throw new RuntimeException('No pages could be rendered from this PDF.');
        return implode("\n", $text);
    }

    private function convertLegacyDoc(string $path): string
    {
        $directory = WRITEPATH . 'tdms-ocr-' . bin2hex(random_bytes(8));
        if (!mkdir($directory, 0700) && !is_dir($directory)) throw new RuntimeException('Temporary document conversion storage could not be prepared.');
        try {
            $this->commandOutput('libreoffice', ['--headless', '--convert-to', 'docx', '--outdir', $directory, $path], 'Legacy DOC conversion is unavailable. Install LibreOffice and configure TDMS_LIBREOFFICE_BIN.');
            $generated = glob($directory . DIRECTORY_SEPARATOR . '*.docx') ?: [];
            if ($generated === []) throw new RuntimeException('The legacy Word document could not be converted.');
            return $generated[0];
        } catch (\Throwable $e) { $this->removeTreeFiles($directory); @rmdir($directory); throw $e; }
    }

    private function commandOutput(string $setting, array $arguments, string $unavailable): string
    {
        $envName = 'TDMS_' . strtoupper($setting) . '_BIN';
        $binary = trim((string) (getenv($envName) ?: $setting));
        $command = array_merge([$binary], array_map('strval', $arguments));
        $pipes = [];
        $process = @proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, WRITEPATH);
        if (!is_resource($process)) throw new RuntimeException($unavailable);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $status = proc_close($process);
        if ($status !== 0) throw new RuntimeException($unavailable . ($stderr !== '' ? ' ' . mb_substr(trim($stderr), 0, 300) : ''));
        return (string) $stdout;
    }

    private function openZip(string $path): ZipArchive
    {
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('ZIP support is required to extract Office document text.');
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('The Office document archive is invalid.');
        if ($zip->numFiles > 10000) { $zip->close(); throw new RuntimeException('The Office document contains too many archive entries.'); }
        $expandedBytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $expandedBytes += (int) ($stat['size'] ?? 0);
            if ($expandedBytes > 40 * 1024 * 1024) { $zip->close(); throw new RuntimeException('The Office document expands beyond the processing limit.'); }
        }
        return $zip;
    }

    private function xmlText(string $xml, string $query): string
    {
        $root = $this->xml($xml);
        return implode(' ', array_map(static fn($node) => (string) $node, $root->xpath($query) ?: []));
    }

    private function xml(string $xml): \SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        try { $root = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOBLANKS); }
        finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
        if (!$root) throw new RuntimeException('The document text data is malformed.');
        return $root;
    }

    private function readText(string $path): string
    {
        $text = file_get_contents($path);
        if ($text === false) throw new RuntimeException('The text document could not be read.');
        return mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    }

    private function language(): string { return trim((string) (getenv('TDMS_OCR_LANGUAGE') ?: 'eng')); }
    private function removeTreeFiles(string $directory): void { foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) if (is_file($file)) @unlink($file); }
}
