<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Broadcast After-Action Report</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 15px; margin: 0 0 2px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 10px; color: #475569; }
        .notice { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 6px 8px; font-size: 10px; font-weight: bold; margin-bottom: 10px; }
        .notice-masked { background: #f8fafc; border: 1px solid #cbd5e1; color: #334155; padding: 6px 8px; font-size: 10px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .signatories { width: 100%; border-collapse: collapse; margin-top: 28px; }
        .signatories td { border: none; width: 33.3%; text-align: center; padding-top: 28px; }
        .sig-line { border-top: 1px solid #334155; margin: 0 14px 4px; padding-top: 4px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Municipal Government of Paete, Laguna</h1>
        <p>FreePBX Automated Voice Broadcast &mdash; Executive After-Action Report</p>
    </div>

    <?php if (! $mask) : ?>
        <div class="notice">RA 10173 NOTICE: UNMASKED PERSONAL DATA &mdash; AUTHORIZED OFFICIAL USE ONLY</div>
    <?php else : ?>
        <div class="notice-masked">RA 10173 Privacy Mode: Citizen phone numbers and personal names are masked in this report.</div>
    <?php endif; ?>

    <table>
        <tr><th style="width:24%;">Campaign Code</th><td><?= esc($campaign['campaign_code']); ?></td><th style="width:24%;">Office</th><td><?= esc($campaign['office_code']); ?></td></tr>
        <tr><th>Title</th><td><?= esc($campaign['title']); ?></td><th>Status</th><td><?= esc(strtoupper($campaign['status'])); ?></td></tr>
        <tr><th>Total Recipients</th><td><?= (int) $campaign['total_recipients']; ?></td><th>Completed</th><td><?= (int) $campaign['completed_count']; ?></td></tr>
        <tr><th>Answered</th><td><?= (int) $campaign['answered_count']; ?></td><th>Failed / Unreached</th><td><?= (int) $campaign['failed_count']; ?></td></tr>
        <tr><th>TTS Prompt</th><td colspan="3"><?= esc($prompt['title'] ?? '—'); ?></td></tr>
    </table>

    <h2 style="font-size:12px;margin-bottom:6px;">Paete Barangay Delivery Breakdown</h2>
    <table>
        <thead>
            <tr><th>Barangay</th><th>Total</th><th>Answered</th><th>Unreached</th><th>Pending</th></tr>
        </thead>
        <tbody>
            <?php foreach ($barangays as $b) : ?>
                <tr>
                    <td><?= esc($b['barangay']); ?></td>
                    <td><?= (int) $b['total']; ?></td>
                    <td><?= (int) $b['answered']; ?></td>
                    <td><?= (int) $b['unreached']; ?></td>
                    <td><?= (int) $b['pending']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($followUp !== []) : ?>
        <h2 style="font-size:12px;margin-bottom:6px;">Manual Follow-Up Queue (Unreached Recipients)</h2>
        <table>
            <thead><tr><th>Name</th><th>Barangay</th><th>Phone</th><th>Status</th><th>Attempts</th></tr></thead>
            <tbody>
                <?php foreach ($followUp as $rec) : ?>
                    <tr>
                        <td><?= esc($mask ? \App\Libraries\Freepbx\PrivacyMaskingHelper::maskName($rec['recipient_name']) : ($rec['recipient_name'] ?? '—')); ?></td>
                        <td><?= esc($rec['barangay_code'] ?? '—'); ?></td>
                        <td><?= esc($mask ? \App\Libraries\Freepbx\PrivacyMaskingHelper::maskPhone($rec['phone_number']) : $rec['phone_number']); ?></td>
                        <td><?= esc($rec['queue_status']); ?></td>
                        <td><?= (int) $rec['attempt_count']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p style="font-size:9px;color:#64748b;">Generated at <?= esc($generated); ?> (Asia/Manila)</p>

    <table class="signatories">
        <tr>
            <td><div class="sig-line">Prepared By</div><div>System / Broadcast Operator</div></td>
            <td><div class="sig-line">Reviewed By</div><div>Department Head (<?= esc($campaign['office_code']); ?>)</div></td>
            <td><div class="sig-line">Approved By</div><div>Municipal Mayor / Authorized Official</div></td>
        </tr>
    </table>
</body>
</html>
