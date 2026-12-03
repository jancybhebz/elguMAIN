<?php
$fullName = trim(implode(' ', array_filter([
    $citizen['first_name'] ?? '',
    $citizen['middle_name'] ?? '',
    $citizen['last_name'] ?? '',
    $citizen['suffix'] ?? '',
])));
$blankGif = 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=';
$photo = ! empty($citizen['photo_id'])
    ? 'data:image/jpeg;base64,' . base64_encode($citizen['photo_id'])
    : $blankGif;
$qrDataUri = $blankGif;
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
            $qrDataUri = $blankGif;
        }
    }
}

$birthDate = trim((string) ($citizen['birth_date'] ?? ''));
$barangay = trim((string) ($citizen['barangay_name'] ?? $citizen['barangay'] ?? ''));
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
    'notice' => 'This is not a PhilSys National ID. Validate through authorized municipal channels.',
    'system_name' => (string) ($systemName ?? 'Municipal Government of Paete'),
];
$rendered = (new \App\Services\TemplateDesignerService())->render('cims.citizen-id', $tokens);
?>
<style><?= $rendered['css']; ?></style><?= $rendered['html']; ?>
