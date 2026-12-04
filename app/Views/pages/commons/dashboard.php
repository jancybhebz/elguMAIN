<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$firstName          = (string) ($firstName ?? 'User');
$dashboardKpis      = is_array($dashboardKpis ?? null) ? $dashboardKpis : [];
$recentTransactions = is_array($recentTransactions ?? null) ? $recentTransactions : [];
$quickActions       = is_array($quickActions ?? null) ? $quickActions : [];
$defaultLocation    = (string) ($defaultLocation ?? 'Paete, Laguna');
$roleName           = trim((string) ($user['role_name'] ?? 'Staff'));
$officeName         = trim((string) ($user['office_name'] ?? ''));
?>

<div class="container-fluid p-0">
    <!-- Welcome & Current Weather Card -->
    <div class="card border-0 shadow-sm mb-4 overflow-hidden">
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
                        Here is your operational overview for <?= esc($SystemPreferences['application_name'] ?? 'Municipal Government of Paete'); ?>.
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

    <!-- Role-Aware Module KPI Cards -->
    <?php if ($dashboardKpis !== []) : ?>
        <div class="row g-3 mb-4">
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

    <!-- Operational Widgets -->
    <div class="row g-3">
        <?php if ($recentTransactions !== []) : ?>
            <div class="col-12 col-xl-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                        <h2 class="h5 mb-0 fw-semibold">Recent Transactions</h2>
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
                    <h2 class="h5 mb-0 fw-semibold">Quick Actions</h2>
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
                    <h2 class="h5 mb-0 fw-semibold">Account &amp; Office</h2>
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
