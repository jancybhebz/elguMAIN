<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Purchase Order <?= esc($po['po_no']); ?></title>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.5pt; color: #111; margin: 0; }
    .header { text-align: center; margin-bottom: 10px; }
    .header h1 { font-size: 13pt; margin: 0 0 2px 0; letter-spacing: 0.5px; }
    .header h2 { font-size: 9.5pt; margin: 0; font-weight: normal; text-transform: uppercase; }
    table { width: 100%; border-collapse: collapse; }
    .meta-table td { border: 1px solid #333; padding: 4px 6px; font-size: 8pt; vertical-align: top; }
    .meta-label { font-weight: bold; background: #f3f4f6; }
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
    .words-box { border: 1px solid #333; border-top: none; padding: 5px 6px; font-size: 8pt; }
    .penalty-box { border: 1px solid #333; border-top: none; padding: 6px; font-size: 7.5pt; text-align: justify; }
    .sig-table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
    .sig-table td { width: 50%; border: 1px solid #333; border-top: none; padding: 7px; vertical-align: top; font-size: 8pt; }
    .sig-line { border-top: 1px solid #222; margin-top: 28px; padding-top: 3px; font-weight: bold; text-align: center; }
    .sig-sub { text-align: center; font-size: 7pt; color: #444; }
</style>
</head>
<body>
<?php
$settings         = is_array($settings ?? null) ? $settings : [];
$hopeFallback     = trim((string) ($settings['default_hope_name'] ?? '')) ?: '_________________________';
$accountantName   = trim((string) ($po['accountant_certified_by'] ?? '')) ?: '_________________________';
$hopeName         = trim((string) ($po['approved_by_hope_name'] ?? '')) ?: $hopeFallback;
$conformeName     = trim((string) ($po['supplier_conforme_name'] ?? '')) ?: '_________________________';
?>
    <div class="header">
        <h1>PURCHASE ORDER</h1>
        <h2><?= esc($lgu ?? 'Local Government Unit'); ?></h2>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width:55%;">
                <strong>Supplier:</strong> <?= esc($po['supplier_name'] ?? ''); ?><br>
                <strong>Address:</strong> <?= esc($po['supplier_address'] ?? ''); ?><br>
                <strong>TIN:</strong> <?= esc($po['tin'] ?: 'N/A'); ?>
            </td>
            <td style="width:45%;">
                <strong>P.O. No.:</strong> <?= esc($po['po_no']); ?><br>
                <strong>Date:</strong> <?= esc($po['po_date']); ?><br>
                <strong>Mode of Procurement:</strong> <?= esc($po['procurement_mode']); ?>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <em>Gentlemen: Please furnish this Office the following articles subject to the terms and conditions contained herein:</em>
            </td>
        </tr>
        <tr>
            <td>
                <strong>Place of Delivery:</strong> <?= esc($po['place_of_delivery']); ?><br>
                <strong>Date of Delivery:</strong> <?= esc($po['date_of_delivery'] ?: 'Within contract duration'); ?>
            </td>
            <td>
                <strong>Delivery Term:</strong> <?= esc($po['delivery_term']); ?><br>
                <strong>Payment Term:</strong> <?= esc($po['payment_term']); ?>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width:14%;">Stock / Property No.</th>
                <th style="width:10%;">Unit</th>
                <th style="width:40%;">Description</th>
                <th style="width:10%;">Quantity</th>
                <th style="width:13%;">Unit Cost (PhP)</th>
                <th style="width:13%;">Amount (PhP)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($po['items'] ?? []) as $item): ?>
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
                <td colspan="5" class="text-right">TOTAL</td>
                <td class="text-right">&#8369;<?= number_format((float) $po['total_amount'], 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="words-box">
        <strong>(Total Amount in Words):</strong> <?= esc($po['amount_in_words']); ?>
    </div>

    <div class="penalty-box">
        In case of failure to make the full delivery within the time specified above, a penalty of one-tenth (1/10) of one percent
        for every day of delay shall be imposed on the undelivered item/s.
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <div><strong>Conforme:</strong></div>
                <div class="sig-line"><?= esc($conformeName); ?></div>
                <div class="sig-sub">Signature over Printed Name of Supplier</div>
                <div class="sig-sub">Date: <?= esc($po['supplier_conforme_date'] ?: '________________'); ?></div>
            </td>
            <td>
                <div><strong>Very truly yours,</strong></div>
                <div class="sig-line"><?= esc($hopeName); ?></div>
                <div class="sig-sub">Signature over Printed Name of Authorized Official (HoPE)</div>
                <div class="sig-sub">Date: <?= esc($po['approved_date'] ?: '________________'); ?></div>
            </td>
        </tr>
        <tr>
            <td>
                <div><strong>Fund Cluster:</strong> <?= esc($po['source_of_funds'] ?? 'General Fund'); ?></div>
                <div><strong>Funds Available:</strong></div>
                <div class="sig-line"><?= esc($accountantName); ?></div>
                <div class="sig-sub">Signature over Printed Name of Municipal Accountant</div>
                <div class="sig-sub">Date: <?= esc($po['accountant_certified_date'] ?: '________________'); ?></div>
            </td>
            <td>
                <div><strong>ORS / BURS / OBR No.:</strong> <?= esc($po['obr_no'] ?: '________________________'); ?></div>
                <div style="margin-top:6px;"><strong>Date of ORS / BURS / OBR:</strong> <?= esc($po['accountant_certified_date'] ?: '________________________'); ?></div>
                <div style="margin-top:6px;"><strong>Amount:</strong> &#8369;<?= number_format((float) $po['total_amount'], 2); ?></div>
            </td>
        </tr>
    </table>
</body>
</html>
