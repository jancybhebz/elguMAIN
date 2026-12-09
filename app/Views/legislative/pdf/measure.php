<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: "DejaVu Serif", serif; font-size: 11pt; line-height: 1.5; color: #111; margin: 28px 36px; }
        .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 18px; }
        .header .rep { font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; }
        .header .lgu { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
        .header .sb { font-size: 13pt; font-weight: bold; margin-top: 4px; }
        .meta { margin-bottom: 16px; font-size: 10pt; }
        .title-box { font-weight: bold; text-align: justify; margin: 14px 0 18px; padding: 10px; border: 1px solid #444; background: #fafafa; }
        .body-html { text-align: justify; }
        .signatories { margin-top: 32px; width: 100%; border-collapse: collapse; page-break-inside: avoid; }
        .signatories td { width: 50%; vertical-align: top; padding: 14px 12px 0 0; }
        .sig-line { border-top: 1px solid #111; margin-top: 36px; padding-top: 4px; font-weight: bold; font-size: 10pt; }
        .exec-box { margin-top: 24px; border: 1.5px solid #111; padding: 12px; page-break-inside: avoid; }
        .qr-footer { margin-top: 22px; border-top: 1px dashed #666; padding-top: 10px; width: 100%; page-break-inside: avoid; }
        .qr-footer td { vertical-align: middle; font-size: 8.5pt; color: #333; }
    </style>
</head>
<body>
    <div class="header">
        <div class="rep">Republic of the Philippines &middot; Province of Laguna</div>
        <div class="lgu">Municipality of Paete</div>
        <div class="sb">OFFICE OF THE SANGGUNIANG BAYAN</div>
    </div>

    <div class="meta">
        <strong><?= esc(strtoupper((string) $measure['type'])) ?> NO.:</strong>
        <?= esc($measure['enacted_no'] ?: ($measure['docket_no'] ?: 'DRAFT #' . $measure['id'])) ?>
        <?php if (! empty($measure['docket_no']) && ! empty($measure['enacted_no'])): ?>
            &nbsp;&middot;&nbsp; <strong>Docket:</strong> <?= esc($measure['docket_no']) ?>
        <?php endif; ?>
        <br>
        <?php if (! empty($measure['effectivity_date'])): ?>
            <strong>Effectivity Date:</strong> <?= esc($measure['effectivity_date']) ?>
        <?php endif; ?>
        <?php if (! empty($measure['newspaper_name'])): ?>
            &nbsp;&middot;&nbsp; <strong>Published:</strong> <?= esc($measure['newspaper_name']) ?> (<?= esc($measure['publication_date']) ?>)
        <?php endif; ?>
    </div>

    <div class="title-box">
        <?= esc($measure['title']) ?>
    </div>

    <div class="body-html">
        <?= $version['body_html'] ?? '<p>No measure text available.</p>' ?>
    </div>

    <table class="signatories">
        <tr>
            <td>
                <div><strong>ATTESTED BY:</strong></div>
                <div class="sig-line">SECRETARY TO THE SANGGUNIANG BAYAN</div>
                <div style="font-size: 9pt;">Municipality of Paete, Laguna</div>
            </td>
            <td>
                <div><strong>CERTIFIED CORRECT / PRESIDING OFFICER:</strong></div>
                <div class="sig-line">VICE MAYOR &amp; PRESIDING OFFICER</div>
                <div style="font-size: 9pt;">Sangguniang Bayan of Paete</div>
            </td>
        </tr>
    </table>

    <div class="exec-box">
        <div style="font-weight: bold; font-size: 10.5pt;"><?= esc($executiveBlock['heading']) ?></div>
        <div style="font-size: 9.5pt; margin-top: 4px;"><?= esc($executiveBlock['subtext']) ?></div>
        <?php if (! empty($executiveBlock['date_label'])): ?>
            <div style="font-size: 9.5pt; margin-top: 6px;"><strong>Date:</strong> <?= esc($executiveBlock['date_label']) ?></div>
        <?php endif; ?>
    </div>

    <?php if (! empty($qrDataUri)): ?>
        <table class="qr-footer">
            <tr>
                <td style="width: 110px;">
                    <img src="<?= $qrDataUri ?>" alt="QR Verification" style="width: 96px; height: 96px;">
                </td>
                <td>
                    <strong>OFFICIAL ELECTRONIC VERIFICATION (RA 7160)</strong><br>
                    Token: <code><?= esc($measure['short_token']) ?></code><br>
                    HMAC-SHA256: <code style="word-break: break-all;"><?= esc($measure['verification_hash']) ?></code><br>
                    Verify online: <?= esc(site_url('ordinances/verify/' . $measure['short_token'])) ?>
                </td>
            </tr>
        </table>
    <?php endif; ?>
</body>
</html>
