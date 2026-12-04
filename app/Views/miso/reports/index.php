<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $perf = $performance ?? []; ?>
<div class="app-page">
    <header class="app-header">
        <div><div class="app-eyebrow">Analytics &amp; Exports</div><h1 class="app-header__title">MISO Performance Reports</h1></div>
        <div class="app-header__actions"><a class="btn btn-success" href="<?= base_url('miso/reports/export'); ?>"><i data-feather="download" class="me-1"></i>Export Tickets (Excel)</a></div>
    </header>
    <?= $this->include('miso/partials/nav'); ?>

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

    <div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Tickets by Office / Department</div><div class="card-body">
        <table class="table table-striped"><thead><tr><th>Office</th><th class="text-end">Total Tickets</th><th class="text-end">SLA Breached</th></tr></thead><tbody>
        <?php foreach (($perf['by_office'] ?? []) as $row): ?>
            <tr><td><?= esc($row['office_name']); ?></td><td class="text-end"><?= (int) $row['total_count']; ?></td><td class="text-end text-danger"><?= (int) $row['breached_count']; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div></div>
</div>
<?= $this->endSection(); ?>
