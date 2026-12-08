#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * FreePBX 17 / Asterisk 22 AMI-to-Webhook Bridge Daemon for elguMAIN.
 *
 * Subscribes to Asterisk AMI events (DialBegin, BridgeEnter, Hangup, VarSet, Newchannel),
 * tracks channel variables (LGU_REF_TYPE, LGU_REF_ID, LGU_USER_ID), signs JSON payloads
 * with X-PBX-Signature: sha256=<hmac>, and POSTs to elguMAIN /api/pbx/webhook.
 */

use FreePBX\modules\Elgumain\WebhookHelper;

require_once __DIR__ . '/../lib/WebhookHelper.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from CLI.\n");
    exit(1);
}

$running = true;
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGTERM, static function () use (&$running): void {
        $running = false;
    });
    pcntl_signal(SIGINT, static function () use (&$running): void {
        $running = false;
    });
}

function connectFreePbxDb(): PDO
{
    $ampConf = [];
    $confFile = '/etc/freepbx.conf';
    if (! is_file($confFile)) {
        $confFile = '/etc/amportal.conf';
    }
    if (is_file($confFile)) {
        $lines = file($confFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            if (preg_match('/^\$amp_conf\[[\'"]([^\'"]+)[\'"]\]\s*=\s*[\'"]([^\'"]*)[\'"]\s*;/', trim($line), $m)) {
                $ampConf[$m[1]] = $m[2];
            }
        }
    }

    $host = $ampConf['AMPDBHOST'] ?? 'localhost';
    $name = $ampConf['AMPDBNAME'] ?? 'asterisk';
    $user = $ampConf['AMPDBUSER'] ?? 'freepbxuser';
    $pass = $ampConf['AMPDBPASS'] ?? '';

    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/**
 * @return array<string, string>
 */
function loadElgumainSettings(PDO $db): array
{
    $rows = $db->query('SELECT setting_key, setting_value FROM elgumain_settings')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[(string) $r['setting_key']] = (string) ($r['setting_value'] ?? '');
    }
    return $out;
}

function logDelivery(PDO $db, string $event, string $uniqueid, int $status, bool $ok, string $error): void
{
    try {
        $stmt = $db->prepare(
            'INSERT INTO elgumain_webhook_logs (event_name, uniqueid, http_status, success, error_message, created_at)
             VALUES (:ev, :uid, :st, :ok, :err, NOW())'
        );
        $stmt->execute([
            ':ev'  => substr($event, 0, 64),
            ':uid' => substr($uniqueid, 0, 64),
            ':st'  => $status,
            ':ok'  => $ok ? 1 : 0,
            ':err' => $error !== '' ? substr($error, 0, 250) : null,
        ]);
        $db->exec('DELETE FROM elgumain_webhook_logs WHERE id NOT IN (SELECT id FROM (SELECT id FROM elgumain_webhook_logs ORDER BY id DESC LIMIT 200) t)');
    } catch (Throwable $e) {
        fwrite(STDERR, '[elgumain-webhook] DB log error: ' . $e->getMessage() . "\n");
    }
}

/**
 * @param resource $sock
 * @param array<string, string> $headers
 */
function writeAmiAction($sock, array $headers): void
{
    $buf = '';
    foreach ($headers as $k => $v) {
        $buf .= $k . ': ' . str_replace(["\r", "\n"], '', $v) . "\r\n";
    }
    $buf .= "\r\n";
    @fwrite($sock, $buf);
}

/**
 * @return array<string, string>
 */
function parseAmiBlock(string $block): array
{
    $out = [];
    foreach (preg_split('/\r?\n/', trim($block)) ?: [] as $line) {
        $pos = strpos($line, ':');
        if ($pos === false) {
            continue;
        }
        $k = trim(substr($line, 0, $pos));
        $v = trim(substr($line, $pos + 1));
        if ($k !== '') {
            $out[$k] = $v;
        }
    }
    return $out;
}

fwrite(STDOUT, "[elgumain-webhook] Starting FreePBX 17 AMI-to-Webhook daemon...\n");

$db = null;
$channels = [];
$lastSettingsAt = 0;
$settings = [];

while ($running) {
    try {
        if ($db === null) {
            $db = connectFreePbxDb();
        }
        $settings = loadElgumainSettings($db);
        $lastSettingsAt = time();

        if (($settings['enabled'] ?? '1') !== '1') {
            sleep(5);
            continue;
        }

        $amiHost   = trim($settings['ami_host'] ?? '127.0.0.1') ?: '127.0.0.1';
        $amiPort   = max(1, (int) ($settings['ami_port'] ?? 5038));
        $amiUser   = trim($settings['ami_user'] ?? '');
        $amiSecret = (string) ($settings['ami_secret'] ?? '');

        if ($amiUser === '' || $amiSecret === '') {
            fwrite(STDERR, "[elgumain-webhook] Waiting for AMI credentials to be configured...\n");
            sleep(10);
            continue;
        }

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client("tcp://{$amiHost}:{$amiPort}", $errno, $errstr, 5);
        if (! is_resource($sock)) {
            fwrite(STDERR, "[elgumain-webhook] AMI connect failed ({$amiHost}:{$amiPort}): [{$errno}] {$errstr}\n");
            sleep(5);
            continue;
        }

        stream_set_timeout($sock, 5);
        @fgets($sock, 1024); // Banner

        writeAmiAction($sock, [
            'Action'   => 'Login',
            'Username' => $amiUser,
            'Secret'   => $amiSecret,
            'Events'   => 'call',
        ]);

        stream_set_blocking($sock, false);
        $buffer = '';
        $lastPing = time();

        fwrite(STDOUT, "[elgumain-webhook] Connected to AMI {$amiHost}:{$amiPort}.\n");

        while ($running && ! feof($sock)) {
            if (time() - $lastSettingsAt >= 15) {
                $settings = loadElgumainSettings($db);
                $lastSettingsAt = time();
                if (($settings['enabled'] ?? '1') !== '1') {
                    break;
                }
            }

            if (time() - $lastPing >= 30) {
                writeAmiAction($sock, ['Action' => 'Ping']);
                $lastPing = time();
            }

            $read = [$sock];
            $write = null;
            $except = null;
            $changed = @stream_select($read, $write, $except, 1, 0);
            if ($changed === false) {
                break;
            }
            if ($changed === 0) {
                continue;
            }

            $chunk = @fread($sock, 8192);
            if ($chunk === false || $chunk === '') {
                if (feof($sock)) {
                    break;
                }
                continue;
            }
            $buffer .= $chunk;

            while (($sep = strpos($buffer, "\r\n\r\n")) !== false) {
                $rawBlock = substr($buffer, 0, $sep);
                $buffer   = substr($buffer, $sep + 4);
                $ev       = parseAmiBlock($rawBlock);
                $evName   = $ev['Event'] ?? '';
                if ($evName === '') {
                    continue;
                }

                $uid = $ev['Uniqueid'] ?? '';
                if ($uid !== '') {
                    if (! isset($channels[$uid])) {
                        $channels[$uid] = [
                            'Uniqueid'   => $uid,
                            'started_at' => (string) time(),
                        ];
                    }
                    foreach (['Linkedid', 'CallerIDNum', 'CallerIDName', 'Exten', 'Channel'] as $k) {
                        if (! empty($ev[$k])) {
                            $channels[$uid][$k] = $ev[$k];
                        }
                    }
                    if ($evName === 'VarSet' && isset($ev['Variable'], $ev['Value'])) {
                        $var = $ev['Variable'];
                        if (in_array($var, ['LGU_REF_TYPE', 'LGU_REF_ID', 'LGU_USER_ID'], true)) {
                            $channels[$uid][$var] = $ev['Value'];
                        }
                    }
                    if ($evName === 'BridgeEnter') {
                        $channels[$uid]['answered']    = '1';
                        $channels[$uid]['answered_at'] = $channels[$uid]['answered_at'] ?? (string) time();
                    }
                    if ($evName === 'DialBegin' && ! empty($ev['DestExten'])) {
                        $channels[$uid]['DestExtension'] = $ev['DestExten'];
                    }
                }

                if (in_array($evName, ['DialBegin', 'BridgeEnter', 'Hangup'], true) && $uid !== '') {
                    $state   = $channels[$uid] ?? [];
                    $payload = WebhookHelper::buildEventPayload($ev, $state);
                    $res     = WebhookHelper::postWebhook(
                        (string) ($settings['webhook_url'] ?? ''),
                        (string) ($settings['webhook_secret'] ?? ''),
                        $payload,
                        ($settings['verify_ssl'] ?? '0') === '1',
                        max(1, (int) ($settings['http_timeout'] ?? 4))
                    );
                    logDelivery($db, $evName, $uid, $res['http_status'], $res['ok'], $res['error']);
                }

                if ($evName === 'Hangup' && $uid !== '') {
                    unset($channels[$uid]);
                    if (count($channels) > 500) {
                        $channels = array_slice($channels, -200, null, true);
                    }
                }
            }
        }

        @fclose($sock);
    } catch (Throwable $e) {
        fwrite(STDERR, '[elgumain-webhook] Loop error: ' . $e->getMessage() . "\n");
        $db = null;
        sleep(5);
    }
}

fwrite(STDOUT, "[elgumain-webhook] Shutdown complete.\n");
