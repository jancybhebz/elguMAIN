<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= esc($ticket['ticket_number']); ?> - Maintenance &amp; Repair Request Slip</title>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1f2937; line-height: 1.35; }
    .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 10px; position: relative; }
    .header h2 { margin: 0; font-size: 13px; color: #1e3a8a; text-transform: uppercase; }
    .header p { margin: 2px 0; font-size: 9px; color: #4b5563; }
    .ctrl-box { position: absolute; right: 0; top: 0; text-align: right; font-size: 8.5px; }
    .section { border: 1px solid #cbd5e1; margin-bottom: 8px; }
    .section-title { background: #1e3a8a; color: #ffffff; padding: 4px 8px; font-weight: bold; font-size: 9.5px; text-transform: uppercase; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 4px 6px; border: 1px solid #e2e8f0; vertical-align: top; }
    .lbl { width: 20%; font-weight: bold; background: #f8fafc; color: #334155; }
    .val { width: 30%; }
    .sig-box { height: 42px; border-bottom: 1px solid #64748b; margin-bottom: 3px; }
    .qr-cell { width: 95px; text-align: center; vertical-align: middle; }
</style>
</head>
<body>
    <div class="header">
        <div class="ctrl-box">
            <strong>Doc Code:</strong> <?= esc($settings['document_control_code'] ?? 'MISO-FM-001'); ?><br>
            <strong>Ticket No.:</strong> <?= esc($ticket['ticket_number']); ?><br>
            <strong>Status:</strong> <?= esc(strtoupper(str_replace('_', ' ', (string) $ticket['status']))); ?>
        </div>
        <p>Republic of the Philippines &bull; <?= esc($settings['lgu_header_municipality'] ?? 'Municipality of Paete, Laguna'); ?></p>
        <h2><?= esc($settings['lgu_header_office'] ?? 'Municipal Information Systems Office (MISO)'); ?></h2>
        <p><strong>DIGITAL MAINTENANCE &amp; REPAIR REQUEST SLIP</strong></p>
    </div>

    <div class="section">
        <div class="section-title">Section A — Request Information</div>
        <table>
            <tr>
                <td class="lbl">Ticket Number</td><td class="val"><strong><?= esc($ticket['ticket_number']); ?></strong></td>
                <td class="lbl">Date Submitted</td><td class="val"><?= esc($ticket['submitted_at']); ?></td>
            </tr>
            <tr>
                <td class="lbl">Office / Department</td><td class="val"><?= esc($ticket['office_name'] ?? 'N/A'); ?></td>
                <td class="lbl">Requested By</td><td class="val"><?= esc($ticket['requester_name']); ?><?= ! empty($ticket['requester_position']) ? ' (' . esc($ticket['requester_position']) . ')' : ''; ?></td>
            </tr>
            <tr>
                <td class="lbl">Contact / Local</td><td class="val"><?= esc($ticket['requester_contact'] ?? 'N/A'); ?></td>
                <td class="lbl">Room / Location</td><td class="val"><?= esc($ticket['location'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <td class="lbl">Service Type</td><td class="val"><?= esc($ticket['service_type']); ?></td>
                <td class="lbl">Priority</td><td class="val"><?= esc($ticket['priority_name'] ?? 'Normal'); ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Section B — Equipment / System Information</div>
        <table>
            <tr>
                <td class="lbl">Category</td><td class="val"><?= esc($ticket['category_name'] ?? 'General ICT'); ?></td>
                <td class="lbl">Equipment Name</td><td class="val"><?= esc($ticket['equipment_name'] ?? $ticket['unregistered_equipment_name'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <td class="lbl">Asset / Property No.</td><td class="val"><?= esc($ticket['asset_code'] ?? $ticket['unregistered_asset_tag'] ?? 'Unregistered'); ?> <?= ! empty($ticket['property_number']) ? '(' . esc($ticket['property_number']) . ')' : ''; ?></td>
                <td class="lbl">Brand / Model</td><td class="val"><?= esc(trim(($ticket['eq_brand'] ?? '') . ' ' . ($ticket['eq_model'] ?? '')) ?: ($ticket['unregistered_brand_model'] ?? 'N/A')); ?></td>
            </tr>
            <tr>
                <td class="lbl">Serial Number</td><td class="val"><?= esc($ticket['eq_serial'] ?? $ticket['unregistered_serial_no'] ?? 'N/A'); ?></td>
                <td class="lbl">Warranty Expiry</td><td class="val"><?= esc($ticket['warranty_expiry'] ?? 'N/A'); ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Section C — Issue Description</div>
        <table>
            <tr><td class="lbl">Subject</td><td colspan="3"><strong><?= esc($ticket['subject']); ?></strong></td></tr>
            <tr><td class="lbl">Description</td><td colspan="3"><?= nl2br(esc($ticket['description'])); ?></td></tr>
            <tr>
                <td class="lbl">First Observed</td><td class="val"><?= esc($ticket['first_observed_at'] ?? 'N/A'); ?></td>
                <td class="lbl">Occurrence</td><td class="val"><?= esc($ticket['occurrence_type'] ?? 'Continuous'); ?></td>
            </tr>
            <tr>
                <td class="lbl">Impacted Scope</td><td class="val"><?= esc($ticket['impacted_scope'] ?? 'N/A'); ?></td>
                <td class="lbl">Initial Steps Taken</td><td class="val"><?= esc($ticket['troubleshooting_done'] ?? 'None'); ?></td>
            </tr>
        </table>
    </div>

    <?php
    $diag = $ticket['diagnostics'][0] ?? null;
    $res = $ticket['resolutions'][0] ?? null;
    $totalCost = 0.0;
    foreach ($ticket['costs'] ?? [] as $c) {
        if (empty($c['is_estimated'])) {
            $totalCost += (float) $c['total_cost'];
        }
    }
    ?>
    <div class="section">
        <div class="section-title">Section D — MISO Technical Assessment &amp; Resolution</div>
        <table>
            <tr>
                <td class="lbl">Assigned Technician</td><td class="val"><?= esc($ticket['technician_name'] ?? 'Unassigned'); ?></td>
                <td class="lbl">Assigned / Started</td><td class="val"><?= esc($ticket['assigned_at'] ?? 'N/A'); ?></td>
            </tr>
            <tr><td class="lbl">Diagnostics &amp; Findings</td><td colspan="3"><?= nl2br(esc($diag['findings'] ?? 'Pending technical assessment')); ?></td></tr>
            <tr><td class="lbl">Root Cause</td><td colspan="3"><?= nl2br(esc($res['root_cause'] ?? $diag['root_cause'] ?? 'N/A')); ?></td></tr>
            <tr><td class="lbl">Work Performed</td><td colspan="3"><?= nl2br(esc($res['work_performed'] ?? 'Pending completion')); ?></td></tr>
            <tr>
                <td class="lbl">Resolution Class</td><td class="val"><?= esc($res['resolution_classification'] ?? 'N/A'); ?></td>
                <td class="lbl">Actual Repair Cost</td><td class="val">PHP <?= number_format($totalCost, 2); ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Section E — Acknowledgment &amp; Verification</div>
        <table>
            <tr>
                <td style="width:28%; text-align:center;">
                    <div class="sig-box">
                        <?php
                        $sigRel = (string) ($ack['requestor_signature_path'] ?? '');
                        $sigAbs = $sigRel !== '' ? rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sigRel) : '';
                        if ($sigAbs !== '' && is_file($sigAbs)) {
                            echo '<img src="data:image/png;base64,' . base64_encode((string) file_get_contents($sigAbs)) . '" style="max-height:38px;" alt="Signature">';
                        }
                        ?>
                    </div>
                    <strong><?= esc($ticket['requester_name']); ?></strong><br>
                    Requestor Signature &amp; Date
                </td>
                <td style="width:28%; text-align:center;">
                    <div class="sig-box"></div>
                    <strong><?= esc($ticket['technician_name'] ?? 'MISO Technician'); ?></strong><br>
                    MISO Technician Signature
                </td>
                <td style="width:28%; text-align:center;">
                    <div class="sig-box"></div>
                    <strong>MISO Supervisor</strong><br>
                    Approval / Verification
                </td>
                <td class="qr-cell">
                    <?php if (! empty($qrDataUri)): ?>
                        <img src="<?= esc($qrDataUri, 'attr'); ?>" alt="QR" style="width:76px;height:76px;"><br>
                    <?php endif; ?>
                    <span style="font-size:7.5px;">Scan to Verify</span>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
