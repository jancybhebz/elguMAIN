<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use FreePBX\modules\Elgumain\WebhookHelper;

require_once ROOTPATH . 'integrations/freepbx/elgumain/lib/WebhookHelper.php';

class FreepbxIntegrationModuleTest extends CIUnitTestCase
{
    public function testModuleManifestTargetsFreePbx17(): void
    {
        $xmlPath = ROOTPATH . 'integrations/freepbx/elgumain/module.xml';
        $this->assertFileExists($xmlPath);

        $xml = simplexml_load_file($xmlPath);
        $this->assertNotFalse($xml);
        $this->assertSame('elgumain', (string) $xml->rawname);
        $this->assertSame('17.0', (string) $xml->supported->version);
    }

    public function testWebhookSignatureMatchesElguMainHmacExpectation(): void
    {
        $secret = 'test_hmac_secret_12345';
        $payload = ['Event' => 'DialBegin', 'Uniqueid' => '1733650000.12'];
        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $signature = WebhookHelper::signPayload($rawBody, $secret);
        $this->assertStringStartsWith('sha256=', $signature);

        $hex = substr($signature, 7);
        $expected = hash_hmac('sha256', $rawBody, $secret);
        $this->assertTrue(hash_equals($expected, $hex));
    }

    public function testBuildEventPayloadPreservesLguVarsAndHangupStats(): void
    {
        $state = [
            'Uniqueid'     => '1733650000.99',
            'Linkedid'     => '1733650000.98',
            'CallerIDNum'  => '09171234567',
            'CallerIDName' => 'Juan Dela Cruz',
            'Exten'        => '101',
            'LGU_REF_TYPE' => 'broadcast_recipient',
            'LGU_REF_ID'   => '42',
            'LGU_USER_ID'  => '7',
            'answered'     => '1',
            'answered_at'  => (string) (time() - 15),
            'started_at'   => (string) (time() - 20),
        ];

        $payload = WebhookHelper::buildEventPayload([
            'Event'     => 'Hangup',
            'Uniqueid'  => '1733650000.99',
            'Cause'     => '16',
            'Cause-txt' => 'Normal Clearing',
        ], $state);

        $this->assertSame('Hangup', $payload['Event']);
        $this->assertSame('1733650000.99', $payload['Uniqueid']);
        $this->assertSame('1733650000.98', $payload['Linkedid']);
        $this->assertSame('09171234567', $payload['CallerIDNum']);
        $this->assertSame('101', $payload['DestExtension']);
        $this->assertSame('broadcast_recipient', $payload['LGU_REF_TYPE']);
        $this->assertSame('42', $payload['LGU_REF_ID']);
        $this->assertSame('7', $payload['LGU_USER_ID']);
        $this->assertSame('ANSWERED', $payload['disposition']);
        $this->assertGreaterThanOrEqual(15, $payload['billsec']);
        $this->assertGreaterThanOrEqual(20, $payload['duration_sec']);
    }
}
