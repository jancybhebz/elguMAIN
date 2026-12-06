<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $perf = $performance ?? []; $lk = $lookups ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div><div class="app-eyebrow">Analytics &amp; Exports</div><h1 class="app-header__title">MISO Performance Reports</h1></div>
        <div class="app-header__actions d-flex gap-2">
            <a class="btn btn-outline-danger" target="_blank" href="<?= base_url('miso/reports/pdf'); ?>"><i data-feather="file-text" class="me-1"></i>Print PDF Report</a>
            <a class="btn btn-success" href="<?= base_url('miso/reports/export'); ?>"><i data-feather="download" class="me-1"></i>Export All (Excel)</a>
        </div>
    </header>
    <?= $this->include('miso/partials/nav'); ?>

    <form method="get" action="<?= base_url('miso/reports/export'); ?>" class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small">Filter by Status</label><select name="status" class="form-select"><option value="all">All Statuses</option><option value="submitted">Submitted</option><option value="in_progress">In Progress</option><option value="resolved">Resolved</option><option value="closed">Closed</option></select></div>
            <div class="col-md-5"><label class="form-label small">Filter by Office</label><select name="department_id" class="form-select"><option value="">All Offices</option><?php foreach (($lk['offices'] ?? []) as $o): ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Export Filtered Excel</button></div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Average Satisfaction Rating</div>
            <div class="fs-2 fw-bold"><?= number_format((float) ($perf['avg_rating'] ?? 0), 2); ?> / 5.00</div>
        </div></div></div>
        <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Total Recorded Repair Costs</div>
            <div class="fs-2 fw-bold">PHP <?= number_format((float) ($perf['total_actual_cost'] ?? 0), 2); ?></div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Tickets by Office / Department</div><div class="card-body">
            <table class="table table-striped mb-0"><thead><tr><th>Office</th><th class="text-end">Total Tickets</th><th class="text-end">SLA Breached</th></tr></thead><tbody>
            <?php foreach (($perf['by_office'] ?? []) as $row): ?>
                <tr><td><?= esc($row['office_name']); ?></td><td class="text-end"><?= (int) $row['total_count']; ?></td><td class="text-end text-danger"><?= (int) $row['breached_count']; ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Monthly Activity Trend</div><div class="card-body">
            <?php foreach (($perf['monthly_trend'] ?? []) as $m): $sub = (int) $m['submitted_count']; $res = (int) $m['resolved_count']; $pct = $sub > 0 ? min(100, round(($res / $sub) * 100)) : 0; ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small"><span><?= esc($m['ym']); ?></span><span><?= $res; ?> / <?= $sub; ?> resolved</span></div>
                    <div class="progress" style="height:8px;"><div class="progress-bar bg-success" style="width: <?= $pct; ?>%;"></div></div>
                </div>
            <?php endforeach; ?>
        </div></div></div>
    </div>
</div>
<?= $this->endSection(); ?>
