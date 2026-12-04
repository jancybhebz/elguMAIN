<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header"><div><div class="app-eyebrow">Preventive Maintenance &amp; Infrastructure</div><h1 class="app-header__title">Maintenance Plans, Network Incidents &amp; Remote Logs</h1></div></header>
    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Maintenance Plans</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Code</th><th>Title</th><th>Freq</th><th>Next Run</th></tr></thead><tbody>
            <?php foreach (($plans ?? []) as $p): ?>
                <tr><td><?= esc($p['plan_code']); ?></td><td><?= esc($p['title']); ?></td><td><?= esc($p['frequency']); ?></td><td><?= esc($p['next_run_date']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Generated Work Orders</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>WO No.</th><th>Plan</th><th>Due</th><th>Status</th></tr></thead><tbody>
            <?php foreach (($workOrders ?? []) as $w): ?>
                <tr><td><?= esc($w['work_order_no']); ?></td><td><?= esc($w['plan_title'] ?? '—'); ?></td><td><?= esc($w['due_date']); ?></td><td><span class="badge bg-info text-dark"><?= esc($w['status']); ?></span></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Network &amp; Infrastructure Incidents</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Code</th><th>Type</th><th>Title</th><th>Status</th></tr></thead><tbody>
            <?php foreach (($incidents ?? []) as $i): ?>
                <tr><td><?= esc($i['incident_code']); ?></td><td><?= esc($i['infra_type']); ?></td><td><?= esc($i['title']); ?></td><td><?= esc($i['status']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Remote Support Session Logs</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Target</th><th>Tool</th><th>Technician</th><th>Started</th></tr></thead><tbody>
            <?php foreach (($remoteSessions ?? []) as $rs): ?>
                <tr><td><?= esc($rs['target_user_name']); ?></td><td><?= esc($rs['tool_used']); ?></td><td><?= esc($rs['technician_name'] ?? '—'); ?></td><td><?= esc($rs['session_started_at']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
    </div>
</div>
<?= $this->endSection(); ?>
