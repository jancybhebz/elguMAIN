<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PPMP <?= esc($ppmp['ppmp_no']); ?></title>
<style>
    @page { size: legal landscape; margin: 10mm 10mm 12mm 10mm; }
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8pt; color: #111; margin: 0; }
    .header-title { text-align: center; margin-bottom: 8px; }
    .header-title h1 { font-size: 11pt; margin: 0 0 2px 0; text-transform: uppercase; }
    .header-title h2 { font-size: 10pt; margin: 0 0 2px 0; }
    .header-title p { font-size: 7.5pt; margin: 0; color: #444; }
    .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 8pt; }
    .meta-table td { padding: 3px 5px; border: 1px solid #888; }
    .meta-label { font-weight: bold; background: #f2f4f7; width: 14%; }
    .ppmp-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .ppmp-table thead { display: table-header-group; }
    .ppmp-table tr { page-break-inside: avoid; }
    .ppmp-table th {
        background: #1f4e78;
        color: #fff;
        font-size: 7pt;
        font-weight: bold;
        text-align: center;
        padding: 4px 3px;
        border: 1px solid #222;
        vertical-align: middle;
        word-wrap: break-word;
    }
    .ppmp-table td {
        font-size: 7.2pt;
        padding: 4px 3px;
        border: 1px solid #555;
        vertical-align: top;
        word-wrap: break-word;
    }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .total-row td { background: #e9ecef; font-weight: bold; font-size: 8pt; }
    .sig-table { width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; }
    .sig-table td { width: 25%; vertical-align: top; padding: 4px 8px; font-size: 8pt; }
    .sig-line { margin-top: 26px; border-top: 1px solid #222; padding-top: 3px; font-weight: bold; }
    .sig-role { font-size: 7pt; color: #444; }
</style>
</head>
<body>
    <div class="header-title">
        <h1><?= esc($lgu ?? 'Local Government Unit'); ?></h1>
        <h2>PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP) &mdash; FY <?= esc((string) $ppmp['fiscal_year']); ?></h2>
        <p>Standard 12-Column NGPA Form (Republic Act No. 12009 &bull; GPPB Resolution No. 03-2025)</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">End-User / Office:</td>
            <td style="width:36%;"><?= esc(($ppmp['office_code'] ? $ppmp['office_code'] . ' - ' : '') . ($ppmp['office_name'] ?? '')); ?></td>
            <td class="meta-label">PPMP No.:</td>
            <td style="width:18%;"><?= esc($ppmp['ppmp_no']); ?></td>
            <td class="meta-label">Plan Type:</td>
            <td style="width:12%;"><?= esc(strtoupper((string) $ppmp['plan_type'])); ?> (v<?= (int) ($ppmp['version'] ?? 1); ?>)</td>
        </tr>
        <tr>
            <td class="meta-label">Market Scoping Ref.:</td>
            <td><?= esc($ppmp['market_scoping_ref'] ?: 'N/A'); ?></td>
            <td class="meta-label">Status:</td>
            <td><?= esc(ucwords(str_replace('_', ' ', (string) $ppmp['status']))); ?></td>
            <td class="meta-label">Date Prepared:</td>
            <td><?= esc($ppmp['prepared_date'] ?: date('Y-m-d')); ?></td>
        </tr>
    </table>

    <table class="ppmp-table">
        <thead>
            <tr>
                <th style="width:15%;">1. General Description &amp; Objective</th>
                <th style="width:7%;">2. Type of Project</th>
                <th style="width:8%;">3. Quantity &amp; Size</th>
                <th style="width:11%;">4. Mode of Procurement</th>
                <th style="width:5%;">5. Pre-Proc Conf.</th>
                <th style="width:6%;">6. Start (MM/YYYY)</th>
                <th style="width:6%;">7. End (MM/YYYY)</th>
                <th style="width:7%;">8. Delivery (MM/YYYY)</th>
                <th style="width:9%;">9. Source of Funds</th>
                <th style="width:9%;">10. Est. Budget (PhP)</th>
                <th style="width:9%;">11. Supporting Docs</th>
                <th style="width:8%;">12. Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($ppmp['items'] ?? []) as $item): ?>
                <tr>
                    <td><?= esc($item['project_description']); ?></td>
                    <td class="text-center"><?= esc($item['project_type']); ?></td>
                    <td><?= esc($item['quantity_size']); ?></td>
                    <td><?= esc($item['procurement_mode']); ?></td>
                    <td class="text-center"><?= ! empty($item['pre_proc_conference']) ? 'Yes' : 'No'; ?></td>
                    <td class="text-center"><?= esc($item['start_procurement']); ?></td>
                    <td class="text-center"><?= esc($item['end_procurement']); ?></td>
                    <td class="text-center"><?= esc($item['delivery_period']); ?></td>
                    <td><?= esc($item['source_of_funds']); ?></td>
                    <td class="text-right">&#8369;<?= esc(number_format((float) $item['estimated_budget'], 2)); ?></td>
                    <td><?= esc($item['supporting_docs'] ?: '—'); ?></td>
                    <td><?= esc($item['remarks'] ?: ''); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="9" class="text-right">TOTAL ESTIMATED BUDGET (PhP):</td>
                <td class="text-right">&#8369;<?= esc(number_format((float) ($ppmp['total_budget'] ?? 0), 2)); ?></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <table class="sig-table">
        <tr>
            <td>
                <div>Prepared by:</div>
                <div class="sig-line"><?= esc($ppmp['prepared_by_name'] ?: 'End-User Representative'); ?></div>
                <div class="sig-role">End-User / Implementing Unit</div>
            </td>
            <td>
                <div>Submitted by:</div>
                <div class="sig-line"><?= esc($ppmp['submitted_by_name'] ?: ($ppmp['department_head_name'] ?: 'Department Head')); ?></div>
                <div class="sig-role">Department Head / Office Chief</div>
            </td>
            <td>
                <div>Verified as to Budget / Allotment:</div>
                <div class="sig-line"><?= esc($ppmp['verified_by_name'] ?: 'LGU Budget Officer'); ?></div>
                <div class="sig-role">Municipal / Provincial Budget Officer</div>
            </td>
            <td>
                <div>Approved by:</div>
                <div class="sig-line"><?= esc($ppmp['approved_by_name'] ?: 'Head of Procuring Entity'); ?></div>
                <div class="sig-role">Local Chief Executive (HoPE)</div>
            </td>
        </tr>
    </table>
</body>
</html>
