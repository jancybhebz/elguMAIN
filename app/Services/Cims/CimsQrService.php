<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use RuntimeException;

class CimsQrService
{
    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function issue(int $citizenId, int $actorId, ?int $validDays = null): int
    {
        if (! filter_var(env('CIMS_QR_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            throw new DomainException('QR credentials are not enabled.');
        }
        if (config('Encryption')->key === '' || strlen((string) env('CIMS_QR_SIGNING_KEY', '')) < 32) {
            throw new DomainException('Configure the application encryption key and CIMS QR signing key.');
        }
        $citizen = $this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->get()->getRowArray();
        if ($citizen === null) {
            throw new DomainException('Active citizen record was not found.');
        }
        $days = $validDays === null ? null : min(1825, max(1, $validDays));
        $token = bin2hex(random_bytes(32));
        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('cims_qr_credentials')->where(['citizen_id' => $citizenId, 'revoked_at' => null])
                ->update(['revoked_at' => $now]);
            $this->db->table('cims_qr_credentials')->insert([
                'citizen_id' => $citizenId, 'token_hash' => hash('sha256', $token),
                'token_encrypted' => base64_encode(service('encrypter')->encrypt($token)),
                'key_id' => substr((string) env('CIMS_QR_KEY_ID', 'cims-primary'), 0, 60), 'issued_by' => $actorId,
                'issued_at' => $now, 'expires_at' => $days === null ? null : gmdate('Y-m-d H:i:s', time() + $days * 86400), 'created_at' => $now,
            ]);
            $id = (int) $this->db->insertID();
            (new CimsAuditService($this->db))->record($actorId, 'qr.issued', 'citizen', $citizenId, ['credential_id' => $id]);
            if (! $this->db->transStatus()) {
                throw new RuntimeException('QR credential could not be issued.');
            }
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function revoke(int $credentialId, int $actorId): void
    {
        $credential = $this->db->table('cims_qr_credentials')->where(['id' => $credentialId, 'revoked_at' => null])->get()->getRowArray();
        if ($credential === null) {
            throw new DomainException('An active QR credential was not found.');
        }
        $this->db->table('cims_qr_credentials')->where('id', $credentialId)->where('revoked_at', null)->update(['revoked_at' => gmdate('Y-m-d H:i:s')]);
        (new CimsAuditService($this->db))->record($actorId, 'qr.revoked', 'citizen', (int) $credential['citizen_id'], ['credential_id' => $credentialId]);
    }

    public function credentialForCitizen(int $citizenId): ?array
    {
        return $this->db->table('cims_qr_credentials')->where(['citizen_id' => $citizenId, 'revoked_at' => null])
            ->groupStart()->where('expires_at', null)->orWhere('expires_at >', gmdate('Y-m-d H:i:s'))->groupEnd()
            ->orderBy('issued_at', 'DESC')->get()->getRowArray();
    }

    public function publicVerify(string $token, string $ip): array
    {
        if (! filter_var(env('CIMS_QR_ENABLED', false), FILTER_VALIDATE_BOOLEAN) || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return ['valid' => false, 'status' => 'invalid'];
        }
        $signingKey = (string) env('CIMS_QR_SIGNING_KEY', '');
        if (strlen($signingKey) < 32) {
            return ['valid' => false, 'status' => 'unavailable'];
        }
        $ipHash = hash_hmac('sha256', $ip, $signingKey);
        $since = gmdate('Y-m-d H:i:s', time() - 60);
        if ($this->db->table('cims_qr_verification_logs')->where('request_ip_hash', $ipHash)->where('verified_at >=', $since)->countAllResults() >= 20) {
            return ['valid' => false, 'status' => 'rate_limited'];
        }
        $tokenHash = hash('sha256', $token);
        $credential = $this->db->table('cims_qr_credentials q')->select('q.id, q.citizen_id, q.expires_at, q.revoked_at, c.cid, c.first_name, c.middle_name, c.last_name, c.suffix, c.record_status')
            ->join('cims_citizens c', 'c.id = q.citizen_id', 'left')->where('q.token_hash', $tokenHash)->get()->getRowArray();
        $now = gmdate('Y-m-d H:i:s');
        $status = 'invalid';
        if ($credential !== null) {
            $status = ! empty($credential['revoked_at']) ? 'revoked'
                : (! empty($credential['expires_at']) && $credential['expires_at'] <= $now ? 'expired'
                    : ($credential['record_status'] !== 'active' ? 'inactive' : 'active'));
        }
        $this->db->table('cims_qr_verification_logs')->insert([
            'credential_id' => $credential['id'] ?? null, 'token_hash' => $tokenHash,
            'result' => $status, 'request_ip_hash' => $ipHash, 'verified_at' => $now,
        ]);
        if ($status !== 'active') {
            return ['valid' => false, 'status' => $status];
        }
        return [
            'valid' => true, 'status' => 'active',
            'name' => trim(implode(' ', array_filter([$credential['first_name'], $credential['middle_name'], $credential['last_name'], $credential['suffix']]))),
            'municipality' => 'Paete, Laguna',
        ];
    }

    public function svgForToken(string $token): string
    {
        $url = $this->publicUrl($token);
        $result = Builder::create()->writer(new SvgWriter())->data($url)->size(256)->margin(8)->build();
        return $result->getString();
    }

    public function dataUriForCredential(array $credential): string
    {
        $token = service('encrypter')->decrypt(base64_decode((string) ($credential['token_encrypted'] ?? ''), true));
        return 'data:image/svg+xml;base64,' . base64_encode($this->svgForToken($token));
    }

    public function pdfCard(int $citizenId): string
    {
        $citizen = $this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->get()->getRowArray();
        $credential = $this->credentialForCitizen($citizenId);
        if ($citizen === null || $credential === null) {
            throw new DomainException('An active citizen record and QR credential are required.');
        }
        $qr = $this->dataUriForCredential($credential);
        $name = esc(trim(implode(' ', array_filter([$citizen['first_name'], $citizen['middle_name'], $citizen['last_name'], $citizen['suffix']]))));
        $cid = esc($citizen['cid']);
        $issued = esc(date('F j, Y', strtotime($credential['issued_at'])));
        $expiry = empty($credential['expires_at']) ? 'No expiration set' : 'Valid through ' . esc(date('F j, Y', strtotime($credential['expires_at'])));
        $tokens=['citizen_name'=>trim(implode(' ',array_filter([$citizen['first_name'],$citizen['middle_name'],$citizen['last_name'],$citizen['suffix']]))),'cid'=>$citizen['cid'],'birth_date'=>$citizen['birth_date']??'—','barangay'=>$citizen['barangay']??'—','verification_status'=>ucfirst((string)($citizen['verification_status']??'registered')),'issued_date'=>date('F j, Y',strtotime($credential['issued_at'])),'expiry_date'=>empty($credential['expires_at'])?'No expiration set':'Valid through '.date('F j, Y',strtotime($credential['expires_at'])),'qr_data_uri'=>$qr,'photo_data_uri'=>!empty($citizen['photo_id'])?'data:image/jpeg;base64,'.base64_encode($citizen['photo_id']):'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=','notice'=>'Municipal CIMS credential. Not a PhilSys National ID.','system_name'=>'Municipal Government of Paete'];
        $rendered=(new \App\Services\TemplateDesignerService())->render('cims.citizen-id',$tokens);
        $html = '<!doctype html><html><meta charset="utf-8"><style>@page{margin:0}body{font-family:DejaVu Sans,sans-serif;margin:0;color:#183b36;width:85mm;height:54mm;box-sizing:border-box;padding:5mm 6mm}.qr{width:27mm;height:27mm}</style><style>'.$rendered['css'].'</style><body>'.$rendered['html'].'</body></html>';
        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(WRITEPATH);
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper([0, 0, 241, 153], 'landscape');
        $dompdf->render();
        return $dompdf->output();
    }

    private function publicUrl(string $token): string
    {
        $base = rtrim((string) env('CIMS_PUBLIC_BASE_URL', base_url()), '/');
        $scheme = parse_url($base, PHP_URL_SCHEME);
        if (ENVIRONMENT === 'production' && $scheme !== 'https') {
            throw new DomainException('CIMS_PUBLIC_BASE_URL must use HTTPS before QR credentials are issued.');
        }
        return $base . '/cims/verify/' . $token;
    }
}
