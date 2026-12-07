<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notice of Award <?= esc($noa['noa_no']); ?></title>
<style>
    @page { size: A4 portrait; margin: 18mm; }
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10pt; color: #111; line-height: 1.45; }
    .header { text-align: center; border-bottom: 2px solid #1f4e78; padding-bottom: 8px; margin-bottom: 18px; }
    .header h1 { font-size: 14pt; margin: 0 0 3px 0; text-transform: uppercase; }
    .header h2 { font-size: 10.5pt; margin: 0; font-weight: normal; }
    .doc-title { text-align: center; font-size: 13pt; font-weight: bold; letter-spacing: 1px; margin: 14px 0 18px 0; text-decoration: underline; }
    .meta { margin-bottom: 16px; }
    .meta td { padding: 3px 4px; vertical-align: top; }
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
        <div>Bids and Awards Committee (BAC)</div>
    </div>

    <div class="doc-title">NOTICE OF AWARD</div>

    <table class="meta" style="width:100%;">
        <tr>
            <td style="width:60%;"><strong>NOA No.:</strong> <?= esc($noa['noa_no']); ?></td>
            <td style="width:40%; text-align:right;"><strong>Date:</strong> <?= esc($noa['noa_date']); ?></td>
        </tr>
        <tr>
            <td><strong>PR Reference:</strong> <?= esc($noa['pr_no'] ?? ''); ?></td>
            <td style="text-align:right;"><strong>PhilGEPS Ref.:</strong> <?= esc($noa['philgeps_ref_no'] ?: 'N/A'); ?></td>
        </tr>
    </table>

    <p>
        <strong><?= esc($noa['supplier_name'] ?? ''); ?></strong><br>
        <?php if (! empty($noa['trade_name'])): ?>
            DBA: <?= esc($noa['trade_name']); ?><br>
        <?php endif; ?>
        <?= esc($noa['supplier_address'] ?? ''); ?><br>
        <em>Attention: <?= esc($noa['contact_person'] ?: 'Authorized Representative'); ?></em>
    </p>

    <p>Dear Sir / Madam:</p>

    <p>
        We are pleased to notify you that your bid/quotation for <strong><?= esc($noa['purpose'] ?? 'the procurement project'); ?></strong>
        under <strong><?= esc($noa['procurement_mode']); ?></strong>, per BAC Resolution No.
        <strong><?= esc($noa['bac_resolution_no']); ?></strong> dated <strong><?= esc($noa['bac_resolution_date']); ?></strong>,
        is hereby accepted and awarded to your firm in the total contract amount of:
    </p>

    <div class="box">
        <strong>Contract Amount:</strong>
        <span style="font-size:12pt;">PhP <?= number_format((float) $noa['contract_amount'], 2); ?></span>
        <br>
        <strong>Requisitioning Office:</strong> <?= esc(($noa['office_code'] ? $noa['office_code'] . ' - ' : '') . ($noa['office_name'] ?? '')); ?>
    </div>

    <?php if ((int) ($noa['performance_security_required'] ?? 0) === 1): ?>
        <p>
            You are hereby required to post a <strong>Performance Security</strong> within ten (10) calendar days from receipt hereof
            in accordance with Republic Act No. 12009 (NGPA) and its Implementing Rules and Regulations.
            <?php if (! empty($noa['performance_security_ref'])): ?>
                (Posted: <?= esc($noa['performance_security_form'] ?? ''); ?> — Ref. <?= esc($noa['performance_security_ref']); ?>,
                Amount: PhP <?= number_format((float) ($noa['performance_security_amount'] ?? 0), 2); ?>)
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <p>Please signify your conformity below and return the signed copy of this Notice of Award.</p>

    <table class="sig-grid">
        <tr>
            <td>
                <div>Very truly yours,</div>
                <div class="sig-line"><?= esc($noa['issued_by_hope_name'] ?: '____________________________'); ?></div>
                <div>Head of Procuring Entity (HoPE)</div>
            </td>
            <td>
                <div>Conforme:</div>
                <div class="sig-line"><?= esc($noa['conformed_by_name'] ?: '____________________________'); ?></div>
                <div>Signature over Printed Name of Supplier</div>
                <div>Date: <?= esc($noa['conformed_date'] ?: '________________'); ?></div>
            </td>
        </tr>
    </table>
</body>
</html>
