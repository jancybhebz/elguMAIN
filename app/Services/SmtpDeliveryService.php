<?php

namespace App\Services;

use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Provider\Google;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

class SmtpDeliveryService
{
    public function authorizationUrl(string $provider, string $clientId, string $clientSecret, string $redirectUri, string $state): string
    {
        $oauth = $this->oauthProvider($provider, $clientId, $clientSecret, $redirectUri);
        return $oauth->getAuthorizationUrl(['state' => $state, 'access_type' => 'offline', 'prompt' => 'consent', 'scope' => $provider === 'gmail' ? ['https://mail.google.com/'] : ['https://outlook.office.com/SMTP.Send', 'offline_access']]);
    }

    public function exchangeCode(string $provider, string $clientId, string $clientSecret, string $redirectUri, string $code): array
    {
        $oauth = $this->oauthProvider($provider, $clientId, $clientSecret, $redirectUri);
        $token = $oauth->getAccessToken('authorization_code', ['code' => $code]);
        return ['access_token' => $token->getToken(), 'refresh_token' => (string) $token->getRefreshToken(), 'expires' => $token->getExpires()];
    }

    public function send(array $settings, string $to, string $subject, string $body, bool $html = false, array $attachments = []): void
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) $settings['host'];
        $mail->Port = (int) $settings['port'];
        $mail->SMTPAuth = true;
        $encryption = $settings['encryption'] ?? 'tls';
        $mail->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($encryption === 'none' ? '' : PHPMailer::ENCRYPTION_STARTTLS);
        $mail->SMTPAutoTLS = $encryption === 'tls';
        $mail->Timeout = 15;
        $auth = (string) ($settings['auth'] ?? 'authlogin');
        $secretPassword = (string) ($settings['secret_password'] ?? $settings['password'] ?? '');
        if (in_array($auth, ['xoauth2', 'oauth'], true) && (! empty($settings['refresh_token']) || ! empty($settings['access_token']) || $secretPassword === '')) {
            $this->refreshAccessToken($settings);
            $mail->AuthType = 'XOAUTH2';
            $username = (string) $settings['username'];
            $accessToken = (string) $settings['access_token'];
            $mail->setOAuth(new class($username, $accessToken) implements \PHPMailer\PHPMailer\OAuthTokenProvider {
                public function __construct(private string $username, private string $accessToken) {}
                public function getOauth64(): string { return base64_encode('user=' . $this->username . "\1auth=Bearer " . $this->accessToken . "\1\1"); }
            });
        } else {
            $mail->AuthType = 'LOGIN';
            $mail->Username = (string) $settings['username'];
            $mail->Password = $secretPassword;
        }
        $mail->setFrom((string) $settings['from_email'], (string) $settings['from_name']);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        if ($html) $mail->isHTML(true);
        $mail->Body = $body;
        foreach ($attachments as $attachment) {
            if (! is_array($attachment) || ! isset($attachment['content'], $attachment['filename'])) {
                continue;
            }
            $mail->addStringAttachment(
                (string) $attachment['content'],
                (string) $attachment['filename'],
                PHPMailer::ENCODING_BASE64,
                (string) ($attachment['mime'] ?? 'application/pdf')
            );
        }
        $mail->send();
    }

    private function refreshAccessToken(array &$settings): void
    {
        if (! empty($settings['expires']) && (int) $settings['expires'] > time() + 60) return;
        if (empty($settings['refresh_token'])) throw new RuntimeException('Reconnect the mailbox to refresh its authorization.');
        $provider = $this->oauthProvider(
            (string) $settings['provider'],
            (string) ($settings['client_id'] ?? env('EMAIL_OAUTH_CLIENT_ID', '')),
            (string) ($settings['client_secret'] ?? env('EMAIL_OAUTH_CLIENT_SECRET', '')),
            (string) $settings['redirect_uri']
        );
        $token = $provider->getAccessToken('refresh_token', ['refresh_token' => $settings['refresh_token']]);
        $settings['access_token'] = $token->getToken();
        $settings['expires'] = $token->getExpires();
        (new SystemMessagingSettings())->save('email', (string) $settings['provider'], $settings);
    }

    private function oauthProvider(string $provider, string $clientId, string $clientSecret, string $redirectUri): object
    {
        if ($provider === 'gmail') return new Google(['clientId' => $clientId, 'clientSecret' => $clientSecret, 'redirectUri' => $redirectUri]);
        if ($provider === 'office365') return new GenericProvider([
            'clientId' => $clientId, 'clientSecret' => $clientSecret, 'redirectUri' => $redirectUri,
            'urlAuthorize' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'urlAccessToken' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
            'scopes' => ['https://outlook.office.com/SMTP.Send', 'offline_access'],
        ]);
        throw new RuntimeException('OAuth is available for Gmail and Office 365.');
    }
}
