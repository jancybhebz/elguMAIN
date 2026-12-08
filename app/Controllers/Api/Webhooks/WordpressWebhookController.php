<?php

namespace App\Controllers\Api\Webhooks;

use App\Models\Wordpress\WpSyncLogModel;
use App\Models\Wordpress\WpSyncMapModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Stateless inbound webhook receiver for WordPress -> CI4 callbacks.
 * Protected by wp_webhook_throttle and wp_webhook_auth filters.
 */
class WordpressWebhookController extends Controller
{
    public function handle(): ResponseInterface
    {
        $rawBody = (string) $this->request->getBody();
        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'    => false,
                'error_code' => 'INVALID_JSON',
                'message'    => 'Request body must be valid JSON.',
            ]);
        }

        $eventType  = (string) ($payload['event'] ?? 'post.status_changed');
        $wpPostId   = (int) ($payload['wp_post_id'] ?? 0);
        $newStatus  = trim((string) ($payload['post_status'] ?? ''));
        $permalink  = isset($payload['permalink']) ? (string) $payload['permalink'] : null;
        $nonce      = trim((string) $this->request->getHeaderLine('X-LGU-Nonce'));

        $mapModel = new WpSyncMapModel();
        $logModel = new WpSyncLogModel();
        $mapping  = $wpPostId > 0 ? $mapModel->findByWpPostId($wpPostId) : null;

        if ($mapping === null && ! empty($payload['lgu_module']) && ! empty($payload['lgu_record_id'])) {
            $mapping = $mapModel->findByLguRecord(
                (string) $payload['lgu_module'],
                (int) $payload['lgu_record_id']
            );
        }

        if ($mapping === null) {
            $logModel->recordInbound([
                'event_type'           => $eventType,
                'lgu_module'           => $payload['lgu_module'] ?? null,
                'lgu_record_id'        => isset($payload['lgu_record_id']) ? (int) $payload['lgu_record_id'] : null,
                'endpoint_url'         => current_url(),
                'http_method'          => $this->request->getMethod(),
                'http_status'          => 404,
                'error_code'           => 'MAPPING_NOT_FOUND',
                'request_nonce'        => $nonce !== '' ? $nonce : null,
                'request_summary_json' => $payload,
                'response_body_json'   => ['success' => false, 'message' => 'Mapping not found.'],
                'triggered_by'         => 'wp_webhook',
            ]);

            return $this->response->setStatusCode(404)->setJSON([
                'success'    => false,
                'error_code' => 'MAPPING_NOT_FOUND',
                'message'    => 'No matching LGU integration mapping found.',
            ]);
        }

        $updateData = [];
        if ($newStatus !== '') {
            $updateData['wp_post_status'] = $newStatus;
            if ($newStatus === 'trash') {
                $updateData['sync_state'] = 'ARCHIVED';
            }
        }
        if ($permalink !== null && $permalink !== '') {
            $updateData['wp_permalink'] = $permalink;
        }

        if ($updateData !== []) {
            $mapModel->update((int) $mapping['id'], $updateData);
        }

        $responseBody = [
            'success'    => true,
            'mapping_id' => (int) $mapping['id'],
            'wp_post_id' => $wpPostId,
            'status'     => $newStatus,
        ];

        $logModel->recordInbound([
            'mapping_id'           => (int) $mapping['id'],
            'event_type'           => $eventType,
            'lgu_module'           => $mapping['lgu_module'],
            'lgu_record_id'        => (int) $mapping['lgu_record_id'],
            'endpoint_url'         => current_url(),
            'http_method'          => $this->request->getMethod(),
            'http_status'          => 200,
            'request_nonce'        => $nonce !== '' ? $nonce : null,
            'request_summary_json' => $payload,
            'response_body_json'   => $responseBody,
            'triggered_by'         => 'wp_webhook',
        ]);

        return $this->response->setStatusCode(200)->setJSON($responseBody);
    }
}
