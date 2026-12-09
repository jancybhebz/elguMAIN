<?php
$fullName = trim(implode(' ', array_filter([
    $citizen['first_name'] ?? '',
    $citizen['middle_name'] ?? '',
    $citizen['last_name'] ?? '',
    $citizen['suffix'] ?? '',
])));
$blankGif = 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=';
$noQrSvg = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#f8fafc"/><rect x="3" y="3" width="58" height="58" fill="none" stroke="#cbd5e1" stroke-width="2" stroke-dasharray="4 3"/><text x="32" y="30" text-anchor="middle" font-family="Arial,sans-serif" font-size="8" fill="#64748b">NO QR</text><text x="32" y="40" text-anchor="middle" font-family="Arial,sans-serif" font-size="7" fill="#94a3b8">ISSUED</text></svg>');
$photo = ! empty($citizen['photo_id'])
    ? 'data:image/jpeg;base64,' . base64_encode($citizen['photo_id'])
    : $blankGif;
$qrDataUri = $noQrSvg;
$issuedDate = date('F j, Y');
$expiryDate = 'Municipal registry credential';

$credential = $qrCredential ?? null;
if ($credential === null && ! empty($citizen['id'])) {
    try {
        $credential = (new \App\Services\Cims\CimsQrService())->credentialForCitizen((int) $citizen['id']);
    } catch (\Throwable $e) {
        $credential = null;
    }
}
if (is_array($credential)) {
    if (! empty($credential['issued_at'])) {
        $issuedDate = date('F j, Y', strtotime((string) $credential['issued_at']));
    }
    $expiryDate = empty($credential['expires_at'])
        ? 'No expiration set'
        : 'Valid through ' . date('F j, Y', strtotime((string) $credential['expires_at']));
    if (! empty($credential['token_encrypted'])) {
        try {
            $qrDataUri = (new \App\Services\Cims\CimsQrService())->dataUriForCredential($credential);
        } catch (\Throwable $e) {
            $qrDataUri = $noQrSvg;
        }
    }
}

$birthDate = trim((string) ($citizen['birth_date'] ?? ''));
$barangay = trim((string) ($citizen['barangay_name'] ?? $citizen['barangay'] ?? ''));
$cimsSettings = (new \App\Models\CimsSettingsModel())->getAll();
$tokens = [
    'citizen_name' => $fullName,
    'cid' => (string) ($citizen['cid'] ?? ''),
    'birth_date' => $birthDate !== '' ? $birthDate : '—',
    'barangay' => $barangay !== '' ? $barangay : '—',
    'verification_status' => ucfirst((string) ($citizen['verification_status'] ?? 'registered')),
    'issued_date' => $issuedDate,
    'expiry_date' => $expiryDate,
    'qr_data_uri' => $qrDataUri,
    'photo_data_uri' => $photo,
    'notice' => (string) ($cimsSettings['id_card_notice'] ?: 'This is not a PhilSys National ID. Validate through authorized municipal channels.'),
    'system_name' => (string) ($cimsSettings['id_card_authority'] ?: ($systemName ?? 'Municipal Government of Paete')),
];
$rendered = (new \App\Services\TemplateDesignerService())->render('cims.citizen-id', $tokens);
?>
<style><?= $rendered['css']; ?></style><?= $rendered['html']; ?>
