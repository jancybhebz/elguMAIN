<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Serif, serif; font-size: 11pt; color: #111; line-height: 1.45; margin: 28px 34px; }
    .header { text-align: center; border-bottom: 2px solid #222; padding-bottom: 10px; margin-bottom: 18px; }
    .header h3, .header h4 { margin: 2px 0; }
    .measure-meta { text-align: center; margin-bottom: 16px; }
    .measure-title { font-weight: bold; text-align: justify; margin: 12px 0 18px; }
    .body-content { text-align: justify; }
    .footer-signatories { margin-top: 36px; width: 100%; border-collapse: collapse; }
    .footer-signatories td { vertical-align: top; width: 34%; padding: 8px; }
    .qr-box { text-align: right; width: 32%; }
    .sig-line { margin-top: 34px; border-top: 1px solid #222; font-weight: bold; padding-top: 4px; }
    .small { font-size: 8.5pt; color: #444; }
</style>
</head>
<body>
    <div class="header">
        <div class="small">Republic of the Philippines</div>
        <h4><?= esc($settings['lgu_name'] ?? 'Municipality'); ?></h4>
        <h3><?= esc($settings['sanggunian_title'] ?? 'Office of the Sangguniang Bayan'); ?></h3>
    </div>

    <div class="measure-meta">
        <strong><?= esc($measure['type'] === 'ORDINANCE' ? 'MUNICIPAL ORDINANCE' : 'MUNICIPAL RESOLUTION'); ?></strong><br>
        <strong><?= esc($measure['measure_no'] ?? $measure['tracking_no']); ?></strong><br>
        <span class="small">Enacted: <?= esc($measure['enacted_date'] ?? date('Y-m-d')); ?> · Tracking No: <?= esc($measure['tracking_no']); ?></span>
    </div>

    <div class="measure-title"><?= esc($measure['title']); ?></div>

    <div class="body-content">
        <?= $measure['content_body']; ?>
    </div>

    <table class="footer-signatories">
        <tr>
            <td>
                <div class="small">ATTESTED:</div>
                <div class="sig-line"><?= esc($settings['sb_secretary_name'] ?? 'SB Secretary'); ?></div>
                <div class="small">Secretary to the Sanggunian</div>
            </td>
            <td>
                <div class="small">CERTIFIED CORRECT:</div>
                <div class="sig-line"><?= esc($settings['vice_mayor_name'] ?? 'Municipal Vice Mayor'); ?></div>
                <div class="small">Presiding Officer</div>
                <?php if ($measure['type'] === 'ORDINANCE'): ?>
                    <div class="small" style="margin-top: 14px;">APPROVED:</div>
                    <div class="sig-line"><?= esc($settings['mayor_name'] ?? 'Municipal Mayor'); ?></div>
                    <div class="small">Municipal Mayor</div>
                <?php endif; ?>
            </td>
            <td class="qr-box">
                <?php if (! empty($qrDataUri)): ?>
                    <img src="<?= $qrDataUri; ?>" width="110" height="110" alt="QR Verification"><br>
                    <span class="small">Scan to verify authenticity</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</body>
</html>
