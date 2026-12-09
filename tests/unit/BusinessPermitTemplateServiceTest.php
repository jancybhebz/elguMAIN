<?php

namespace Tests\Unit;

use App\Services\BusinessPermitTemplateService;
use CodeIgniter\Test\CIUnitTestCase;
use DomainException;

final class BusinessPermitTemplateServiceTest extends CIUnitTestCase
{
    public function testValidateContentRejectsUnsafeTagsAndExternalAssets(): void
    {
        $service = new BusinessPermitTemplateService();

        $this->expectException(DomainException::class);
        $service->validateContent('<p>Hello {{business_name}}</p><script>alert(1)</script>', '');
    }

    public function testValidateContentRejectsUnsupportedTokens(): void
    {
        $service = new BusinessPermitTemplateService();

        $this->expectException(DomainException::class);
        $service->validateContent('<p>Hello {{unknown_token_xyz}}</p>', '');
    }

    public function testValidateContentAcceptsValidBusinessPermitTokens(): void
    {
        $service = new BusinessPermitTemplateService();

        $service->validateContent(
            '<h1>{{business_name}}</h1><p>{{owner_full_name}} · {{permit_no}} · {{record_title}}</p>',
            'h1 { color: #1e3a5f; }'
        );

        $this->assertContains('business_identification_number', BusinessPermitTemplateService::allowedTokens());
        $this->assertContains('record_title', BusinessPermitTemplateService::allowedTokens());
    }

    public function testResolveTokensCombinesEstablishmentRecordAndSystemValues(): void
    {
        $service = new BusinessPermitTemplateService();
        $tokens = $service->resolveTokens(
            [
                'issuance_type' => 'certification',
                'title' => 'Notice of Inspection',
                'status' => 'issued',
                'reference_no' => 'BPLO-2026-01',
                'recipient' => '',
                'start_date' => '2026-12-01',
                'due_date' => '2026-12-15',
                'notes' => 'Display permit prominently.',
            ],
            [
                'business_name' => 'Paete Crafts',
                'business_identification_number' => 'BIN-001',
                'permit_no' => 'BP-2026-10',
                'barangay' => 'Quinale',
                'raw_data_json' => json_encode([
                    'business_name' => 'Paete Crafts',
                    'business_identification_number' => 'BIN-001',
                    'permit_no' => 'BP-2026-10',
                    'first_name' => 'Juan',
                    'last_name' => 'Dela Cruz',
                ]),
            ],
            ['application_name' => 'Municipality of Paete']
        );

        $this->assertSame('Paete Crafts', $tokens['business_name']);
        $this->assertSame('Juan Dela Cruz', $tokens['owner_full_name']);
        $this->assertSame('Juan Dela Cruz', $tokens['recipient']);
        $this->assertSame('Certification', $tokens['issuance_type']);
        $this->assertSame('Notice of Inspection', $tokens['record_title']);
        $this->assertSame('Issued', $tokens['record_status']);
        $this->assertSame('Municipality of Paete', $tokens['system_name']);
        $this->assertSame('Quinale', $tokens['business_barangay']);
    }
}
