<?php

namespace Tests\Unit\SocialWelfare;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\SocialWelfare\Services\ComplianceReportService;
use Modules\SocialWelfare\Services\EncryptionService;

class ComplianceReportAndEncryptionTest extends CIUnitTestCase
{
    public function testAmountToWordsFormatsPhilippinePesosAndCentavos(): void
    {
        $this->assertSame('Five Thousand Pesos Only', ComplianceReportService::amountToWords(5000.00));
        $this->assertSame('One Thousand Two Hundred Fifty Pesos and 75/100 Only', ComplianceReportService::amountToWords(1250.75));
        $this->assertSame('One Peso Only', ComplianceReportService::amountToWords(1.00));
    }

    public function testVerificationHashRoundTrip(): void
    {
        $controlNo = '2026-12-AICS-00412';
        $hash = EncryptionService::generateVerificationHash($controlNo);

        $this->assertSame(16, strlen($hash));
        $this->assertTrue(EncryptionService::verifyHash($controlNo, $hash));
        $this->assertFalse(EncryptionService::verifyHash('2026-12-AICS-99999', $hash));
    }
}
