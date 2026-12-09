<?php

declare(strict_types=1);

namespace FreePBX\modules;

use FreePBX\modules\Elgumain\WebhookHelper;
use PDO;

require_once __DIR__ . '/lib/WebhookHelper.php';

class Elgumain extends \FreePBX_Helpers implements \BMO
{
    private const SOUNDS_DIR = '/var/lib/asterisk/sounds/en/custom/lgu';
    private const DIALPLAN_FILE = 'extensions_elgumain.conf';

    public function __construct($freepbx = null)
    {
        if ($freepbx === null) {
            throw new \RuntimeException('Not given a FreePBX Object');
        }
        $this->FreePBX = $freepbx;
        $this->db      = $freepbx->Database;
    }

    public function install(): void
    {
        $defaults = [
            'enabled'                 => '1',
            'webhook_url'             => 'https://main.paete.gov.ph/api/pbx/webhook',
            'webhook_secret'          => '',
            'verify_ssl'              => '0',
            'http_timeout'            => '4',
            'ami_host'                => '127.0.0.1',
            'ami_port'                => '5038',
            'ami_user'                => 'lgu_ci4_originate',
            'ami_secret'              => '',
            'broadcast_callback_dtmf' => '1',
        ];

        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO elgumain_settings (setting_key, setting_value) VALUES (:k, :v)'
        );
        foreach ($defaults as $k => $v) {
            $stmt->execute([':k' => $k, ':v' => $v]);
        }

        if (! is_dir(self::SOUNDS_DIR)) {
            @mkdir(self::SOUNDS_DIR, 0775, true);
        }
        @chown(self::SOUNDS_DIR, 'asterisk');
        @chgrp(self::SOUNDS_DIR, 'asterisk');
    }

    public function uninstall(): void
    {
        $etcDir = rtrim((string) $this->FreePBX->Config->get('ASTETCDIR'), '/');
        $confPath = $etcDir . '/' . self::DIALPLAN_FILE;
        if (is_file($confPath)) {
            @unlink($confPath);
        }
    }

    public function backup(): void
    {
    }

    public function restore($backup): void
    {
    }

    public function doConfigPageInit($page): void
    {
        if ($page !== 'elgumain' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }

        if (($_POST['action'] ?? '') !== 'save_settings') {
            return;
        }

        $settings = $this->getSettings();
        $updates = [
            'enabled'                 => ! empty($_POST['enabled']) ? '1' : '0',
            'webhook_url'             => trim((string) ($_POST['webhook_url'] ?? '')),
            'verify_ssl'              => ! empty($_POST['verify_ssl']) ? '1' : '0',
            'http_timeout'            => (string) max(1, min(30, (int) ($_POST['http_timeout'] ?? 4))),
            'ami_host'                => trim((string) ($_POST['ami_host'] ?? '127.0.0.1')),
            'ami_port'                => (string) max(1, (int) ($_POST['ami_port'] ?? 5038)),
            'ami_user'                => trim((string) ($_POST['ami_user'] ?? 'lgu_ci4_originate')),
            'broadcast_callback_dtmf' => ! empty($_POST['broadcast_callback_dtmf']) ? '1' : '0',
        ];

        $newWebhookSecret = trim((string) ($_POST['webhook_secret'] ?? ''));
        if ($newWebhookSecret !== '') {
            $updates['webhook_secret'] = $newWebhookSecret;
        } elseif (isset($settings['webhook_secret'])) {
            $updates['webhook_secret'] = $settings['webhook_secret'];
        }

        $newAmiSecret = trim((string) ($_POST['ami_secret'] ?? ''));
        if ($newAmiSecret !== '') {
            $updates['ami_secret'] = $newAmiSecret;
        } elseif (isset($settings['ami_secret'])) {
            $updates['ami_secret'] = $settings['ami_secret'];
        }

        $stmt = $this->db->prepare(
            'REPLACE INTO elgumain_settings (setting_key, setting_value) VALUES (:k, :v)'
        );
        foreach ($updates as $k => $v) {
            $stmt->execute([':k' => $k, ':v' => $v]);
        }

        needreload();
    }

    public function showPage(): string
    {
        $settings   = $this->getSettings();
        $logs       = $this->getRecentLogs(25);
        $daemonInfo = $this->getDaemonStatus();
        $soundsOk   = is_dir(self::SOUNDS_DIR) && is_writable(self::SOUNDS_DIR);
        $etcDir     = rtrim((string) $this->FreePBX->Config->get('ASTETCDIR'), '/');
        $dialplanOk = is_file($etcDir . '/' . self::DIALPLAN_FILE);

        return load_view(__DIR__ . '/views/main.php', [
            'settings'   => $settings,
            'logs'       => $logs,
            'daemonInfo' => $daemonInfo,
            'soundsDir'  => self::SOUNDS_DIR,
            'soundsOk'   => $soundsOk,
            'dialplanOk' => $dialplanOk,
        ]);
    }

    public function genConfig(): array
    {
        $settings = $this->getSettings();
        $allowCallback = ($settings['broadcast_callback_dtmf'] ?? '1') === '1';

        $dialplan = "; Managed by FreePBX eLGU Main Integration (elgumain) - do not edit manually\n"
            . "[lgu-tts-broadcast]\n"
            . "exten => s,1,NoOp(eLGU TTS Broadcast Recipient=\${LGU_REF_ID} File=\${LGU_TTS_FILE})\n"
            . " same => n,Answer()\n"
            . " same => n,Wait(0.5)\n"
            . " same => n,Set(LGU_LOOP=0)\n"
            . " same => n,Set(LGU_MAX=\${IF(\$[\"\${LGU_TTS_REPEAT}\" != \"\"]?\${LGU_TTS_REPEAT}:1)})\n"
            . " same => n(playloop),Set(LGU_LOOP=\$[\${LGU_LOOP} + 1])\n";

        if ($allowCallback) {
            $dialplan .= " same => n,Background(\${LGU_TTS_FILE})\n"
                . " same => n,GotoIf(\$[\${LGU_LOOP} < \${LGU_MAX}]?playloop)\n"
                . " same => n,GotoIf(\$[\"\${LGU_CALLBACK_EXT}\" = \"\"]?done)\n"
                . " same => n,WaitExten(4)\n"
                . " same => n(done),Hangup()\n"
                . "exten => 1,1,NoOp(eLGU Broadcast Callback to \${LGU_CALLBACK_EXT})\n"
                . " same => n,GotoIf(\$[\"\${LGU_CALLBACK_EXT}\" = \"\"]?done,1)\n"
                . " same => n,Goto(from-internal,\${LGU_CALLBACK_EXT},1)\n"
                . "exten => i,1,Hangup()\n"
                . "exten => t,1,Hangup()\n";
        } else {
            $dialplan .= " same => n,Playback(\${LGU_TTS_FILE})\n"
                . " same => n,GotoIf(\$[\${LGU_LOOP} < \${LGU_MAX}]?playloop)\n"
                . " same => n,Hangup()\n";
        }

        return [self::DIALPLAN_FILE => $dialplan];
    }

    public function writeConfig($conf): void
    {
        $this->FreePBX->WriteConfig($conf);

        $etcDir = rtrim((string) $this->FreePBX->Config->get('ASTETCDIR'), '/');
        $customConf = $etcDir . '/extensions_custom.conf';
        $includeLine = '#include ' . self::DIALPLAN_FILE;

        if (is_file($customConf)) {
            $contents = (string) file_get_contents($customConf);
            if (! str_contains($contents, $includeLine)) {
                $contents = rtrim($contents) . "\n\n" . $includeLine . "\n";
                @file_put_contents($customConf, $contents);
            }
        } else {
            @file_put_contents($customConf, $includeLine . "\n");
        }
    }

    public function ajaxRequest($req, &$setting): bool
    {
        return in_array($req, ['test_webhook', 'daemon_status'], true);
    }

    public function ajaxHandler(): array
    {
        $cmd = (string) ($_REQUEST['command'] ?? '');
        if ($cmd === 'daemon_status') {
            return ['status' => true, 'daemon' => $this->getDaemonStatus()];
        }

        if ($cmd === 'test_webhook') {
            $settings = $this->getSettings();
            $uid = 'pbx_test_' . bin2hex(random_bytes(4));
            $payload = [
                'Event'           => 'Hangup',
                'Uniqueid'        => $uid,
                'Linkedid'        => $uid,
                'CallerIDNum'     => '100',
                'CallerIDName'    => 'FreePBX 17 Integration Test',
                'DestCallerIDNum' => '100',
                'DestExtension'   => '100',
                'call_direction'  => 'internal',
                'disposition'     => 'NO ANSWER',
                'duration_sec'    => 0,
                'billsec'         => 0,
                'timestamp'       => date('Y-m-d H:i:s'),
            ];

            $res = WebhookHelper::postWebhook(
                (string) ($settings['webhook_url'] ?? ''),
                (string) ($settings['webhook_secret'] ?? ''),
                $payload,
                ($settings['verify_ssl'] ?? '0') === '1',
                max(1, (int) ($settings['http_timeout'] ?? 4))
            );

            $this->logWebhookResult('TestPing', $uid, $res['http_status'], $res['ok'], $res['error']);

            return [
                'status'      => $res['ok'],
                'http_status' => $res['http_status'],
                'message'     => $res['ok']
                    ? 'Webhook delivered and HMAC signature accepted by elguMAIN (HTTP ' . $res['http_status'] . ').'
                    : ($res['error'] ?: 'Webhook delivery failed.'),
            ];
        }

        return ['status' => false, 'message' => 'Unknown command.'];
    }

    /**
     * @return array<string, string>
     */
    public function getSettings(): array
    {
        $rows = $this->db->query('SELECT setting_key, setting_value FROM elgumain_settings')->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRecentLogs(int $limit = 25): array
    {
        $stmt = $this->db->prepare('SELECT * FROM elgumain_webhook_logs ORDER BY id DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array{active: bool, state: string}
     */
    public function getDaemonStatus(): array
    {
        $out = [];
        $code = 1;
        @exec('systemctl is-active elgumain-webhook.service 2>/dev/null', $out, $code);
        $state = trim((string) ($out[0] ?? 'unknown'));
        return [
            'active' => $code === 0 && $state === 'active',
            'state'  => $state !== '' ? $state : 'inactive',
        ];
    }

    private function logWebhookResult(string $event, string $uniqueid, int $httpStatus, bool $ok, string $error): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO elgumain_webhook_logs (event_name, uniqueid, http_status, success, error_message, created_at)
             VALUES (:ev, :uid, :st, :ok, :err, NOW())'
        );
        $stmt->execute([
            ':ev'  => $event,
            ':uid' => $uniqueid,
            ':st'  => $httpStatus,
            ':ok'  => $ok ? 1 : 0,
            ':err' => $error !== '' ? substr($error, 0, 250) : null,
        ]);
    }
}
