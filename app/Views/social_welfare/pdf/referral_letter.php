<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #111; line-height: 1.6; }
.header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 18px; }
</style>
</head>
<body>
<div class="header">
    <div><strong>REPUBLIC OF THE PHILIPPINES</strong></div>
    <div><?= esc($preferences['application_name'] ?? 'Municipal Social Welfare and Development Office'); ?></div>
    <h3 style="margin:6px 0 0;">CASE REFERRAL LETTER</h3>
    <div style="font-size:9px;">Referral No.: <strong><?= esc($referral['referral_no']); ?></strong> | Case No.: <strong><?= esc($case['case_no'] ?? ''); ?></strong></div>
</div>

<p><strong>Date:</strong> <?= esc(date('F d, Y')); ?></p>
<p>
    <strong><?= esc($referral['agency_name']); ?></strong><br>
    <?= esc($referral['agency_address'] ?: ''); ?>
</p>

<p>Dear Sir/Madam,</p>

<p>
    Respectfully referring the case of <strong><?= esc(($beneficiary['first_name'] ?? '') . ' ' . ($beneficiary['last_name'] ?? '')); ?></strong>
    (Case Category: <strong><?= esc($case['category'] ?? ''); ?></strong>) for your appropriate intervention and support.
</p>

<p><strong>Reason / Endorsement Details:</strong><br><?= nl2br(esc($referral['reason'])); ?></p>

<?php if (! empty($referral['follow_up_deadline'])): ?>
    <p><strong>Requested Follow-up / Feedback Deadline:</strong> <?= esc($referral['follow_up_deadline']); ?></p>
<?php endif; ?>

<p style="margin-top:36px;">
    Very truly yours,<br><br><br>
    <strong><?= esc($signatories['mswdo_head']['full_name'] ?? 'MSWDO Head'); ?></strong><br>
    <?= esc($signatories['mswdo_head']['position_title'] ?? 'Municipal Social Welfare & Development Officer'); ?>
</p>
</body>
</html>
