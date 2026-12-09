<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notice to Proceed <?= esc($ntp['ntp_no']); ?></title>
<style>
    @page { size: A4 portrait; margin: 18mm; }
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10pt; color: #111; line-height: 1.45; }
    .header { text-align: center; border-bottom: 2px solid #1f4e78; padding-bottom: 8px; margin-bottom: 18px; }
    .header h1 { font-size: 14pt; margin: 0 0 3px 0; text-transform: uppercase; }
    .header h2 { font-size: 10.5pt; margin: 0; font-weight: normal; }
    .doc-title { text-align: center; font-size: 13pt; font-weight: bold; letter-spacing: 1px; margin: 14px 0 18px 0; text-decoration: underline; }
    .box { border: 1px solid #333; padding: 10px; background: #f8f9fa; margin: 14px 0; }
    .sig-grid { width: 100%; margin-top: 32px; border-collapse: collapse; }
    .sig-grid td { width: 50%; vertical-align: top; padding: 6px 12px 6px 0; }
    .sig-line { border-top: 1px solid #111; margin-top: 36px; padding-top: 4px; font-weight: bold; }
</style>
</head>
<body>
    <div class="header">
        <h2>Republic of the Philippines</h2>
        <h1><?= esc($lgu ?? 'Local Government Unit'); ?></h1>
        <div>Office of the Local Chief Executive</div>
    </div>

    <div class="doc-title">NOTICE TO PROCEED</div>

    <table style="width:100%; margin-bottom:16px;">
        <tr>
            <td><strong>NTP No.:</strong> <?= esc($ntp['ntp_no']); ?></td>
            <td style="text-align:right;"><strong>Date:</strong> <?= esc($ntp['ntp_date']); ?></td>
        </tr>
        <tr>
            <td><strong>PO Reference:</strong> <?= esc($ntp['po_no'] ?? ''); ?></td>
            <td style="text-align:right;"><strong>NOA Reference:</strong> <?= esc($ntp['noa_no'] ?? ''); ?></td>
        </tr>
    </table>

    <p>
        <strong><?= esc($ntp['supplier_name'] ?? ''); ?></strong><br>
        <?= esc($ntp['supplier_address'] ?? ''); ?><br>
        <em>Attention: <?= esc($ntp['contact_person'] ?: 'Authorized Representative'); ?></em>
    </p>

    <p>Dear Sir / Madam:</p>

    <p>
        The attached Purchase Order (<strong><?= esc($ntp['po_no'] ?? ''); ?></strong>) in the total amount of
        <strong>PhP <?= number_format((float) ($ntp['total_amount'] ?? 0), 2); ?></strong> having been approved,
        notice is hereby given to <strong><?= esc($ntp['supplier_name'] ?? ''); ?></strong> that delivery/performance
        for <strong><?= esc($ntp['purpose'] ?? 'the contract'); ?></strong> may commence effective upon receipt of this Notice.
    </p>

    <div class="box">
        <strong>Place of Delivery:</strong> <?= esc($ntp['place_of_delivery'] ?? ''); ?><br>
        <strong>Contract Duration:</strong> <?= (int) $ntp['contract_duration_days']; ?> calendar days from receipt of NTP<br>
        <strong>Delivery Term:</strong> <?= esc($ntp['delivery_term'] ?? ''); ?><br>
        <?php if (! empty($ntp['expected_completion_date'])): ?>
            <strong>Expected Completion Date:</strong> <?= esc($ntp['expected_completion_date']); ?>
        <?php endif; ?>
    </div>

    <p>Upon receipt of this Notice, you are responsible for performing the services/deliveries under the terms and conditions of the Purchase Order and in accordance with the Implementation Schedule.</p>

    <table class="sig-grid">
        <tr>
            <td>
                <div>Very truly yours,</div>
                <div class="sig-line"><?= esc($ntp['issued_by_hope_name'] ?: '____________________________'); ?></div>
                <div>Head of Procuring Entity (HoPE)</div>
            </td>
            <td>
                <div>I acknowledge receipt of this Notice on:</div>
                <div class="sig-line"><?= esc($ntp['conformed_by_name'] ?: '____________________________'); ?></div>
                <div>Signature over Printed Name of Supplier</div>
                <div>Date Received: <?= esc($ntp['supplier_receipt_date'] ?: '________________'); ?></div>
            </td>
        </tr>
    </table>
</body>
</html>
