<?php

namespace Modules\SocialWelfare\Services;

use Config\Services;
use Throwable;

class EncryptionService
{
    public function encryptNote(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }

        $encrypter = Services::encrypter();
        return base64_encode($encrypter->encrypt($plaintext));
    }

    public function decryptNote(?string $ciphertext): string
    {
        if ($ciphertext === null || $ciphertext === '') {
            return '';
        }

        try {
            $raw = base64_decode($ciphertext, true);
            if ($raw === false) {
                return '[Unable to decode encrypted note]';
            }
            return (string) Services::encrypter()->decrypt($raw);
        } catch (Throwable) {
            return '[Encrypted note unavailable: check encryption key]';
        }
    }

    public static function generateVerificationHash(string $controlNo): string
    {
        $secret = (string) (env('encryption.key') ?: env('app.baseURL') ?: 'elgu-sw-secret');
        return substr(hash_hmac('sha256', strtoupper(trim($controlNo)), $secret), 0, 16);
    }

    public static function verifyHash(string $controlNo, string $hash): bool
    {
        $expected = self::generateVerificationHash($controlNo);
        return hash_equals($expected, trim($hash));
    }
}
