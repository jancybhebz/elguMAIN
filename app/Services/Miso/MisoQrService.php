<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Throwable;

class MisoQrService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Issue a cryptographically random tracking token and return the raw token + expiry.
     */
    public function issueTrackingToken(int $ticketId, ?int $actorId = null, int $ttlDays = 90): array
    {
        $rawToken = bin2hex(random_bytes(24));
        $hash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', strtotime('+' . max(1, $ttlDays) . ' days'));

        $this->db->table('miso_public_tracking_tokens')->insert([
            'ticket_id' => $ticketId,
            'token_hash' => $hash,
            'expires_at' => $expiresAt,
            'revoked_at' => null,
            'created_by' => $actorId && $actorId > 0 ? $actorId : null,
            'created_at' => $now,
        ]);

        return [
            'token' => $rawToken,
            'expires_at' => $expiresAt,
            'url' => site_url('miso/track/' . $rawToken),
        ];
    }

    /**
     * Validate a raw tracking token and return sanitized public-safe ticket summary.
     */
    public function resolvePublicTicket(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '' || ! ctype_xdigit($rawToken)) {
            return null;
        }

        $hash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');

        $tokenRow = $this->db->table('miso_public_tracking_tokens')
            ->where('token_hash', $hash)
            ->where('revoked_at', null)
            ->where('expires_at >=', $now)
            ->get()
            ->getRowArray();

        if ($tokenRow === null) {
            return null;
        }

        $ticket = $this->db->table('miso_tickets t')
            ->select('t.id, t.ticket_number, t.service_type, t.subject, t.status, t.approval_status, t.sla_status, t.reported_at, t.submitted_at, t.assigned_at, t.started_at, t.resolved_at, t.closed_at, o.office_name, c.name AS category_name, p.name AS priority_name, p.color_class AS priority_color')
            ->join('offices o', 'o.id = t.department_id', 'left')
            ->join('miso_categories c', 'c.id = t.category_id', 'left')
            ->join('miso_priorities p', 'p.id = t.priority_id', 'left')
            ->where('t.id', (int) $tokenRow['ticket_id'])
            ->where('t.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($ticket === null) {
            return null;
        }

        $history = $this->db->table('miso_ticket_status_history')
            ->select('from_status, to_status, created_at')
            ->where('ticket_id', (int) $ticket['id'])
            ->orderBy('created_at', 'ASC')
            ->get()
            ->getResultArray();

        $ticket['timeline'] = $history;
        return $ticket;
    }

    public function buildQrDataUri(string $url, int $size = 140): string
    {
        try {
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($url)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
                ->size($size)
                ->margin(4)
                ->build();

            return $result->getDataUri();
        } catch (Throwable) {
            return '';
        }
    }
}
