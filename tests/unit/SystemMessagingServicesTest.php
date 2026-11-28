<?php

namespace Tests\Unit;

use App\Services\HuaweiSmsGateway;
use App\Services\SmsSegmentCalculator;
use App\Services\SmtpDeliveryService;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

final class SystemMessagingServicesTest extends CIUnitTestCase
{
    public function testGmailAuthorizationUrlRequestsOfflineSmtpAccess(): void
    {
        $url = (new SmtpDeliveryService())->authorizationUrl('gmail', 'client-id', 'client-secret', 'https://municipality.test/system-preferences/email/oauth-callback', 'state-value');
        $this->assertStringContainsString('accounts.google.com', $url);
        $this->assertStringContainsString('access_type=offline', $url);
        $this->assertStringContainsString('state=state-value', $url);
        $this->assertStringContainsString('mail.google.com', urldecode($url));
    }

    public function testOffice365AuthorizationUrlRequestsSmtpAndRefreshAccess(): void
    {
        $url = (new SmtpDeliveryService())->authorizationUrl('office365', 'client-id', 'client-secret', 'https://municipality.test/system-preferences/email/oauth-callback', 'state-value');
        $this->assertStringContainsString('login.microsoftonline.com', $url);
        $this->assertStringContainsString('SMTP.Send', urldecode($url));
        $this->assertStringContainsString('offline_access', urldecode($url));
    }

    public function testSmsSegmentsUseUnicodeEncodingWhenNeeded(): void
    {
        $calculator = new SmsSegmentCalculator();
        $this->assertSame('GSM-7', $calculator->calculate('Hello world')['encoding']);
        $this->assertSame('UCS-2', $calculator->calculate('Hello 👋')['encoding']);
    }

    public function testHuaweiGatewayRejectsPublicAddressesBeforeConnecting(): void
    {
        $this->expectException(RuntimeException::class);
        (new HuaweiSmsGateway())->health(['api_url' => 'http://8.8.8.8', 'username' => 'admin', 'password' => 'x']);
    }
}
