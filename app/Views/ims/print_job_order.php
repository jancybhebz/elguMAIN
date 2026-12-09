<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'IT Service Job Order'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; color: #111; background: #fff; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('ims#requests'); ?>">Back to IMS</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print Job Order</button>
    </div>

    <div class="border p-4">
        <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h1 class="h4 mb-1">Information Management Systems (IMS)</h1>
                <div class="text-muted">I.T. Repair &amp; Maintenance Job Order</div>
            </div>
            <div class="text-end">
                <div><strong>IMS No.:</strong> <?= esc($request['request_number']); ?></div>
                <div><strong>TDMS No.:</strong> <?= esc($request['tdms_transaction_number']); ?></div>
                <div><strong>Status:</strong> <?= esc(ucwords(str_replace('_', ' ', $request['status']))); ?></div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div><strong>Requester:</strong> <?= esc($request['requester_name']); ?></div>
                <div><strong>Office:</strong> <?= esc($request['office_name'] ?? '—'); ?></div>
                <div><strong>Contact:</strong> <?= esc(trim(($request['requester_email'] ?? '') . ' ' . ($request['requester_mobile'] ?? '')) ?: '—'); ?></div>
            </div>
            <div class="col-md-6">
                <div><strong>Assigned Technician:</strong> <?= esc($request['technician_name'] ?? 'Unassigned'); ?></div>
                <div><strong>Priority:</strong> <?= esc(ucfirst($request['priority'])); ?></div>
                <div><strong>SLA Due:</strong> <?= esc($request['due_at'] ?? '—'); ?></div>
            </div>
        </div>

        <div class="mb-3">
            <div><strong>Linked IT Equipment:</strong> <?= $request['asset_code'] ? esc($request['asset_code'] . ' · ' . $request['equipment_name'] . ' (' . trim(($request['brand'] ?? '') . ' ' . ($request['model'] ?? '')) . ', S/N: ' . ($request['serial_number'] ?? 'N/A') . ')') : 'None / General IT Support'; ?></div>
        </div>

        <div class="mb-3">
            <div><strong>Subject:</strong> <?= esc($request['subject']); ?></div>
            <div class="mt-1"><strong>Description:</strong><br><?= nl2br(esc($request['description'] ?? '—')); ?></div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="border p-2 h-100">
                    <strong>Technical Diagnosis:</strong>
                    <div class="mt-1"><?= nl2br(esc($request['diagnosis'] ?? '—')); ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border p-2 h-100">
                    <strong>Resolution / Action Taken:</strong>
                    <div class="mt-1"><?= nl2br(esc($request['resolution_notes'] ?? '—')); ?></div>
                </div>
            </div>
        </div>

        <h2 class="h6">Consumed IT Supplies &amp; Parts</h2>
        <table class="table table-sm table-bordered mb-4">
            <thead><tr><th>Code</th><th>Item</th><th>Qty</th><th>Unit Cost</th><th>Total Cost</th><th>Notes</th></tr></thead>
            <tbody>
                <?php if (empty($supplies)): ?>
                    <tr><td colspan="6" class="text-center text-muted">No IT supplies issued.</td></tr>
                <?php else: foreach ($supplies as $s): ?>
                    <tr>
                        <td><?= esc($s['item_code']); ?></td>
                        <td><?= esc($s['item_name']); ?></td>
                        <td><?= (int) $s['quantity']; ?> <?= esc($s['unit']); ?></td>
                        <td><?= number_format((float) $s['unit_cost'], 2); ?></td>
                        <td><?= number_format((float) $s['total_cost'], 2); ?></td>
                        <td><?= esc($s['notes'] ?? '—'); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="4" class="text-end">Total Parts Cost</th><th colspan="2"><?= number_format((float) ($total_parts_cost ?? 0), 2); ?></th></tr>
            </tfoot>
        </table>

        <div class="row pt-4 mt-4 text-center">
            <div class="col-6">
                <div class="border-top pt-2 mx-4"><strong><?= esc($request['technician_name'] ?? 'IT Technician'); ?></strong><br><small>Serviced By</small></div>
            </div>
            <div class="col-6">
                <div class="border-top pt-2 mx-4"><strong><?= esc($request['requester_name']); ?></strong><br><small>Acknowledged By</small></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
