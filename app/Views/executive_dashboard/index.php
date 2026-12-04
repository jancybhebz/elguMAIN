<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $k = $metrics['kpis']; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Executive &amp; Operations Dashboard</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Home</a></li><li class="breadcrumb-item active"><?= esc(ucfirst($mode)); ?> View</li></ol></nav>
    </div>
    <div class="btn-group btn-group-sm">
        <?php foreach (['system' => 'System-wide', 'executive' => 'Executive', 'department' => 'Department', 'personal' => 'Personal', 'records' => 'Records', 'monitoring' => 'Monitoring'] as $mk => $ml) : ?>
            <a href="<?= base_url('executive-dashboard?mode=' . $mk); ?>" class="btn btn-<?= $mode === $mk ? 'primary' : 'outline-secondary'; ?>"><?= esc($ml); ?></a>
        <?php endforeach; ?>
    </div>
</div>

<!-- 8 Global Filters -->
<form method="get" class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
    <input type="hidden" name="mode" value="<?= esc($mode, 'attr'); ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label form-label-sm mb-1">From</label><input class="form-control form-control-sm" type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '', 'attr'); ?>"></div>
        <div class="col-md-2"><label class="form-label form-label-sm mb-1">To</label><input class="form-control form-control-sm" type="date" name="date_to" value="<?= esc($filters['date_to'] ?? '', 'attr'); ?>"></div>
        <div class="col-md-2"><label class="form-label form-label-sm mb-1">Department</label><select class="form-select form-select-sm" name="office_id"><option value="">All</option><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>" <?= ($filters['office_id'] ?? '') == $o['id'] ? 'selected' : ''; ?>><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label form-label-sm mb-1">Transaction Type</label><select class="form-select form-select-sm" name="request_type"><option value="">All</option><?php foreach ($requestTypes as $rt) : ?><option value="<?= esc($rt['name'], 'attr'); ?>" <?= ($filters['request_type'] ?? '') === $rt['name'] ? 'selected' : ''; ?>><?= esc($rt['name']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label form-label-sm mb-1">Priority</label><select class="form-select form-select-sm" name="priority"><option value="">All</option><option value="low">Low</option><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm flex-grow-1" type="submit">Apply</button><a href="<?= base_url('executive-dashboard?mode=' . $mode); ?>" class="btn btn-outline-secondary btn-sm">Reset</a></div>
    </div>
</div></form>

<!-- Top KPI Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2 px-3"><div class="small text-muted">Active TXNs</div><div class="h4 fw-bold mb-0"><?= number_format($k['total_active']); ?></div></div></div></div>
    <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2 px-3"><div class="small text-muted">Pending TXNs</div><div class="h4 fw-bold text-primary mb-0"><?= number_format($k['pending']); ?></div></div></div></div>
    <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2 px-3"><div class="small text-muted">Completed</div><div class="h4 fw-bold text-success mb-0"><?= number_format($k['completed']); ?></div></div></div></div>
    <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2 px-3"><div class="small text-muted">Overdue TXNs</div><div class="h4 fw-bold text-danger mb-0"><?= number_format($k['overdue']); ?></div></div></div></div>
    <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2 px-3"><div class="small text-muted">SLA Compliance</div><div class="h4 fw-bold text-info mb-0"><?= esc($k['sla_compliance']); ?>%</div><div class="small text-muted">Avg <?= esc($k['avg_processing_hours']); ?>h</div></div></div></div>
    <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2 px-3"><div class="small text-muted">Inbox / Alerts</div><div class="h4 fw-bold mb-0"><?= number_format($k['unread_notifications']); ?> / <?= number_format($k['unread_messages']); ?></div><div class="small text-muted">Notif / Msg</div></div></div></div>
</div>

<!-- Document KPIs -->
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3 d-flex justify-content-between"><span>Incoming Documents</span><strong><?= number_format($k['incoming_docs']); ?></strong></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3 d-flex justify-content-between"><span>Outgoing Documents</span><strong><?= number_format($k['outgoing_docs']); ?></strong></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3 d-flex justify-content-between"><span>Documents Awaiting Action</span><strong class="text-warning"><?= number_format($k['awaiting_docs']); ?></strong></div></div></div>
</div>

<!-- Analytics & Operational Feeds -->
<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Department Workload</div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr><th>Department</th><th class="text-end">Total</th><th class="text-end">Overdue</th></tr></thead><tbody><?php foreach ($metrics['department_workload'] as $dw) : ?><tr><td><?= esc($dw['office_name'] ?? 'Unassigned'); ?></td><td class="text-end"><?= (int) $dw['total_cnt']; ?></td><td class="text-end text-danger"><?= (int) $dw['overdue_cnt']; ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Transactions by Status &amp; Service</div><div class="card-body"><div class="row"><div class="col-6"><h6 class="small fw-bold">By Status</h6><ul class="list-unstyled small mb-0"><?php foreach ($metrics['by_status'] as $bs) : ?><li><?= esc(ucwords(str_replace('_', ' ', (string) $bs['status']))); ?>: <strong><?= (int) $bs['cnt']; ?></strong></li><?php endforeach; ?></ul></div><div class="col-6"><h6 class="small fw-bold">By Service</h6><ul class="list-unstyled small mb-0"><?php foreach ($metrics['by_service'] as $bsv) : ?><li><?= esc($bsv['label']); ?>: <strong><?= (int) $bsv['cnt']; ?></strong></li><?php endforeach; ?></ul></div></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Upcoming Deadlines</div><div class="list-group list-group-flush small"><?php foreach ($metrics['upcoming_deadlines'] as $ud) : ?><a href="<?= base_url('transaction-documents/transactions/' . (int) $ud['id']); ?>" class="list-group-item list-group-item-action"><strong><?= esc($ud['transaction_number']); ?></strong> — <?= esc($ud['subject']); ?><div class="text-muted">Due: <?= esc($ud['due_at']); ?></div></a><?php endforeach; ?></div></div></div>
    <div class="col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Recent Announcements</div><div class="list-group list-group-flush small"><?php foreach ($metrics['recent_announcements'] as $ra) : ?><div class="list-group-item"><strong><?= esc($ra['title']); ?></strong><div class="text-muted"><?= esc($ra['category']); ?> &bull; <?= esc($ra['publish_at'] ?? $ra['created_at']); ?></div></div><?php endforeach; ?></div></div></div>
    <div class="col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Recent System Activities</div><div class="list-group list-group-flush small"><?php foreach ($metrics['recent_activities'] as $act) : ?><div class="list-group-item"><strong><?= esc($act['fullname'] ?? 'System'); ?></strong>: <?= esc($act['action']); ?><div class="text-muted"><?= esc($act['created_at']); ?></div></div><?php endforeach; ?></div></div></div>
</div>
<?= $this->endSection(); ?>
