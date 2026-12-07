<?php

namespace Tests\Unit;

use App\Controllers\NotificationController;
use App\Services\HuaweiSmsGateway;
use App\Services\NotificationService;
use App\Services\SystemMessagingSettings;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Database;
use Config\Services;
use ReflectionMethod;
use RuntimeException;

final class NotificationSmsTest extends CIUnitTestCase
{
    private function createInMemoryDb(): BaseConnection
    {
        $db = Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
        ], false);

        $db->query('CREATE TABLE sys_notification_templates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            template_key TEXT,
            category TEXT,
            title_template TEXT,
            body_template TEXT,
            email_subject TEXT,
            email_body TEXT,
            sms_body TEXT,
            default_priority TEXT,
            active INTEGER,
            updated_at TEXT
        )');
        $db->query("INSERT INTO sys_notification_templates (template_key, category, title_template, body_template, default_priority, active) VALUES ('system_maintenance', 'System', 'Notice', '{message}', 'normal', 1)");

        $db->query('CREATE TABLE sys_notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category TEXT,
            type_key TEXT,
            priority TEXT,
            title TEXT,
            message TEXT,
            link_url TEXT,
            related_type TEXT,
            related_id INTEGER,
            created_by INTEGER,
            send_email INTEGER,
            send_sms INTEGER,
            created_at TEXT
        )');

        $db->query('CREATE TABLE sys_notification_recipients (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            notification_id INTEGER,
            user_id INTEGER,
            office_id INTEGER,
            is_read INTEGER,
            read_at TEXT,
            is_archived INTEGER,
            archived_at TEXT,
            deleted_at TEXT
        )');

        $db->query('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fullname TEXT,
            username TEXT,
            office_id INTEGER,
            email TEXT
        )');
        $db->query("INSERT INTO users (id, fullname, username, office_id, email) VALUES (1, 'Test User', 'test@paete.gov.ph', 2, 'test@paete.gov.ph')");

        return $db;
    }

    public function testDispatchSendsSmsToDefinedMobileNumbers(): void
    {
        $db = $this->createInMemoryDb();

        $settingsStore = $this->createMock(SystemMessagingSettings::class);
        $settingsStore->expects($this->once())
            ->method('get')
            ->with('sms')
            ->willReturn([
                'provider' => 'huawei',
                'api_url'  => 'http://192.168.8.1',
                'username' => 'admin',
                'password' => 'secret',
            ]);

        $sent = [];
        $gateway = $this->createMock(HuaweiSmsGateway::class);
        $gateway->expects($this->exactly(2))
            ->method('send')
            ->willReturnCallback(static function (array $config, string $number, string $message) use (&$sent): array {
                $sent[] = ['number' => $number, 'message' => $message];
                return ['ok' => true];
            });

        $service = new NotificationService($db, $settingsStore, $gateway);
        $notifId = $service->dispatch('system_maintenance', [1], ['message' => 'Scheduled maintenance'], [
            'title'      => 'System Advisory',
            'message'    => 'Scheduled maintenance',
            'send_sms'   => true,
            'sms_mobile' => ['+639171234567', '09181234567', '+639171234567'],
        ]);

        $this->assertGreaterThan(0, $notifId);
        $row = $db->table('sys_notifications')->where('id', $notifId)->get()->getRowArray();
        $this->assertSame(1, (int) $row['send_sms']);
        $this->assertSame([
            ['number' => '+639171234567', 'message' => 'System Advisory: Scheduled maintenance'],
            ['number' => '09181234567', 'message' => 'System Advisory: Scheduled maintenance'],
        ], $sent);
    }

    public function testDispatchContinuesWhenSmsGatewayThrows(): void
    {
        $db = $this->createInMemoryDb();

        $settingsStore = $this->createMock(SystemMessagingSettings::class);
        $settingsStore->method('get')->with('sms')->willReturn([
            'provider' => 'huawei',
            'api_url'  => 'http://192.168.8.1',
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $gateway = $this->createMock(HuaweiSmsGateway::class);
        $gateway->method('send')->willThrowException(new RuntimeException('Modem unreachable'));

        $service = new NotificationService($db, $settingsStore, $gateway);
        $notifId = $service->dispatch('system_maintenance', [1], ['message' => 'Hello'], [
            'title'      => 'Alert',
            'message'    => 'Hello',
            'send_sms'   => true,
            'sms_mobile' => '09171234567',
        ]);

        $this->assertGreaterThan(0, $notifId);
        $this->assertSame(1, $db->table('sys_notification_recipients')->where('notification_id', $notifId)->countAllResults());
    }

    public function testDispatchDoesNotSendSmsWhenDisabled(): void
    {
        $db = $this->createInMemoryDb();

        $settingsStore = $this->createMock(SystemMessagingSettings::class);
        $settingsStore->expects($this->never())->method('get');

        $gateway = $this->createMock(HuaweiSmsGateway::class);
        $gateway->expects($this->never())->method('send');

        $service = new NotificationService($db, $settingsStore, $gateway);
        $notifId = $service->dispatch('system_maintenance', [1], ['message' => 'Hello'], [
            'title'      => 'Alert',
            'message'    => 'Hello',
            'send_sms'   => false,
            'sms_mobile' => '09171234567',
        ]);

        $row = $db->table('sys_notifications')->where('id', $notifId)->get()->getRowArray();
        $this->assertSame(0, (int) $row['send_sms']);
    }

    public function testControllerParseSmsNumbersValidation(): void
    {
        $controller = new NotificationController();
        $method = new ReflectionMethod(NotificationController::class, 'parseSmsNumbers');
        $method->setAccessible(true);

        $this->assertSame(['+639171234567', '09181234567'], $method->invoke($controller, ' +639171234567 , 09181234567 , +639171234567 '));
        $this->assertNull($method->invoke($controller, ''));
        $this->assertNull($method->invoke($controller, 'invalid-number'));
        $this->assertNull($method->invoke($controller, '12345'));
    }

    public function testNotificationViewIncludesSmsCheckboxAndButtonSpinner(): void
    {
        $view = file_get_contents(APPPATH . 'Views/notifications/index.php');
        $this->assertIsString($view);
        $this->assertStringContainsString('name="send_sms"', $view);
        $this->assertStringContainsString('id="notifSmsCheck"', $view);
        $this->assertStringContainsString('name="sms_mobile"', $view);
        $this->assertStringContainsString('id="notifSmsMobile"', $view);
        $this->assertStringContainsString('id="sendNotifSubmitBtn"', $view);
        $this->assertStringContainsString('spinner-border spinner-border-sm', $view);
    }
}
