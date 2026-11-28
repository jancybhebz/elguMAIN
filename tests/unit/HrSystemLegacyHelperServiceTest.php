<?php

namespace Tests\Unit;

use App\Services\HrSystem\LegacyHelperService;
use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;

final class HrSystemLegacyHelperServiceTest extends CIUnitTestCase
{
    public function testFormatsNameAndAddressFromNonEmptyParts(): void
    {
        $helpers = new LegacyHelperService();
        $this->assertSame('Dela Cruz, Juan P. Jr.', $helpers->fullName('Juan', 'Dela Cruz', 'Pedro', '', 'Jr.'));
        $this->assertSame('Purok 1, Brgy. San Roque, Paete', $helpers->address('Purok 1', '', 'Brgy. San Roque', 'Paete'));
    }

    public function testFormatsPayrollAndOrdinalValues(): void
    {
        $helpers = new LegacyHelperService();
        $this->assertSame(1234.5, $helpers->decimal('1,234.50'));
        $this->assertSame('11th', $helpers->ordinal(11));
        $this->assertSame('23rd', $helpers->ordinal(23));
        $this->assertSame([['id' => 1, 'val' => 'Period 1']], $helpers->periods('Monthly'));
        $this->assertCount(4, $helpers->periods('Weekly'));
        $this->assertSame('Credit', $helpers->adjustmentType('1'));
        $this->assertSame(['Period 1', 'Period 2', 'Period 3', 'Period 4'], $helpers->setPeriods('weekly'));
        $this->assertSame('Him', $helpers->pronoun('M'));
        $this->assertSame('His', $helpers->pronoun('M', true));
        $this->assertSame('Nobyembre', $helpers->tagalogMonth(11));
        $this->assertSame('First', $helpers->numberOrder(1));
        $this->assertSame('08:00', $helpers->constantWorkHours('01:00'));
    }

    public function testExpandsDateRangesAndExcludesWeekendsAndHolidays(): void
    {
        $helpers = new LegacyHelperService();
        $this->assertSame(['2026-11-27', '2026-11-30'], $helpers->weekdays('2026-11-27', '2026-11-30', ['2026-11-28']));
        $this->assertSame(510, $helpers->minutes('08:30'));
    }

    public function testRejectsInvalidDateAndTimeRanges(): void
    {
        $helpers = new LegacyHelperService();
        try {
            $helpers->dates('2026-02-30', '2026-03-01');
            $this->fail('Expected invalid dates to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }
        $this->expectException(InvalidArgumentException::class);
        $helpers->minutes('25:00');
    }
}
