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
            role INTEGER,
            emp_number TEXT,
            email TEXT
        )');
        $db->query("INSERT INTO users (id, fullname, username, office_id, role, emp_number, email) VALUES (1, 'Test User', 'test@paete.gov.ph', 2, 1, 'EMP-001', 'test@paete.gov.ph')");
        $db->query("INSERT INTO users (id, fullname, username, office_id, role, emp_number, email) VALUES (2, 'No Mobile User', 'nomobile@paete.gov.ph', 2, 1, NULL, 'nomobile@paete.gov.ph')");

        $db->query('CREATE TABLE tblemppersonal (
            empNumber TEXT PRIMARY KEY,
            Mobile TEXT
        )');
        $db->query("INSERT INTO tblemppersonal (empNumber, Mobile) VALUES ('EMP-001', '0917-123-4567')");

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
        $this->assertStringContainsString('id="notifTemplatesTable"', $view);
        $this->assertStringContainsString('id="templateFormModal"', $view);
        $this->assertStringContainsString('id="viewTplModal"', $view);
        $this->assertStringContainsString('id="deleteTplModal"', $view);
        $this->assertStringContainsString('id="tplVariablesWrap"', $view);
        $this->assertStringContainsString('data-mobile=', $view);
        $this->assertStringContainsString('id="notifTemplateSelect"', $view);
        $this->assertStringContainsString('name="template_key"', $view);
        $this->assertStringContainsString('bootstrap.Modal.getInstance', $view);
        $this->assertStringNotContainsString('getOrCreateInstance', $view);
    }

    public function testResolveHrMobilesAndTemplateCrud(): void
    {
        $db = $this->createInMemoryDb();
        $service = new NotificationService($db);

        $users = $service->listUsersWithHrMobile();
        $this->assertCount(2, $users);
        $byId = [];
        foreach ($users as $u) {
            $byId[(int) $u['id']] = $u;
        }
        $this->assertSame('09171234567', $byId[1]['hr_mobile']);
        $this->assertSame('', $byId[2]['hr_mobile']);

        $this->assertSame(['09171234567'], $service->resolveHrMobilesForUsers([1, 2]));

        $this->assertContains('Transactions', $service->getTemplateCategories());
        $varMap = $service->getTemplateVariableMap();
        $this->assertContains('{number}', $varMap['Transactions']);

        $tplId = $service->createTemplate([
            'template_key'     => 'custom_notice',
            'category'         => 'System',
            'default_priority' => 'high',
            'title_template'   => 'Custom: {message}',
            'body_template'    => 'Details: {message}',
            'sms_body'         => 'SMS: {message}',
            'active'           => 1,
        ]);
        $this->assertGreaterThan(0, $tplId);
        $this->assertTrue($service->templateKeyExists('custom_notice'));
        $this->assertFalse($service->templateKeyExists('custom_notice', $tplId));

        $service->saveTemplate($tplId, [
            'template_key'     => 'custom_notice_v2',
            'category'         => 'Announcements',
            'default_priority' => 'urgent',
            'title_template'   => 'Updated: {title}',
            'body_template'    => 'Updated body',
            'sms_body'         => 'Updated SMS',
            'active'           => 0,
        ]);
        $updated = $db->table('sys_notification_templates')->where('id', $tplId)->get()->getRowArray();
        $this->assertSame('custom_notice_v2', $updated['template_key']);
        $this->assertSame('Announcements', $updated['category']);
        $this->assertSame(0, (int) $updated['active']);

        $service->deleteTemplate($tplId);
        $this->assertNull($db->table('sys_notification_templates')->where('id', $tplId)->get()->getRowArray());
    }
}
