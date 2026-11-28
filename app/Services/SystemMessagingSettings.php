<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class SystemMessagingSettings
{
    public function get(string $channel): array
    {
        $row = db_connect()->table('system_messaging_settings')->where('channel', $channel)->get()->getRowArray();
        if (! $row) return ['provider' => ''];
        try {
            $json = service('encrypter')->decrypt(base64_decode($row['settings_encrypted'], true) ?: '');
            $settings = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
            return ['provider' => $row['provider']] + $settings;
        } catch (Throwable $error) {
            log_message('error', 'Could not decrypt system messaging settings for {channel}: {error}', ['channel' => $channel, 'error' => $error->getMessage()]);
            throw new RuntimeException('Saved provider settings cannot be decrypted. Check the application encryption key.');
        }
    }

    public function save(string $channel, string $provider, array $settings): void
    {
        $db = db_connect();
        $current = $this->get($channel);
        foreach (['password', 'client_secret', 'refresh_token', 'access_token'] as $secret) {
            if (($settings[$secret] ?? '') === '' && ! empty($current[$secret]) && $provider === ($current['provider'] ?? '')) $settings[$secret] = $current[$secret];
        }
        $encrypted = base64_encode(service('encrypter')->encrypt(json_encode($settings, JSON_THROW_ON_ERROR)));
        $row = ['channel' => $channel, 'provider' => $provider, 'settings_encrypted' => $encrypted, 'updated_at' => date('Y-m-d H:i:s')];
        $existing = $db->table('system_messaging_settings')->where('channel', $channel)->countAllResults();
        if ($existing) $db->table('system_messaging_settings')->where('channel', $channel)->update($row);
        else $db->table('system_messaging_settings')->insert($row);
    }
}
