<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$k                  = $metrics['kpis'];
$firstName          = (string) ($firstName ?? 'User');
$dashboardKpis      = is_array($dashboardKpis ?? null) ? $dashboardKpis : [];
$recentTransactions = is_array($recentTransactions ?? null) ? $recentTransactions : [];
$quickActions       = is_array($quickActions ?? null) ? $quickActions : [];
$defaultLocation    = (string) ($defaultLocation ?? 'Paete, Laguna');
$roleName           = trim((string) ($user['role_name'] ?? 'Staff'));
$officeName         = trim((string) ($user['office_name'] ?? ''));
?>

<!-- Welcome & Current Weather Card -->
<div class="card border-0 shadow-sm mb-3 overflow-hidden">
    <div class="card-body p-4">
        <div class="row align-items-center g-3">
            <div class="col-12 col-lg-7">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1"><?= esc($roleName !== '' ? $roleName : 'Staff'); ?></span>
                    <?php if ($officeName !== '') : ?>
                        <span class="badge bg-light text-secondary border fw-normal px-2 py-1">
                            <i data-feather="map-pin" class="align-text-bottom me-1" style="width:12px;height:12px;" aria-hidden="true"></i><?= esc($officeName); ?>
                        </span>
                    <?php endif; ?>
                    <span class="text-muted small"><?= esc(date('l, F j, Y')); ?></span>
                </div>
                <h1 class="h3 fw-bold mb-1">Welcome, <?= esc($firstName); ?>!</h1>
                <p class="text-muted mb-0">
                    Executive &amp; Operations overview for <?= esc($SystemPreferences['application_name'] ?? 'Municipal Government of Paete'); ?>.
                </p>
            </div>

            <div class="col-12 col-lg-5">
                <div class="border rounded-3 bg-light p-3" id="dashboardWeatherCard" data-weather-url="<?= esc(base_url('dashboard/weather'), 'attr'); ?>">
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <div class="rounded-circle bg-white border d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;" id="weatherIconWrap">
                                <i data-feather="cloud" class="text-primary" style="width:24px;height:24px;" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="d-flex align-items-baseline gap-2">
                                    <span class="h4 fw-bold mb-0" id="weatherTemp">--°C</span>
                                    <span class="small text-secondary text-truncate" id="weatherCondition">Loading weather…</span>
                                </div>
                                <div class="small text-muted text-truncate" id="weatherLocation">
                                    <i data-feather="navigation" class="align-text-bottom me-1" style="width:12px;height:12px;" aria-hidden="true"></i>
                                    <span><?= esc($defaultLocation); ?></span>
                                </div>
                                <div class="small text-muted mt-1" id="weatherMeta"></div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" id="weatherRefreshBtn" title="Update location weather" aria-label="Update location weather">
                            <i data-feather="refresh-cw" style="width:14px;height:14px;" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Executive & Operations Header & View Mode Switcher -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h4 mb-1 fw-semibold">Executive &amp; Operations Dashboard</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Home</a></li><li class="breadcrumb-item active"><?= esc(ucfirst($mode)); ?> View</li></ol></nav>
    </div>
    <div class="btn-group btn-group-sm flex-wrap">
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
        <div class="col-md-2"><label class="form-label form-label-sm mb-1">Priority</label><select class="form-select form-select-sm" name="priority"><option value="">All</option><option value="low" <?= ($filters['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Low</option><option value="normal" <?= ($filters['priority'] ?? '') === 'normal' ? 'selected' : ''; ?>>Normal</option><option value="high" <?= ($filters['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option><option value="urgent" <?= ($filters['priority'] ?? '') === 'urgent' ? 'selected' : ''; ?>>Urgent</option></select></div>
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

<!-- Role-Aware Module KPI Cards -->
<?php if ($dashboardKpis !== []) : ?>
    <div class="row g-3 mb-3">
        <?php foreach ($dashboardKpis as $kpi) : ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="<?= esc(base_url($kpi['url']), 'attr'); ?>" class="text-decoration-none text-reset">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div>
                                    <div class="small text-secondary fw-semibold mb-1"><?= esc($kpi['title']); ?></div>
                                    <div class="h4 fw-bold mb-1"><?= esc($kpi['value']); ?></div>
                                    <div class="small text-muted"><?= esc($kpi['subtitle']); ?></div>
                                </div>
                                <div class="rounded-2 bg-<?= esc($kpi['tone'], 'attr'); ?>-subtle text-<?= esc($kpi['tone'], 'attr'); ?> p-2">
                                    <i data-feather="<?= esc($kpi['icon'], 'attr'); ?>" style="width:20px;height:20px;" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Analytics & Operational Feeds -->
<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Department Workload</div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr><th>Department</th><th class="text-end">Total</th><th class="text-end">Overdue</th></tr></thead><tbody><?php foreach ($metrics['department_workload'] as $dw) : ?><tr><td><?= esc($dw['office_name'] ?? 'Unassigned'); ?></td><td class="text-end"><?= (int) $dw['total_cnt']; ?></td><td class="text-end text-danger"><?= (int) $dw['overdue_cnt']; ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Transactions by Status &amp; Service</div><div class="card-body"><div class="row"><div class="col-6"><h6 class="small fw-bold">By Status</h6><ul class="list-unstyled small mb-0"><?php foreach ($metrics['by_status'] as $bs) : ?><li><?= esc(ucwords(str_replace('_', ' ', (string) $bs['status']))); ?>: <strong><?= (int) $bs['cnt']; ?></strong></li><?php endforeach; ?></ul></div><div class="col-6"><h6 class="small fw-bold">By Service</h6><ul class="list-unstyled small mb-0"><?php foreach ($metrics['by_service'] as $bsv) : ?><li><?= esc($bsv['label']); ?>: <strong><?= (int) $bsv['cnt']; ?></strong></li><?php endforeach; ?></ul></div></div></div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Upcoming Deadlines</div><div class="list-group list-group-flush small"><?php foreach ($metrics['upcoming_deadlines'] as $ud) : ?><a href="<?= base_url('transaction-documents/transactions/' . (int) $ud['id']); ?>" class="list-group-item list-group-item-action"><strong><?= esc($ud['transaction_number']); ?></strong> — <?= esc($ud['subject']); ?><div class="text-muted">Due: <?= esc($ud['due_at']); ?></div></a><?php endforeach; ?></div></div></div>
    <div class="col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Recent Announcements</div><div class="list-group list-group-flush small"><?php foreach ($metrics['recent_announcements'] as $ra) : ?><div class="list-group-item"><strong><?= esc($ra['title']); ?></strong><div class="text-muted"><?= esc($ra['category']); ?> &bull; <?= esc($ra['publish_at'] ?? $ra['created_at']); ?></div></div><?php endforeach; ?></div></div></div>
    <div class="col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Recent System Activities</div><div class="list-group list-group-flush small"><?php foreach ($metrics['recent_activities'] as $act) : ?><div class="list-group-item"><strong><?= esc($act['fullname'] ?? 'System'); ?></strong>: <?= esc($act['action']); ?><div class="text-muted"><?= esc($act['created_at']); ?></div></div><?php endforeach; ?></div></div></div>
</div>

<!-- Operational Widgets: Recent Transactions, Quick Actions & Account Info -->
<div class="row g-3">
    <?php if ($recentTransactions !== []) : ?>
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <h3 class="h5 mb-0 fw-semibold">Recent Transactions</h3>
                    <a href="<?= esc(base_url('transaction-documents'), 'attr'); ?>" class="btn btn-sm btn-outline-primary">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Transaction No.</th>
                                <th>Subject</th>
                                <th>Citizen</th>
                                <th>Status</th>
                                <th>SLA Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $row) : ?>
                                <?php
                                $statusRaw = (string) ($row['status'] ?? 'pending');
                                $badgeTone = match ($statusRaw) {
                                    'completed' => 'success',
                                    'rejected' => 'danger',
                                    'in_review', 'in_progress' => 'primary',
                                    default => 'secondary',
                                };
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= esc(base_url('transaction-documents/transactions/' . (int) ($row['id'] ?? 0)), 'attr'); ?>" class="fw-semibold text-decoration-none">
                                            <?= esc($row['transaction_number'] ?? ''); ?>
                                        </a>
                                    </td>
                                    <td class="text-truncate" style="max-width:240px;"><?= esc($row['subject'] ?? ''); ?></td>
                                    <td><?= esc($row['citizen_name'] ?? ''); ?></td>
                                    <td>
                                        <span class="badge bg-<?= esc($badgeTone, 'attr'); ?>-subtle text-<?= esc($badgeTone, 'attr'); ?>">
                                            <?= esc(ucwords(str_replace('_', ' ', $statusRaw))); ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?= esc($row['due_at'] ?? '—'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-12 <?= $recentTransactions !== [] ? 'col-xl-4' : ''; ?>">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h5 mb-0 fw-semibold">Quick Actions</h3>
            </div>
            <div class="card-body">
                <?php if ($quickActions !== []) : ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($quickActions as $action) : ?>
                            <a href="<?= esc(base_url($action['url']), 'attr'); ?>" class="btn btn-outline-secondary text-start d-flex align-items-center justify-content-between">
                                <span>
                                    <i data-feather="<?= esc($action['icon'], 'attr'); ?>" class="me-2 align-text-bottom" style="width:16px;height:16px;" aria-hidden="true"></i>
                                    <?= esc($action['label']); ?>
                                </span>
                                <i data-feather="chevron-right" style="width:16px;height:16px;" aria-hidden="true"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="text-muted small mb-0">Use the sidebar navigation to open your assigned modules.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h5 mb-0 fw-semibold">Account &amp; Office</h3>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-4 text-muted">Name</dt>
                    <dd class="col-8 fw-semibold"><?= esc($user['fullname'] ?? 'User'); ?></dd>
                    <dt class="col-4 text-muted">Username</dt>
                    <dd class="col-8"><?= esc($user['username'] ?? '—'); ?></dd>
                    <dt class="col-4 text-muted">Role</dt>
                    <dd class="col-8"><?= esc($roleName !== '' ? $roleName : '—'); ?></dd>
                    <dt class="col-4 text-muted mb-0">Office</dt>
                    <dd class="col-8 mb-0"><?= esc($officeName !== '' ? $officeName : 'Not assigned'); ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const card = document.getElementById('dashboardWeatherCard');
    if (!card) return;

    const weatherUrl = card.getAttribute('data-weather-url');
    const tempEl = document.getElementById('weatherTemp');
    const condEl = document.getElementById('weatherCondition');
    const locEl = document.getElementById('weatherLocation');
    const metaEl = document.getElementById('weatherMeta');
    const iconWrap = document.getElementById('weatherIconWrap');
    const refreshBtn = document.getElementById('weatherRefreshBtn');

    function renderWeather(data) {
        if (!data || !data.available) {
            tempEl.textContent = '--°C';
            condEl.textContent = (data && data.condition) ? data.condition : 'Weather unavailable';
            if (metaEl) metaEl.textContent = '';
            return;
        }

        tempEl.textContent = data.temperature + (data.unit || '°C');
        condEl.textContent = data.condition || '';

        if (locEl) {
            const label = data.locationLabel || 'Paete, Laguna';
            locEl.innerHTML = '<i data-feather="navigation" class="align-text-bottom me-1" style="width:12px;height:12px;" aria-hidden="true"></i><span></span>';
            locEl.querySelector('span').textContent = label;
        }

        if (metaEl) {
            const parts = [];
            if (data.humidity !== null && data.humidity !== undefined) parts.push('Humidity ' + data.humidity + '%');
            if (data.windSpeed !== null && data.windSpeed !== undefined) parts.push('Wind ' + data.windSpeed + ' km/h');
            metaEl.textContent = parts.join(' · ');
        }

        if (iconWrap && data.icon) {
            iconWrap.innerHTML = '<i data-feather="' + data.icon.replace(/[^a-z0-9-]/gi, '') + '" class="text-primary" style="width:24px;height:24px;" aria-hidden="true"></i>';
        }

        if (window.feather) {
            window.feather.replace();
        }
    }

    function fetchWeather(lat, lon) {
        let url = weatherUrl;
        if (typeof lat === 'number' && typeof lon === 'number') {
            url += '?lat=' + encodeURIComponent(lat.toFixed(4)) + '&lon=' + encodeURIComponent(lon.toFixed(4));
        }

        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(renderWeather)
            .catch(function () { renderWeather(null); });
    }

    function loadWithGeolocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    fetchWeather(pos.coords.latitude, pos.coords.longitude);
                },
                function () {
                    fetchWeather();
                },
                { timeout: 5000, maximumAge: 300000 }
            );
        } else {
            fetchWeather();
        }
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', loadWithGeolocation);
    }

    loadWithGeolocation();
})();
</script>
<?= $this->endSection(); ?>
