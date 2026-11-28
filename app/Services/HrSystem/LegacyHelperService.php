<?php

namespace App\Services\HrSystem;

use DateTimeImmutable;
use InvalidArgumentException;

/** CI4 service equivalents for the deterministic legacy HRMIS helpers. */
class LegacyHelperService
{
    public function fullName(string $first, string $last, string $middle = '', string $middleInitial = '', string $extension = ''): string
    {
        $surname = trim($last) === '' ? '' : trim($last) . ', ';
        $initial = $this->middleInitial($middle, $middleInitial);
        $suffix = trim($extension) === '' ? '' : trim($extension);
        return ucwords(trim(implode(' ', array_filter([$surname . trim($first), $initial, $suffix], static fn (string $part): bool => $part !== ''))));
    }

    public function address(string ...$parts): string
    {
        return ucwords(implode(', ', array_values(array_filter(array_map('trim', $parts), static fn (string $part): bool => $part !== ''))));
    }

    public function decimal(string|int|float|null $value): float
    {
        return (float) str_replace(',', '', trim((string) $value));
    }

    public function ordinal(int $number): string
    {
        $suffix = (($number % 100) >= 11 && ($number % 100) <= 13) ? 'th' : match ($number % 10) { 1 => 'st', 2 => 'nd', 3 => 'rd', default => 'th' };
        return $number . $suffix;
    }

    public function periods(string $computation = ''): array
    {
        $periods = [1 => 'Period 1', 2 => 'Period 2', 3 => 'Period 3', 4 => 'Period 4'];
        $ids = match ($computation) {
            'Monthly' => [1],
            'Weekly' => [1, 2, 3, 4],
            'Semimonthly', 'Bi-Monthly' => [1, 2],
            default => [1, 2],
        };
        return array_map(static fn (int $id): array => ['id' => $id, 'val' => $periods[$id]], $ids);
    }

    public function adjustmentTypes(): array
    {
        return [['id' => '1', 'val' => 'Credit'], ['id' => '-1', 'val' => 'Debit'], ['id' => '2', 'val' => 'From Voucher']];
    }

    public function adjustmentType(string $type = ''): array|string|null
    {
        if ($type === '') {
            return $this->adjustmentTypes();
        }
        foreach ($this->adjustmentTypes() as $item) {
            if ($item['id'] === $type) {
                return $item['val'];
            }
        }
        return null;
    }

    public function salaryPeriods(): array
    {
        return ['Monthly', 'Semimonthly', 'Weekly', 'Daily'];
    }

    public function setPeriods(string $period): array
    {
        return match (strtolower($period)) {
            'weekly' => ['Period 1', 'Period 2', 'Period 3', 'Period 4'],
            'monthly', 'semimonthly', 'daily' => ['Period 1', 'Period 2'],
            default => [],
        };
    }

    public function salutation(string $gender): string
    {
        return strtoupper($gender) === 'F' ? 'Madam' : 'Sir';
    }

    public function pronoun(string $gender, bool $possessive = false): string
    {
        return strtoupper($gender) === 'F' ? 'Her' : ($possessive ? 'His' : 'Him');
    }

    public function courtesyTitle(string $gender): string
    {
        return strtoupper($gender) === 'F' ? 'Ms.' : 'Mr.';
    }

    public function monthName(int $month, bool $short = false): ?string
    {
        if ($month < 1 || $month > 12) {
            return null;
        }
        return date($short ? 'M' : 'F', mktime(0, 0, 0, $month, 1, 2000));
    }

    public function tagalogMonth(int $month): ?string
    {
        return [1 => 'Enero', 2 => 'Pebrero', 3 => 'Marso', 4 => 'Abril', 5 => 'Mayo', 6 => 'Hunyo', 7 => 'Hulyo', 8 => 'Agosto', 9 => 'Septembre', 10 => 'Oktubre', 11 => 'Nobyembre', 12 => 'Disyembre'][$month] ?? null;
    }

    public function yearRange(int $startYear = 2003, ?int $currentYear = null): array
    {
        $currentYear ??= (int) date('Y');
        return $startYear > $currentYear + 1 ? [] : range($currentYear + 1, $startYear, -1);
    }

    public function restDays(): array
    {
        return ['Saturday', 'Sunday'];
    }

    public function longServiceAppointmentCode(): string
    {
        return 'P';
    }

    public function constantWorkHours(string $break = '00:00'): string
    {
        return sprintf('%02d:00', (int) floor(9 - ($this->minutes($break) / 60)));
    }

    public function secondsToTime(int $minutes): string
    {
        $hours = (int) floor($minutes / 60);
        $remaining = $minutes - ($hours * 60);
        $hourLabel = $hours > 0 ? sprintf('%02d', $hours) . ($hours > 1 ? ' hrs' : ' hr') : '00 hr';
        $minuteLabel = $remaining > 0 ? sprintf('%02d', $remaining) . ($remaining > 1 ? ' mins' : ' min') : '00 min';
        return $hourLabel . ' and ' . $minuteLabel;
    }

    public function daySuffix(int $day): string
    {
        return $this->ordinal($day);
    }

    public function numberOrder(int $years): ?string
    {
        return [1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', 5 => 'Fifth', 6 => 'Sixth', 7 => 'Seventh', 8 => 'Eighth', 9 => 'Ninth', 10 => 'Tenth', 11 => 'Eleventh', 12 => 'Twelfth', 13 => 'Thirteenth', 14 => 'Fourteenth'][$years] ?? null;
    }

    public function middleInitialText(string $value): string
    {
        $value = trim(str_replace('.', '', $value));
        return $value === '' ? '' : mb_strtoupper(mb_substr($value, 0, 1)) . '. ';
    }

    public function dates(string $from, string $to): array
    {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if ($start === false || $end === false || $start->format('Y-m-d') !== $from || $end->format('Y-m-d') !== $to || $start > $end) {
            throw new InvalidArgumentException('Enter a valid date range.');
        }
        $dates = [];
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            $dates[] = $date->format('Y-m-d');
        }
        return $dates;
    }

    /** @param list<string>|list<array{holidayDate?:string}> $holidays */
    public function weekdays(string $from, string $to, array $holidays = []): array
    {
        $holidayDates = array_map(static fn ($holiday): string => is_array($holiday) ? (string) ($holiday['holidayDate'] ?? '') : (string) $holiday, $holidays);
        return array_values(array_filter($this->dates($from, $to), static fn (string $date): bool => (int) (new DateTimeImmutable($date))->format('N') < 6 && ! in_array($date, $holidayDates, true)));
    }

    public function minutes(string $time): int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim($time), $matches) || (int) $matches[1] > 23 || (int) $matches[2] > 59) {
            throw new InvalidArgumentException('Enter a valid 24-hour time.');
        }
        return (int) $matches[1] * 60 + (int) $matches[2];
    }

    private function middleInitial(string $middle, string $initial): string
    {
        $value = trim($initial) !== '' ? $initial : $middle;
        $value = trim(str_replace('.', '', $value));
        return $value === '' ? '' : mb_strtoupper(mb_substr($value, 0, 1)) . '.';
    }
}
