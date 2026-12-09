<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Purchase Request <?= esc($pr['pr_no']); ?></title>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.5pt; color: #111; margin: 0; }
    .header { text-align: center; margin-bottom: 10px; }
    .header h1 { font-size: 13pt; margin: 0 0 2px 0; letter-spacing: 0.5px; }
    .header h2 { font-size: 9.5pt; margin: 0; font-weight: normal; text-transform: uppercase; }
    table { width: 100%; border-collapse: collapse; }
    .meta-table td { border: 1px solid #333; padding: 4px 6px; font-size: 8pt; }
    .meta-label { font-weight: bold; background: #f3f4f6; width: 18%; }
    .items-table { margin-top: 8px; table-layout: fixed; }
    .items-table th {
        background: #1f4e78;
        color: #fff;
        font-size: 7.5pt;
        padding: 5px 4px;
        border: 1px solid #222;
        text-align: center;
    }
    .items-table td {
        border: 1px solid #333;
        padding: 4px 5px;
        font-size: 8pt;
        vertical-align: top;
        word-wrap: break-word;
    }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .total-row td { background: #e9ecef; font-weight: bold; }
    .purpose-box { border: 1px solid #333; border-top: none; padding: 6px; font-size: 8pt; min-height: 28px; }
    .sig-table { margin-top: 10px; page-break-inside: avoid; }
    .sig-table td { width: 25%; border: 1px solid #333; padding: 6px; vertical-align: top; font-size: 7.5pt; }
    .sig-title { font-weight: bold; margin-bottom: 22px; }
    .sig-name { border-top: 1px solid #222; padding-top: 3px; font-weight: bold; text-align: center; }
    .sig-sub { text-align: center; font-size: 7pt; color: #444; }
</style>
</head>
<body>
<?php
$settings       = is_array($settings ?? null) ? $settings : [];
$budgetFallback = trim((string) ($settings['default_budget_officer_name'] ?? '')) ?: '_________________________';
$hopeFallback   = trim((string) ($settings['default_hope_name'] ?? '')) ?: '_________________________';
$officeLabel    = ($pr['office_code'] ? $pr['office_code'] . ' - ' : '') . ($pr['office_name'] ?? '');
if (! empty($pr['section'])) {
    $officeLabel .= ' / ' . $pr['section'];
}
?>
    <div class="header">
        <h1>PURCHASE REQUEST</h1>
        <h2><?= esc($lgu ?? 'Local Government Unit'); ?></h2>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Entity Name:</td>
            <td style="width:32%;"><?= esc($lgu ?? 'Local Government Unit'); ?></td>
            <td class="meta-label">Fund Cluster:</td>
            <td style="width:32%;"><?= esc($pr['source_of_funds']); ?></td>
        </tr>
        <tr>
            <td class="meta-label">Office / Section:</td>
            <td><?= esc($officeLabel); ?></td>
            <td class="meta-label">PR No. &amp; Date:</td>
            <td><strong><?= esc($pr['pr_no']); ?></strong> &mdash; <?= esc($pr['pr_date']); ?></td>
        </tr>
        <tr>
            <td class="meta-label">Resp. Center Code:</td>
            <td><?= esc($pr['office_code'] ?: 'N/A'); ?></td>
            <td class="meta-label">SAI No. &amp; Date:</td>
            <td><?= esc($pr['sai_no'] ?: '__________'); ?> <?= ! empty($pr['sai_date']) ? '(' . esc($pr['sai_date']) . ')' : ''; ?></td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width:14%;">Stock / Property No.</th>
                <th style="width:10%;">Unit</th>
                <th style="width:40%;">Item Description</th>
                <th style="width:10%;">Quantity</th>
                <th style="width:13%;">Unit Cost (PhP)</th>
                <th style="width:13%;">Total Cost (PhP)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($pr['items'] ?? []) as $item): ?>
                <tr>
                    <td class="text-center"><?= esc($item['stock_property_no'] ?: ''); ?></td>
                    <td class="text-center"><?= esc($item['unit']); ?></td>
                    <td><?= esc($item['item_description']); ?></td>
                    <td class="text-right"><?= number_format((float) $item['quantity'], 2); ?></td>
                    <td class="text-right">&#8369;<?= number_format((float) $item['unit_cost'], 2); ?></td>
                    <td class="text-right">&#8369;<?= number_format((float) $item['total_cost'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL ESTIMATED COST (PhP)</td>
                <td class="text-right">&#8369;<?= number_format((float) ($pr['total_estimated_cost'] ?? 0), 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="purpose-box">
        <strong>Purpose:</strong> <?= esc($pr['purpose']); ?>
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-title">Requested by:</div>
                <div class="sig-name"><?= esc($pr['requested_by_name'] ?: '_________________________'); ?></div>
                <div class="sig-sub"><?= esc($pr['requested_by_designation'] ?: 'Department Head / End-User'); ?></div>
                <?php if (! empty($pr['requested_date'])): ?>
                    <div class="sig-sub">Date: <?= esc($pr['requested_date']); ?></div>
                <?php endif; ?>
            </td>
            <td>
                <div class="sig-title">Allotment Available:</div>
                <div class="sig-name"><?= esc($pr['budget_certified_by'] ?: $budgetFallback); ?></div>
                <div class="sig-sub">Municipal Budget Officer</div>
                <?php if (! empty($pr['budget_certified_date'])): ?>
                    <div class="sig-sub">Date: <?= esc($pr['budget_certified_date']); ?></div>
                <?php endif; ?>
            </td>
            <td>
                <div class="sig-title">Cash Available:</div>
                <div class="sig-name"><?= esc($pr['cash_verified_by'] ?: '_________________________'); ?></div>
                <div class="sig-sub">Municipal Treasurer</div>
                <?php if (! empty($pr['cash_verified_date'])): ?>
                    <div class="sig-sub">Date: <?= esc($pr['cash_verified_date']); ?></div>
                <?php endif; ?>
            </td>
            <td>
                <div class="sig-title">Approved by:</div>
                <div class="sig-name"><?= esc($pr['approved_by_name'] ?: $hopeFallback); ?></div>
                <div class="sig-sub">Head of Procuring Entity (HoPE)</div>
                <?php if (! empty($pr['approved_date'])): ?>
                    <div class="sig-sub">Date: <?= esc($pr['approved_date']); ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</body>
</html>
