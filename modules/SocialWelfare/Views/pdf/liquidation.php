<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #111; }
.header { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #000; padding-bottom: 6px; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th, td { border: 1px solid #333; padding: 5px; }
th { background: #efefef; }
</style>
</head>
<body>
<div class="header">
    <div><strong>COA Appendix 44 / BTr Form</strong></div>
    <h3 style="margin:3px 0;">LIQUIDATION REPORT</h3>
    <div><?= esc($preferences['application_name'] ?? 'Municipal Government'); ?> | Cash Advance DV No.: <strong><?= esc($dvNo ?: 'All Disbursed'); ?></strong></div>
</div>

<table>
    <thead>
        <tr>
            <th>Date</th>
            <th>Control No.</th>
            <th>Payee / Beneficiary</th>
            <th>Particulars</th>
            <th>Voucher / OR</th>
            <th style="text-align:right;">Amount (PHP)</th>
        </tr>
    </thead>
    <tbody>
        <?php $total = 0.0; foreach ($rows as $r): $amt = (float) $r['amount_approved']; $total += $amt; ?>
            <tr>
                <td><?= esc(substr((string) ($r['disbursed_at'] ?? ''), 0, 10)); ?></td>
                <td><?= esc($r['control_no']); ?></td>
                <td><?= esc($r['last_name'] . ', ' . $r['first_name']); ?></td>
                <td><?= esc($r['assistance_type']); ?> Assistance (<?= esc($r['barangay_name'] ?: ''); ?>)</td>
                <td><?= esc($r['voucher_no'] ?: '—'); ?></td>
                <td style="text-align:right;"><?= number_format($amt, 2); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table style="margin-top:10px;">
    <tr><td><strong>Total Amount of Cash Advance</strong></td><td style="text-align:right;">PHP <?= number_format((float) $cashAdvance, 2); ?></td></tr>
    <tr><td><strong>Total Amount Disbursed / Liquidated</strong></td><td style="text-align:right;">PHP <?= number_format($total, 2); ?></td></tr>
    <tr><td><strong>Unspent Balance / Refunded via OR</strong></td><td style="text-align:right;">PHP <?= number_format(max(0.0, (float) $cashAdvance - $total), 2); ?></td></tr>
</table>

<table style="border:none; margin-top:28px;">
    <tr>
        <td style="border:none; text-align:center;">Submitted By (SDO):<br><br><strong><?= esc($signatories['sdo']['full_name'] ?? 'Special Disbursing Officer'); ?></strong><br><?= esc($signatories['sdo']['position_title'] ?? 'SDO'); ?></td>
        <td style="border:none; text-align:center;">Noted By (MSWDO):<br><br><strong><?= esc($signatories['mswdo_head']['full_name'] ?? 'MSWDO Head'); ?></strong><br><?= esc($signatories['mswdo_head']['position_title'] ?? 'MSWDO'); ?></td>
        <td style="border:none; text-align:center;">Certified Accounting Entry:<br><br><strong><?= esc($signatories['accountant']['full_name'] ?? 'Municipal Accountant'); ?></strong><br><?= esc($signatories['accountant']['position_title'] ?? 'Accountant'); ?></td>
    </tr>
</table>
</body>
</html>
