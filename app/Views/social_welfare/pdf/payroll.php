<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #111; }
.header { text-align: center; margin-bottom: 10px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #333; padding: 5px; }
th { background: #eaeaea; }
.thumb-box { width: 55px; height: 28px; border: 1px solid #666; display: inline-block; }
</style>
</head>
<body>
<div class="header">
    <div><strong><?= esc($preferences['application_name'] ?? 'Municipal Government'); ?></strong></div>
    <h3 style="margin:3px 0;">CASH ASSISTANCE PAYROLL / MASTERLIST (COA Annex 14)</h3>
    <div>Date Generated: <?= esc(date('F d, Y')); ?></div>
</div>

<table>
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th style="width:15%;">Control No.</th>
            <th style="width:22%;">Beneficiary Name</th>
            <th style="width:14%;">Barangay</th>
            <th style="width:11%;">Type</th>
            <th style="width:12%; text-align:right;">Amount (PHP)</th>
            <th style="width:14%;">Signature</th>
            <th style="width:8%; text-align:center;">Thumbmark</th>
        </tr>
    </thead>
    <tbody>
        <?php $total = 0.0; foreach ($rows as $idx => $r): $amt = (float) $r['amount_approved']; $total += $amt; ?>
            <tr>
                <td><?= $idx + 1; ?></td>
                <td><?= esc($r['control_no']); ?></td>
                <td><?= esc($r['last_name'] . ', ' . $r['first_name']); ?></td>
                <td><?= esc($r['barangay_name'] ?: '—'); ?></td>
                <td><?= esc($r['assistance_type']); ?></td>
                <td style="text-align:right;"><?= number_format($amt, 2); ?></td>
                <td></td>
                <td style="text-align:center;"><span class="thumb-box"></span></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th colspan="5" style="text-align:right;">GRAND TOTAL</th>
            <th style="text-align:right;">PHP <?= number_format($total, 2); ?></th>
            <th colspan="2"></th>
        </tr>
    </tbody>
</table>

<table style="border:none; margin-top:24px;">
    <tr>
        <td style="border:none; text-align:center;">Prepared By:<br><br><strong><?= esc($signatories['mswdo_head']['full_name'] ?? 'MSWDO Head'); ?></strong><br><?= esc($signatories['mswdo_head']['position_title'] ?? 'MSWDO'); ?></td>
        <td style="border:none; text-align:center;">Certified Correct:<br><br><strong><?= esc($signatories['treasurer']['full_name'] ?? 'Municipal Treasurer'); ?></strong><br><?= esc($signatories['treasurer']['position_title'] ?? 'Treasurer'); ?></td>
        <td style="border:none; text-align:center;">Approved:<br><br><strong><?= esc($signatories['mayor']['full_name'] ?? 'Municipal Mayor'); ?></strong><br><?= esc($signatories['mayor']['position_title'] ?? 'Mayor'); ?></td>
    </tr>
</table>
</body>
</html>
