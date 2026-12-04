<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #111; line-height: 1.45; }
.header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 14px; position: relative; }
.qr { position: absolute; right: 0; top: 0; width: 70px; }
.box { border: 1px solid #333; padding: 8px; margin: 10px 0; }
.chk { display: inline-block; width: 45%; margin: 2px 0; }
.sigs { width: 100%; border-collapse: collapse; margin-top: 32px; }
.sigs td { width: 50%; text-align: center; vertical-align: top; padding: 8px; }
</style>
</head>
<body>
<div class="header">
    <?php if (! empty($qrUri)): ?><img src="<?= $qrUri; ?>" class="qr" alt="QR"><?php endif; ?>
    <div><strong>REPUBLIC OF THE PHILIPPINES</strong></div>
    <div><?= esc($preferences['application_name'] ?? 'Municipal Social Welfare and Development Office'); ?></div>
    <h2 style="margin:6px 0 2px;">CERTIFICATE OF ELIGIBILITY</h2>
    <div style="font-size:9px;">DSWD-PMB-GF-013 | Control No.: <strong><?= esc($req['control_no']); ?></strong></div>
</div>

<p><strong>Date:</strong> <?= esc(date('F d, Y')); ?></p>

<p>
    This is to certify that <strong><?= esc($req['client_is_beneficiary'] ? ($req['first_name'] . ' ' . $req['last_name']) : ($req['client_name'] ?? '')); ?></strong>,
    (Relationship: <strong><?= esc($req['client_relationship']); ?></strong>)
    residing at <strong><?= esc(($req['address_line'] ? $req['address_line'] . ', ' : '') . ($req['barangay_name'] ?? '')); ?></strong>,
    has been assessed and found eligible for <strong><?= esc($req['assistance_type']); ?> Assistance</strong> under the Assistance to Individuals in Crisis Situations (AICS) program
    for beneficiary <strong><?= esc($req['first_name'] . ' ' . $req['last_name']); ?></strong>.
</p>

<div class="box">
    <div><strong>Amount Approved (in words):</strong> <?= esc(strtoupper($amountWords)); ?></div>
    <div><strong>Amount Approved (in figures):</strong> PHP <?= number_format((float) $amountFigures, 2); ?></div>
    <div><strong>Fund Source:</strong> <?= esc($req['fund_source'] ?: 'To be assigned'); ?></div>
</div>

<div class="box">
    <div style="font-weight:bold; margin-bottom:4px;">ATTACHED REQUIREMENTS CHECKLIST:</div>
    <?php
    $labels = [
        'valid_id' => 'Valid Government ID',
        'indigency' => 'Certificate of Indigency',
        'medical_abstract' => 'Medical Abstract / Certificate',
        'hospital_bill' => 'Hospital Bill / Statement of Account',
        'death_cert' => 'Death Certificate',
        'school_reg' => 'School Registration / Assessment',
    ];
    foreach ($labels as $k => $lbl):
        $mark = ! empty($checklist[$k]) ? '[ X ]' : '[   ]';
    ?>
        <div class="chk"><?= $mark; ?> <?= esc($lbl); ?></div>
    <?php endforeach; ?>
</div>

<table class="sigs">
    <tr>
        <td>
            Certified Correct:<br><br><br>
            <strong><u><?= esc($signatories['mswdo_head']['full_name'] ?? 'MSWDO HEAD'); ?></u></strong><br>
            <?= esc($signatories['mswdo_head']['position_title'] ?? 'Municipal Social Welfare & Devt. Officer'); ?>
        </td>
        <td>
            Approved By:<br><br><br>
            <strong><u><?= esc($signatories['mayor']['full_name'] ?? 'MUNICIPAL MAYOR'); ?></u></strong><br>
            <?= esc($signatories['mayor']['position_title'] ?? 'Local Chief Executive'); ?>
        </td>
    </tr>
</table>
</body>
</html>
