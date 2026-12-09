<?php

namespace Tests\Unit;

use App\Libraries\Freepbx\AmiOriginateClient;
use App\Libraries\Freepbx\PrivacyMaskingHelper;
use App\Libraries\Freepbx\TtsSynthesizerService;
use App\Models\PbxSettingModel;
use CodeIgniter\Test\CIUnitTestCase;

class FreepbxModuleTest extends CIUnitTestCase
{
    public function testPrivacyMaskingMasksMobileLandlineAndCitizenNames(): void
    {
        $this->assertSame('0917-***-4567', PrivacyMaskingHelper::maskPhone('09171234567'));
        $this->assertSame('0917-***-4567', PrivacyMaskingHelper::maskPhone('+639171234567'));
        $this->assertSame('(049) ***-1234', PrivacyMaskingHelper::maskPhone('0495571234'));
        $this->assertSame('104', PrivacyMaskingHelper::maskPhone('104'));

        $this->assertSame('J*** D*** C***', PrivacyMaskingHelper::maskName('Juan Dela Cruz'));
        $this->assertSame('Paete Waterworks Corp.', PrivacyMaskingHelper::maskName('Paete Waterworks Corp.'));
        $this->assertSame('Barangay Quinale Council', PrivacyMaskingHelper::maskName('Barangay Quinale Council'));
    }

    public function testSsmlCompilationAppliesPhilippineTelephonyRules(): void
    {
        $tts = new TtsSynthesizerService();
        $ssml = $tts->compileSsml('Tumawag sa MDRRMO hotline 09171234567 para sa bayan ng Paete. Press 1 para sa tulong.', 0.95);

        $this->assertStringContainsString('<speak>', $ssml);
        $this->assertStringContainsString('<prosody rate="95%">', $ssml);
        $this->assertStringContainsString('<say-as interpret-as="characters">MDRRMO</say-as>', $ssml);
        $this->assertStringContainsString('<say-as interpret-as="digits">09171234567</say-as>', $ssml);
        $this->assertStringContainsString('<sub alias="Pah-eh-teh">Paete</sub>', $ssml);
        $this->assertStringContainsString('<break time="450ms"/>Press 1', $ssml);
    }

    public function testDialRegexSafeguardAllowsValidPhNumbersAndBlocksInternational(): void
    {
        $ami = new AmiOriginateClient();

        $this->assertTrue($ami->isAllowedNumber('09171234567'));
        $this->assertTrue($ami->isAllowedNumber('+639171234567'));
        $this->assertTrue($ami->isAllowedNumber('0495571234'));
        $this->assertTrue($ami->isAllowedNumber('101'));
        $this->assertFalse($ami->isAllowedNumber('0018005551234'));
        $this->assertFalse($ami->isAllowedNumber('abc123'));
    }

    public function testDefaultSettingsLoadedAndMasterDisabledByDefault(): void
    {
        $settings = new PbxSettingModel();
        $settings->invalidateCache();
        $all = $settings->getAllCached();

        $this->assertArrayHasKey('base_url', $all);
        $this->assertSame('http://192.168.10.45', $all['base_url']);
        $this->assertSame('Asia/Manila', $all['pbx_timezone']);
        $this->assertFalse($settings->isMasterEnabled());
    }
}
