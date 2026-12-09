<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxSettingModel;
use Config\Freepbx as FreepbxConfig;
use Config\Services;

class FreepbxClient
{
    private PbxSettingModel $settings;
    private FreepbxConfig $config;

    public function __construct(?PbxSettingModel $settings = null)
    {
        $this->settings = $settings ?? new PbxSettingModel();
        $this->config   = config(FreepbxConfig::class);
    }

    /**
     * Tests OAuth2 token exchange and GraphQL query execution independently with latency readouts.
     *
     * @return array{
     *   oauth: array{ok: bool, latency_ms: int, message: string},
     *   graphql: array{ok: bool, latency_ms: int, message: string}
     * }
     */
    public function testConnection(): array
    {
        $oauthStart = microtime(true);
        $tokenRes = $this->requestAccessToken(true);
        $oauthLatency = (int) round((microtime(true) - $oauthStart) * 1000);

        if (! $tokenRes['ok']) {
            return [
                'oauth' => [
                    'ok'         => false,
                    'latency_ms' => $oauthLatency,
                    'message'    => $tokenRes['error'],
                ],
                'graphql' => [
                    'ok'         => false,
                    'latency_ms' => 0,
                    'message'    => 'Skipped because OAuth2 token exchange failed.',
                ],
            ];
        }

        $gqlStart = microtime(true);
        $gqlRes = $this->executeGraphqlWithToken(
            'query { fetchAllExtensions { status totalCount } }',
            [],
            $tokenRes['token']
        );
        $gqlLatency = (int) round((microtime(true) - $gqlStart) * 1000);

        return [
            'oauth' => [
                'ok'         => true,
                'latency_ms' => $oauthLatency,
                'message'    => 'OAuth2 Bearer token acquired.',
            ],
            'graphql' => [
                'ok'         => $gqlRes['ok'],
                'latency_ms' => $gqlLatency,
                'message'    => $gqlRes['ok']
                    ? 'GraphQL endpoint responded successfully.'
                    : ($gqlRes['error'] ?? 'GraphQL query failed.'),
            ],
        ];
    }

    /**
     * Fetches all FreePBX extensions via GraphQL.
     *
     * @return array{ok: bool, items: list<array<string, mixed>>, error: ?string}
     */
    public function fetchAllExtensions(): array
    {
        $query = <<<'GQL'
query {
  fetchAllExtensions {
    status
    message
    totalCount
    extension {
      id
      extensionId
      user {
        name
        outboundCid
      }
    }
  }
}
GQL;
        $res = $this->graphql($query);
        if (! $res['ok']) {
            return ['ok' => false, 'items' => [], 'error' => $res['error']];
        }

        $items = $res['data']['fetchAllExtensions']['extension'] ?? [];
        return ['ok' => true, 'items' => is_array($items) ? $items : [], 'error' => null];
    }

    /**
     * Fetches all FreePBX ring groups via GraphQL.
     *
     * @return array{ok: bool, items: list<array<string, mixed>>, error: ?string}
     */
    public function fetchAllRingGroups(): array
    {
        $query = <<<'GQL'
query {
  fetchAllRingGroups {
    status
    message
    totalCount
    ringGroups {
      grpnum
      description
      strategy
      grptime
    }
  }
}
GQL;
        $res = $this->graphql($query);
        if (! $res['ok']) {
            return ['ok' => false, 'items' => [], 'error' => $res['error']];
        }

        $items = $res['data']['fetchAllRingGroups']['ringGroups'] ?? [];
        return ['ok' => true, 'items' => is_array($items) ? $items : [], 'error' => null];
    }

    /**
     * Fetches all FreePBX queues via GraphQL.
     *
     * @return array{ok: bool, items: list<array<string, mixed>>, error: ?string}
     */
    public function fetchAllQueues(): array
    {
        $query = <<<'GQL'
query {
  fetchAllQueues {
    status
    message
    totalCount
    queues {
      extension
      descr
    }
  }
}
GQL;
        $res = $this->graphql($query);
        if (! $res['ok']) {
            return ['ok' => false, 'items' => [], 'error' => $res['error']];
        }

        $items = $res['data']['fetchAllQueues']['queues'] ?? [];
        return ['ok' => true, 'items' => is_array($items) ? $items : [], 'error' => null];
    }

    /**
     * Fetches paginated CDR records via FreePBX GraphQL.
     *
     * @return array{ok: bool, items: list<array<string, mixed>>, total: int, error: ?string}
     */
    public function fetchAllCdrs(string $fromDate, string $toDate, int $first = 100, int $after = 0): array
    {
        $query = <<<'GQL'
query ($first: Int, $after: Int, $startDate: String, $endDate: String) {
  fetchAllCdrs(first: $first, after: $after, startDate: $startDate, endDate: $endDate) {
    status
    message
    totalCount
    cdrs {
      id
      uniqueid
      linkedid
      calldate
      clid
      src
      dst
      dcontext
      channel
      dstchannel
      lastapp
      duration
      billsec
      disposition
      recordingfile
      cnum
      outbound_cnam
      dst_cnam
    }
  }
}
GQL;
        $res = $this->graphql($query, [
            'first'     => $first,
            'after'     => $after,
            'startDate' => $fromDate,
            'endDate'   => $toDate,
        ]);

        if (! $res['ok']) {
            return ['ok' => false, 'items' => [], 'total' => 0, 'error' => $res['error']];
        }

        $payload = $res['data']['fetchAllCdrs'] ?? [];
        $items = $payload['cdrs'] ?? [];
        $total = (int) ($payload['totalCount'] ?? count($items));

        return [
            'ok'    => true,
            'items' => is_array($items) ? $items : [],
            'total' => $total,
            'error' => null,
        ];
    }

    /**
     * Executes a GraphQL query if master_enabled is active.
     *
     * @param array<string, mixed> $variables
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    public function graphql(string $query, array $variables = []): array
    {
        if (! $this->settings->isMasterEnabled()) {
            return [
                'ok'    => false,
                'data'  => [],
                'error' => 'FreePBX integration is disabled (master_enabled = 0).',
            ];
        }

        $token = $this->getAccessToken();
        if ($token === null) {
            return [
                'ok'    => false,
                'data'  => [],
                'error' => 'Unable to acquire FreePBX OAuth2 access token.',
            ];
        }

        $res = $this->executeGraphqlWithToken($query, $variables, $token);
        if (! $res['ok'] && ($res['http_status'] ?? 0) === 401) {
            // Refresh once on 401
            Services::cache()->delete($this->config->oauthTokenCacheKey);
            $fresh = $this->requestAccessToken(true);
            if ($fresh['ok']) {
                return $this->executeGraphqlWithToken($query, $variables, $fresh['token']);
            }
        }

        return $res;
    }

    private function getAccessToken(): ?string
    {
        $cache = Services::cache();
        $cached = $cache->get($this->config->oauthTokenCacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $res = $this->requestAccessToken(false);
        return $res['ok'] ? $res['token'] : null;
    }

    /**
     * @return array{ok: bool, token: string, error: string}
     */
    private function requestAccessToken(bool $forceRefresh): array
    {
        if (! $forceRefresh) {
            $cached = Services::cache()->get($this->config->oauthTokenCacheKey);
            if (is_string($cached) && $cached !== '') {
                return ['ok' => true, 'token' => $cached, 'error' => ''];
            }
        }

        $tokenUrl     = trim((string) $this->settings->getValue('oauth_token_url', $this->config->oauthTokenUrl));
        $clientId     = trim((string) $this->settings->getValue('client_id', ''));
        $clientSecret = (string) $this->settings->getValue('client_secret', '');
        $scopes       = trim((string) $this->settings->getValue('oauth_scopes', $this->config->oauthScopes));
        $timeout      = max(1, (int) $this->settings->getValue('http_timeout', $this->config->httpTimeout));
        $verifySsl    = (bool) $this->settings->getValue('verify_ssl', $this->config->verifySsl);

        if ($tokenUrl === '' || $clientId === '' || $clientSecret === '') {
            return ['ok' => false, 'token' => '', 'error' => 'Missing OAuth2 token URL, client_id, or client_secret.'];
        }

        try {
            $client = Services::curlrequest([
                'timeout'         => $timeout,
                'connect_timeout' => $timeout,
                'verify'          => $verifySsl,
                'http_errors'     => false,
            ]);

            $formParams = [
                'grant_type'    => 'client_credentials',
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
            ];
            if ($scopes !== '') {
                $formParams['scope'] = $scopes;
            }

            $response = $client->post($tokenUrl, [
                'form_params' => $formParams,
                'headers'     => [
                    'Accept' => 'application/json',
                ],
            ]);

            $status = $response->getStatusCode();
            $body = json_decode((string) $response->getBody(), true);

            if ($status >= 200 && $status < 300 && is_array($body) && ! empty($body['access_token'])) {
                $token = (string) $body['access_token'];
                Services::cache()->save($this->config->oauthTokenCacheKey, $token, $this->config->oauthTokenTtl);
                return ['ok' => true, 'token' => $token, 'error' => ''];
            }

            $err = is_array($body)
                ? (string) ($body['error_description'] ?? $body['message'] ?? $body['error'] ?? ('HTTP ' . $status))
                : ('HTTP ' . $status);
            log_message('warning', '[PBX] OAuth2 token exchange failed: ' . $err);
            return ['ok' => false, 'token' => '', 'error' => $err];
        } catch (\Throwable $e) {
            log_message('error', '[PBX] OAuth2 request exception: ' . $e->getMessage());
            return ['ok' => false, 'token' => '', 'error' => $e->getMessage()];
        }
    }

    /**
     * @param array<string, mixed> $variables
     * @return array{ok: bool, data: array<string, mixed>, error: ?string, http_status?: int}
     */
    private function executeGraphqlWithToken(string $query, array $variables, string $token): array
    {
        $graphqlUrl = trim((string) $this->settings->getValue('graphql_url', $this->config->graphqlUrl));
        $timeout    = max(1, (int) $this->settings->getValue('http_timeout', $this->config->httpTimeout));
        $verifySsl  = (bool) $this->settings->getValue('verify_ssl', $this->config->verifySsl);

        if ($graphqlUrl === '') {
            return ['ok' => false, 'data' => [], 'error' => 'Missing GraphQL endpoint URL.'];
        }

        try {
            $client = Services::curlrequest([
                'timeout'         => $timeout,
                'connect_timeout' => $timeout,
                'verify'          => $verifySsl,
                'http_errors'     => false,
            ]);

            $payload = ['query' => $query];
            if ($variables !== []) {
                $payload['variables'] = $variables;
            }

            $response = $client->post($graphqlUrl, [
                'json'    => $payload,
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                ],
            ]);

            $status = $response->getStatusCode();
            $body = json_decode((string) $response->getBody(), true);

            if ($status >= 200 && $status < 300 && is_array($body)) {
                if (! empty($body['errors'])) {
                    $firstErr = is_array($body['errors'][0] ?? null)
                        ? (string) ($body['errors'][0]['message'] ?? 'GraphQL error')
                        : 'GraphQL error';
                    log_message('warning', '[PBX] GraphQL error: ' . $firstErr);
                    return ['ok' => false, 'data' => [], 'error' => $firstErr, 'http_status' => $status];
                }

                return [
                    'ok'          => true,
                    'data'        => is_array($body['data'] ?? null) ? $body['data'] : [],
                    'error'       => null,
                    'http_status' => $status,
                ];
            }

            if (is_array($body) && ! empty($body['errors'][0]['message'])) {
                $err = (string) $body['errors'][0]['message'];
            } else {
                $err = is_array($body)
                    ? (string) ($body['message'] ?? $body['error'] ?? ('HTTP ' . $status))
                    : ('HTTP ' . $status);
            }
            log_message('warning', '[PBX] GraphQL HTTP failure: ' . $err);
            return ['ok' => false, 'data' => [], 'error' => $err, 'http_status' => $status];
        } catch (\Throwable $e) {
            log_message('error', '[PBX] GraphQL exception: ' . $e->getMessage());
            return ['ok' => false, 'data' => [], 'error' => $e->getMessage()];
        }
    }
}
