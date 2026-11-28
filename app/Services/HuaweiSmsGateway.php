<?php

namespace App\Services;

use Icetee\HuaweiAPI\Connection;
use Icetee\HuaweiAPI\Endpoints\Device;
use Icetee\HuaweiAPI\Endpoints\Sms;
use Icetee\HuaweiAPI\Enums\BoxTypeEnum;
use Icetee\HuaweiAPI\Enums\TextModeEnum;
use Icetee\HuaweiAPI\Options\ConnectionOptions;
use RuntimeException;

class HuaweiSmsGateway
{
    private function connect(array $config): Connection
    {
        $url = (string) ($config['api_url'] ?? '');
        $host = parse_url($url, PHP_URL_HOST);
        $ip = is_string($host) ? filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) : false;
        if (! $ip || filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            throw new RuntimeException('Enter a Huawei modem URL using a private IPv4 address.');
        }
        // The package setter takes a string but assigns it to a float property.
        // Keep a float internally so strict typing cannot abort the connection.
        $options = new class extends ConnectionOptions {
            private float $requestTimeout = 2.0;

            public function setTimeout(string $timeout): void
            {
                $this->requestTimeout = (float) $timeout;
            }

            public function getTimeout(): float
            {
                return $this->requestTimeout;
            }
        };
        $options->setUrl($url);
        // Huawei B315 web requests can exceed the library's 2 second default.
        $options->setTimeout('10');
        $options->setUsername((string) ($config['username'] ?? 'admin'));
        $options->setPassword((string) ($config['password'] ?? ''));
        return new Connection($options);
    }

    public function health(array $config): array
    {
        $connection = $this->connect($config);
        $device = new Device($connection);
        return ['device' => $device->information()->getArrayContent(), 'signal' => $device->signal()->getArrayContent()];
    }

    public function inbox(array $config): array
    {
        return $this->connect($config)->post('sms/sms-list', [
            'PageIndex' => 1, 'ReadCount' => 20, 'BoxType' => BoxTypeEnum::LOCAL_INBOX->key(),
            'SortType' => 0, 'Ascending' => 0, 'UnreadPreferred' => 1,
        ])->getArrayContent();
    }

    public function send(array $config, string $number, string $message): array
    {
        $encoding = (new SmsSegmentCalculator())->calculate($message)['encoding'];
        $mode = $encoding === 'UCS-2' ? TextModeEnum::UCS2 : TextModeEnum::SEVEN_BIT;
        return (new Sms($this->connect($config)))->sendSms([$number], $message, -1, '', $mode)->getArrayContent();
    }
}
