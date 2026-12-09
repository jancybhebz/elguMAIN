<?php

namespace Tests\Unit;

use App\Services\BusinessPermitService;
use CodeIgniter\Test\CIUnitTestCase;

final class BusinessPermitServiceTest extends CIUnitTestCase
{
    public function testFormatRecordNumberFormatsCaseAndNoticeNumbers(): void
    {
        $this->assertSame('C00000001', BusinessPermitService::formatRecordNumber('case', 1));
        $this->assertSame('C00000123', BusinessPermitService::formatRecordNumber('case', 123));
        $this->assertSame('N00000001', BusinessPermitService::formatRecordNumber('notice', 1));
        $this->assertSame('N00009999', BusinessPermitService::formatRecordNumber('notice', 9999));
        $this->assertSame('', BusinessPermitService::formatRecordNumber('compliance', 1));
    }

    public function testOwnerFullNameCombinesAvailableOwnerParts(): void
    {
        $this->assertSame('Juan M. Dela Cruz Jr.', BusinessPermitService::ownerFullName([
            'first_name' => 'Juan',
            'middle_name' => 'M.',
            'last_name' => 'Dela Cruz',
            'extension_name' => 'Jr.',
        ]));

        $this->assertSame('Maria Santos', BusinessPermitService::ownerFullName([
            'raw_data_json' => json_encode([
                'first_name' => 'Maria',
                'last_name' => 'Santos',
            ]),
        ]));
    }

    public function testOwnerEmailResolvesFromEstablishmentOrRawJson(): void
    {
        $this->assertSame('owner@example.com', BusinessPermitService::ownerEmail([
            'email_address' => 'owner@example.com',
        ]));

        $this->assertSame('raw@example.com', BusinessPermitService::ownerEmail([
            'raw_data_json' => json_encode([
                'email_address' => 'raw@example.com',
            ]),
        ]));
    }
}
