<?php

namespace Tests\Unit;

use App\Services\HrSystem\WorkAuthorityRequest;
use CodeIgniter\Test\CIUnitTestCase;

final class WorkAuthorityRequestTest extends CIUnitTestCase
{
    public function testValidRequestIsNormalizedToLegacyDetailsShape(): void
    {
        $prepared = (new WorkAuthorityRequest())->prepare([
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-02',
            'time_from' => '08:30',
            'time_to' => '5:00 PM',
            'location' => 'Municipal Hall',
            'output' => 'Inspection report',
            'purpose' => 'Complete the scheduled inspection.',
            'remarks' => 'Bring the signed work plan.',
        ]);

        $this->assertSame([], $prepared['errors']);
        $this->assertSame('08:30:00 AM', $prepared['details']['time_from']);
        $this->assertSame('05:00:00 PM', $prepared['details']['time_to']);
        $this->assertSame('Municipal Hall', $prepared['details']['location']);
    }

    public function testRejectsInvalidDateRangeAndMissingRequiredFields(): void
    {
        $prepared = (new WorkAuthorityRequest())->prepare([
            'date_from' => '2026-02-30',
            'date_to' => '2026-02-01',
            'time_from' => '25:00',
            'time_to' => '',
        ]);

        $this->assertNotEmpty($prepared['errors']);
        $this->assertNull($prepared['details']['time_from']);
        $this->assertNull($prepared['details']['time_to']);
        $this->assertStringContainsString('date range', implode(' ', $prepared['errors']));
        $this->assertStringContainsString('location', implode(' ', $prepared['errors']));
    }

    public function testEnforcesLegacyFieldLengths(): void
    {
        $prepared = (new WorkAuthorityRequest())->prepare([
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
            'time_from' => '08:00',
            'time_to' => '09:00',
            'location' => str_repeat('L', 501),
            'output' => str_repeat('O', 501),
            'purpose' => str_repeat('P', 2001),
            'remarks' => str_repeat('R', 2001),
        ]);

        $this->assertCount(3, $prepared['errors']);
    }
}
