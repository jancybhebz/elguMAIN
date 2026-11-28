<?php

namespace App\Services\HrSystem;

class WorkAuthorityRequest
{
    public function prepare(array $input): array
    {
        $details = [
            'date_from' => trim((string) ($input['date_from'] ?? '')),
            'date_to' => trim((string) ($input['date_to'] ?? '')),
            'time_from' => $this->normalizeTime((string) ($input['time_from'] ?? '')),
            'time_to' => $this->normalizeTime((string) ($input['time_to'] ?? '')),
            'location' => trim((string) ($input['location'] ?? '')),
            'output' => trim((string) ($input['output'] ?? '')),
            'purpose' => trim((string) ($input['purpose'] ?? '')),
            'remarks' => trim((string) ($input['remarks'] ?? '')),
        ];

        $errors = [];
        if (! $this->validDate($details['date_from']) || ! $this->validDate($details['date_to']) || $details['date_from'] > $details['date_to']) {
            $errors[] = 'Enter a valid service date range.';
        }
        if ($details['time_from'] === null || $details['time_to'] === null) {
            $errors[] = 'Enter valid service times.';
        }
        if ($details['location'] === '' || strlen($details['location']) > 500) {
            $errors[] = 'Enter a location up to 500 characters.';
        }
        if ($details['output'] === '' || strlen($details['output']) > 500) {
            $errors[] = 'Enter a service output up to 500 characters.';
        }
        if ($details['purpose'] === '' || strlen($details['purpose']) > 2000 || strlen($details['remarks']) > 2000) {
            $errors[] = 'Enter a purpose and remarks within the allowed length.';
        }

        return ['details' => $details, 'errors' => $errors];
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function normalizeTime(string $value): ?string
    {
        $value = strtoupper(trim($value));
        foreach (['H:i', 'H:i:s', 'h:i A', 'h:i:s A', 'g:i A', 'g:i:s A'] as $format) {
            $time = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($time !== false && $time->format($format) === $value && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $time->format('h:i:s A');
            }
        }

        return null;
    }
}
