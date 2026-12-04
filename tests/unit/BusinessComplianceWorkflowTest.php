<?php

namespace Tests\Unit;

use App\Services\BusinessComplianceNoticeService;
use App\Services\BusinessInspectionService;
use App\Services\BusinessPermitTemplateService;
use CodeIgniter\Test\CIUnitTestCase;

final class BusinessComplianceWorkflowTest extends CIUnitTestCase
{
    public function testAllComplianceStarterTemplatesPassValidation(): void
    {
        $service = new BusinessPermitTemplateService();
        $starters = BusinessPermitTemplateService::starterTemplates();

        $names = array_column($starters, 'template_name');
        $this->assertContains('Inspection Findings Report', $names);
        $this->assertContains('Notice to Comply (NTC)', $names);
        $this->assertContains('Notice of Violation (NOV)', $names);
        $this->assertContains('Show Cause Order (SCO)', $names);
        $this->assertContains('Cease and Desist / Closure Order', $names);
        $this->assertContains('Certificate of Compliance', $names);
        $this->assertContains('Order Lifting Closure', $names);

        foreach ($starters as $starter) {
            $service->validateContent($starter['content_html'], $starter['content_css']);
        }
    }

    public function testInspectionAndNoticeConstantsAreDefined(): void
    {
        $this->assertArrayHasKey('BPLO', BusinessInspectionService::OFFICES);
        $this->assertArrayHasKey('SANITATION', BusinessInspectionService::OFFICES);
        $this->assertArrayHasKey('ENGINEERING', BusinessInspectionService::OFFICES);
        $this->assertArrayHasKey('ZONING', BusinessInspectionService::OFFICES);
        $this->assertArrayHasKey('MENRO', BusinessInspectionService::OFFICES);
        $this->assertArrayHasKey('BFP', BusinessInspectionService::OFFICES);

        $this->assertArrayHasKey('NTC', BusinessComplianceNoticeService::NOTICE_TYPES);
        $this->assertArrayHasKey('NOV', BusinessComplianceNoticeService::NOTICE_TYPES);
        $this->assertArrayHasKey('SCO', BusinessComplianceNoticeService::NOTICE_TYPES);
        $this->assertArrayHasKey('CLOSURE', BusinessComplianceNoticeService::NOTICE_TYPES);
        $this->assertArrayHasKey('CLEARANCE', BusinessComplianceNoticeService::NOTICE_TYPES);
        $this->assertArrayHasKey('LIFTING', BusinessComplianceNoticeService::NOTICE_TYPES);
    }
}
