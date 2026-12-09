<?php

namespace App\Controllers;

use App\Libraries\Freepbx\AmiOriginateClient;
use App\Libraries\Freepbx\CallEventDispatcher;
use App\Models\PbxPermissionModel;
use App\Models\PbxSettingModel;
use App\Models\PbxUserExtensionModel;
use Config\Services;

class PbxRealtimeController extends BaseController
{
    /**
     * Inbound FreePBX/AMI webhook receiver (protected by PbxWebhookAuthFilter).
     */
    public function webhook()
    {
        $raw = (string) $this->request->getBody();
        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (! is_array($payload) || $payload === []) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Empty webhook payload.']);
        }

        $res = (new CallEventDispatcher())->dispatch($payload);
        return $this->response->setJSON(['success' => $res['ok'], 'event' => $res['event'], 'uniqueid' => $res['uniqueid']]);
    }

    /**
     * Server-Sent Events (SSE) screen-pop stream for the logged-in user's assigned extension.
     */
    public function screenpopStream()
    {
        $settings = new PbxSettingModel();
        $userId = (int) (session()->get('userID') ?? 0);
        $extRow = (new PbxUserExtensionModel())->getForUser($userId);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');

        if (! $settings->isMasterEnabled() || $extRow === null || (int) ($extRow['enable_screenpop'] ?? 0) !== 1) {
            echo "event: disabled\ndata: {\"enabled\":false}\n\n";
            @flush();
            return;
        }

        $ext = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $extRow['pbx_extension']);
        $cacheKey = 'pbx_screenpop_ext_' . $ext;
        $cache = Services::cache();
        $lastSentUid = '';

        for ($i = 0; $i < 10; $i++) {
            if (connection_aborted()) {
                break;
            }
            $payload = $cache->get($cacheKey);
            if (is_array($payload) && ($payload['uniqueid'] ?? '') !== '' && $payload['uniqueid'] !== $lastSentUid) {
                $lastSentUid = (string) $payload['uniqueid'];
                echo "event: screenpop\ndata: " . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
            } else {
                echo "event: ping\ndata: {}\n\n";
            }
            @ob_flush();
            @flush();
            sleep(2);
        }
    }

    /**
     * Polling fallback for incoming call screen-pop.
     */
    public function screenpopPoll()
    {
        $settings = new PbxSettingModel();
        if (! $settings->isMasterEnabled()) {
            return $this->response->setJSON(['enabled' => false, 'call' => null]);
        }

        $userId = (int) (session()->get('userID') ?? 0);
        $extRow = (new PbxUserExtensionModel())->getForUser($userId);
        if ($extRow === null || (int) ($extRow['enable_screenpop'] ?? 0) !== 1) {
            return $this->response->setJSON(['enabled' => false, 'call' => null]);
        }

        $ext = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $extRow['pbx_extension']);
        $payload = Services::cache()->get('pbx_screenpop_ext_' . $ext);

        return $this->response->setJSON([
            'enabled' => true,
            'call'    => is_array($payload) ? $payload : null,
        ]);
    }

    /**
     * Desk Click-to-Call via AMI Originate.
     */
    public function originate()
    {
        $permModel = new PbxPermissionModel();
        if (! $permModel->userHasAny(['pbx.calls.originate'])) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Missing pbx.calls.originate permission.']);
        }

        $userId = (int) (session()->get('userID') ?? 0);
        $extRow = (new PbxUserExtensionModel())->getForUser($userId);
        if ($extRow === null || (int) ($extRow['enable_click_to_call'] ?? 0) !== 1) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Your account has no active click-to-call desk extension.']);
        }

        $target  = trim((string) ($this->request->getPost('target_number') ?? ''));
        $refType = trim((string) ($this->request->getPost('ref_type') ?? '')) ?: null;
        $refId   = $this->request->getPost('ref_id') ? (int) $this->request->getPost('ref_id') : null;

        $res = (new AmiOriginateClient())->originateDeskCall(
            (string) $extRow['pbx_extension'],
            $target,
            $refType,
            $refId,
            $userId
        );

        if ($res['ok']) {
            $permModel->logAudit('ami_originate_desk', $refType ?? 'phone', $refId, $extRow['office_code'] ?? null, "Originated call from ext {$extRow['pbx_extension']}");
        }

        return $this->response->setJSON([
            'success'   => $res['ok'],
            'action_id' => $res['action_id'],
            'message'   => $res['message'],
        ]);
    }
}
