<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
    .ws-hero-card {
        border: 1px solid var(--ui-border, var(--admin-line, #e7ebef));
        border-radius: var(--ui-radius-lg, 14px);
        background: var(--ui-card, #ffffff);
        box-shadow: var(--ui-shadow-sm, 0 2px 8px rgba(15, 23, 42, 0.04));
    }

    .ws-status-filter {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.3rem 0.7rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        border: 1px solid var(--ui-border, #dce5ec);
        background: var(--ui-card, #ffffff);
        color: var(--ui-muted, #5b6e7d);
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ws-status-filter:hover {
        border-color: var(--ui-primary, #2878c7);
        color: var(--ui-primary, #2878c7);
    }

    .ws-status-filter.is-active {
        background: var(--ui-primary, #2878c7);
        border-color: var(--ui-primary, #2878c7);
        color: #ffffff;
    }

    .ws-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .ws-status-dot--success { background-color: var(--ui-success, #10b981); }
    .ws-status-dot--warning { background-color: var(--ui-warning, #f59e0b); }
    .ws-status-dot--info { background-color: var(--ui-info, #3b82f6); }
    .ws-status-dot--secondary { background-color: #94a3b8; }

    .ws-status-filter.is-active .ws-status-dot {
        background-color: #ffffff;
    }

    .bento-grid-col {
        transition: transform 0.16s ease, opacity 0.16s ease;
    }

    .bento-grid-col.is-dragging {
        opacity: 0.45;
        transform: scale(0.98);
    }

    .bento-grid-col.is-drag-over .bento-module-card {
        border-color: var(--ui-primary, #2878c7);
        box-shadow: 0 0 0 2px color-mix(in srgb, var(--ui-primary, #2878c7) 22%, transparent), var(--ui-shadow, 0 8px 24px rgba(15, 23, 42, 0.08)) !important;
    }

    .bento-module-card {
        border: 1px solid var(--ui-border, var(--admin-line, #e7ebef));
        border-top-width: 3px;
        border-radius: var(--ui-radius, 10px);
        background: var(--ui-card, #ffffff);
        box-shadow: var(--ui-shadow-sm, 0 2px 6px rgba(15, 23, 42, 0.04));
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }

    .bento-module-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--ui-shadow-hover, 0 12px 26px rgba(15, 23, 42, 0.09)) !important;
    }

    .bento-module-card[data-tone="primary"] { border-top-color: var(--ui-primary, var(--bs-primary)); }
    .bento-module-card[data-tone="info"] { border-top-color: var(--ui-accent, var(--bs-info)); }
    .bento-module-card[data-tone="success"] { border-top-color: var(--ui-success, var(--bs-success)); }
    .bento-module-card[data-tone="warning"] { border-top-color: var(--ui-warning, var(--bs-warning)); }
    .bento-module-card[data-tone="danger"] { border-top-color: var(--ui-danger, var(--bs-danger)); }
    .bento-module-card[data-tone="secondary"] { border-top-color: var(--bs-secondary); }
    .bento-module-card[data-tone="dark"] { border-top-color: var(--bs-dark); }

    .bento-icon-tile {
        width: 42px;
        height: 42px;
        border-radius: var(--ui-radius-sm, 8px);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .bento-desc {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.55em;
        line-height: 1.45;
    }

    .ws-deploy-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.71rem;
        font-weight: 600;
        letter-spacing: 0.01em;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .ws-deploy-badge--operational {
        background-color: rgba(16, 185, 129, 0.11);
        color: #065f46;
        border-color: rgba(16, 185, 129, 0.28);
    }

    .ws-deploy-badge--partial {
        background-color: rgba(245, 158, 11, 0.12);
        color: #92400e;
        border-color: rgba(245, 158, 11, 0.32);
    }

    .ws-deploy-badge--in_development {
        background-color: rgba(59, 130, 246, 0.11);
        color: #1e40af;
        border-color: rgba(59, 130, 246, 0.28);
    }

    .ws-deploy-badge--not_deployed {
        background-color: rgba(148, 163, 184, 0.14);
        color: #475569;
        border-color: rgba(148, 163, 184, 0.32);
    }

    .bento-drag-handle {
        background: transparent;
        border: 0;
        padding: 0.25rem;
        border-radius: 6px;
        line-height: 1;
        color: var(--ui-muted, #788694);
        cursor: grab;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bento-drag-handle:hover {
        background-color: var(--ui-surface-subtle, #f4f7f9);
        color: var(--ui-ink, #202b36);
    }

    .bento-drag-handle:active {
        cursor: grabbing;
    }

    .bento-submenu-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 500;
        color: var(--ui-ink, #202b36);
        background-color: var(--ui-surface-subtle, #f4f7f9);
        border: 1px solid var(--ui-border, #e2e8f0);
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .bento-submenu-pill:hover {
        background-color: var(--ui-accent-soft, #e8f2fb);
        border-color: var(--ui-primary, #2878c7);
        color: var(--ui-primary, #2878c7);
    }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$firstName          = (string) ($firstName ?? 'User');
$moduleGroups       = is_array($moduleGroups ?? null) ? $moduleGroups : [];
$totalModules       = (int) ($totalModules ?? 0);
$hasExecutiveAccess = (bool) ($hasExecutiveAccess ?? false);
$statusSummary      = is_array($statusSummary ?? null) ? $statusSummary : [
    'operational'    => 0,
    'partial'        => 0,
    'in_development' => 0,
    'not_deployed'   => 0,
];
$roleName           = trim((string) ($user['role_name'] ?? 'Staff'));
$officeName         = trim((string) ($user['office_name'] ?? ''));
$userOrderKey       = (string) ($user['id'] ?? $user['userID'] ?? $user['username'] ?? 'guest');

$flatModules = [];
foreach ($moduleGroups as $group) {
    $categoryName = (string) ($group['category_name'] ?? 'Modules');
    $categoryId   = (int) ($group['category_id'] ?? 0);
    foreach ((array) ($group['modules'] ?? []) as $module) {
        $module['category_name'] = $categoryName;
        $module['category_id']   = $categoryId;
        $flatModules[]           = $module;
    }
}
?>

<div class="container-fluid p-0">
    <!-- Elegant Workspace Header & Controls -->
    <div class="card ws-hero-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="row align-items-center g-3">
                <div class="col-12 col-lg-6">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1"><?= esc($roleName !== '' ? $roleName : 'Staff'); ?></span>
                        <?php if ($officeName !== '') : ?>
                            <span class="badge bg-light text-secondary border fw-normal px-2 py-1">
                                <i data-feather="map-pin" class="align-text-bottom me-1" style="width:12px;height:12px;" aria-hidden="true"></i><?= esc($officeName); ?>
                            </span>
                        <?php endif; ?>
                        <span class="badge bg-light text-dark border fw-normal px-2 py-1">
                            <?= number_format($totalModules); ?> <?= $totalModules === 1 ? 'Module' : 'Modules'; ?>
                        </span>
                    </div>
                    <h1 class="h4 fw-bold mb-1">Welcome back, <?= esc($firstName); ?></h1>
                    <p class="text-muted small mb-0">
                        Select an authorized municipal module below or drag cards to arrange your workspace.
                    </p>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-lg-end gap-2">
                        <div class="input-group input-group-sm flex-grow-1" style="max-width: 280px;">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i data-feather="search" style="width:14px;height:14px;" aria-hidden="true"></i>
                            </span>
                            <input
                                type="search"
                                id="moduleSearchInput"
                                class="form-control border-start-0"
                                placeholder="Filter modules or sections…"
                                aria-label="Filter modules"
                            >
                        </div>
                        <?php if ($hasExecutiveAccess) : ?>
                            <a href="<?= esc(base_url('executive-dashboard'), 'attr'); ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 flex-shrink-0">
                                <i data-feather="bar-chart-2" style="width:14px;height:14px;" aria-hidden="true"></i>
                                <span>Executive Dashboard</span>
                            </a>
                        <?php endif; ?>
                        <?php if ($flatModules !== []) : ?>
                            <button type="button" id="resetLayoutBtn" class="btn btn-outline-secondary btn-sm d-none align-items-center justify-content-center gap-1 flex-shrink-0" title="Restore default card order">
                                <i data-feather="rotate-ccw" style="width:14px;height:14px;" aria-hidden="true"></i>
                                <span>Reset Order</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($flatModules !== []) : ?>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top" role="group" aria-label="Filter by deployment status">
                    <span class="small text-muted fw-semibold me-1">Deployment Status:</span>
                    <button type="button" class="ws-status-filter is-active" data-status-filter="all">
                        All <span>(<?= number_format($totalModules); ?>)</span>
                    </button>
                    <button type="button" class="ws-status-filter" data-status-filter="operational">
                        <span class="ws-status-dot ws-status-dot--success"></span>
                        Operational <span>(<?= (int) ($statusSummary['operational'] ?? 0); ?>)</span>
                    </button>
                    <button type="button" class="ws-status-filter" data-status-filter="partial">
                        <span class="ws-status-dot ws-status-dot--warning"></span>
                        Partial <span>(<?= (int) ($statusSummary['partial'] ?? 0); ?>)</span>
                    </button>
                    <button type="button" class="ws-status-filter" data-status-filter="in_development">
                        <span class="ws-status-dot ws-status-dot--info"></span>
                        In-Development <span>(<?= (int) ($statusSummary['in_development'] ?? 0); ?>)</span>
                    </button>
                    <button type="button" class="ws-status-filter" data-status-filter="not_deployed">
                        <span class="ws-status-dot ws-status-dot--secondary"></span>
                        Not Deployed <span>(<?= (int) ($statusSummary['not_deployed'] ?? 0); ?>)</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($flatModules !== []) : ?>
        <div id="bentoWorkspace" data-user-order-key="<?= esc($userOrderKey, 'attr'); ?>">
            <div class="d-flex align-items-center justify-content-between mb-3 px-1">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h6 text-uppercase text-secondary fw-bold mb-0">Authorized Modules</h2>
                    <span id="allModulesCountBadge" class="badge rounded-pill bg-secondary-subtle text-secondary">
                        <?= count($flatModules); ?>
                    </span>
                </div>
                <span class="small text-muted d-none d-sm-inline">Drag cards to reorder</span>
            </div>

            <div id="allModulesGrid" class="row g-3" data-module-grid>
                <?php foreach ($flatModules as $module) : ?>
                    <?php
                    $submenus = is_array($module['submenus'] ?? null) ? $module['submenus'] : [];
                    $status = is_array($module['status'] ?? null) ? $module['status'] : [
                        'code'   => 'operational',
                        'label'  => 'Operational',
                        'tone'   => 'success',
                        'detail' => 'Active',
                    ];
                    $statusCode = (string) ($status['code'] ?? 'operational');
                    $moduleKey = 'mod-' . ($module['id'] > 0 ? $module['id'] : $module['slug']);
                    $searchTokens = strtolower(trim(
                        $module['category_name'] . ' '
                        . $module['title'] . ' '
                        . $module['description'] . ' '
                        . ($status['label'] ?? '') . ' '
                        . implode(' ', array_column($submenus, 'title'))
                    ));
                    ?>
                    <div
                        class="col-12 col-sm-6 col-lg-4 col-xl-3 bento-grid-col"
                        draggable="true"
                        data-module-card
                        data-module-key="<?= esc($moduleKey, 'attr'); ?>"
                        data-module-status="<?= esc($statusCode, 'attr'); ?>"
                        data-search="<?= esc($searchTokens, 'attr'); ?>"
                    >
                        <div class="card h-100 bento-module-card" data-tone="<?= esc($module['tone'], 'attr'); ?>">
                            <div class="card-body p-3 d-flex flex-column">
                                <!-- Header Row: Icon + Title + Drag Handle -->
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <div class="bento-icon-tile bg-<?= esc($module['tone'], 'attr'); ?>-subtle text-<?= esc($module['tone'], 'attr'); ?>">
                                            <i data-feather="<?= esc($module['icon'], 'attr'); ?>" style="width:19px;height:19px;" aria-hidden="true"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="h6 fw-bold mb-0 text-truncate">
                                                <a href="<?= esc(base_url($module['url']), 'attr'); ?>" class="text-decoration-none text-reset">
                                                    <?= esc($module['title']); ?>
                                                </a>
                                            </h3>
                                            <span class="small text-muted d-block text-truncate"><?= esc($module['category_name']); ?></span>
                                        </div>
                                    </div>
                                    <span class="bento-drag-handle flex-shrink-0" title="Drag to reorder" aria-label="Drag to reorder <?= esc($module['title'], 'attr'); ?>">
                                        <i data-feather="move" style="width:14px;height:14px;" aria-hidden="true"></i>
                                    </span>
                                </div>

                                <!-- Deployment Status Pill -->
                                <div class="mb-2">
                                    <span class="ws-deploy-badge ws-deploy-badge--<?= esc($statusCode, 'attr'); ?>" title="<?= esc($status['detail'] ?? '', 'attr'); ?>">
                                        <span class="ws-status-dot ws-status-dot--<?= esc($status['tone'] ?? 'secondary', 'attr'); ?>"></span>
                                        <span><?= esc($status['label'] ?? 'Unknown'); ?></span>
                                    </span>
                                </div>

                                <!-- 2-line Clamped Description -->
                                <p class="text-muted small bento-desc mb-3">
                                    <?= esc($module['description']); ?>
                                </p>

                                <!-- Footer Bar: Sections Toggle + Open Link -->
                                <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                    <?php if ($submenus !== []) : ?>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary fw-semibold d-inline-flex align-items-center gap-1" data-sections-toggle aria-expanded="false">
                                            <span>Sections (<?= count($submenus); ?>)</span>
                                            <i data-feather="chevron-down" style="width:13px;height:13px;" aria-hidden="true"></i>
                                        </button>
                                    <?php else : ?>
                                        <span class="small text-muted">Direct module</span>
                                    <?php endif; ?>

                                    <a href="<?= esc(base_url($module['url']), 'attr'); ?>" class="small fw-semibold text-decoration-none text-<?= esc($module['tone'], 'attr'); ?> d-inline-flex align-items-center gap-1 flex-shrink-0">
                                        <span>Open</span>
                                        <i data-feather="arrow-right" style="width:13px;height:13px;" aria-hidden="true"></i>
                                    </a>
                                </div>

                                <?php if ($submenus !== []) : ?>
                                    <div class="d-none flex-wrap gap-1 mt-2 pt-2 border-top" data-sections-drawer>
                                        <?php foreach ($submenus as $sub) : ?>
                                            <a href="<?= esc(base_url($sub['url']), 'attr'); ?>" class="bento-submenu-pill">
                                                <span><?= esc($sub['title']); ?></span>
                                                <i data-feather="chevron-right" style="width:11px;height:11px;" aria-hidden="true"></i>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="moduleNoMatches" class="card border-0 shadow-sm d-none mt-3">
            <div class="card-body p-4 text-center text-muted">
                <i data-feather="search" class="mb-2" style="width:26px;height:26px;" aria-hidden="true"></i>
                <p class="mb-0 fw-semibold">No authorized modules match your filter.</p>
                <p class="small mb-0">Try a different keyword or status filter.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-5 text-center text-muted">
                <i data-feather="lock" class="mb-2" style="width:32px;height:32px;" aria-hidden="true"></i>
                <h2 class="h5 fw-semibold text-dark mb-1">No Modules Assigned</h2>
                <p class="small mb-0">Your role does not currently have any modules enabled in Menu Management. Contact your administrator to request access.</p>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const workspace = document.getElementById('bentoWorkspace');
    if (!workspace) return;

    const searchInput = document.getElementById('moduleSearchInput');
    const emptyNotice = document.getElementById('moduleNoMatches');
    const resetBtn = document.getElementById('resetLayoutBtn');
    const allGrid = document.getElementById('allModulesGrid');
    const allCountBadge = document.getElementById('allModulesCountBadge');
    const statusButtons = Array.from(document.querySelectorAll('[data-status-filter]'));

    const userKey = workspace.getAttribute('data-user-order-key') || 'default';
    const orderStorageKey = 'elgu_bento_flat_order_' + userKey;
    let activeStatus = 'all';

    const allCards = Array.from(allGrid.querySelectorAll('[data-module-card]'));
    const cardsByKey = {};
    const defaultAllOrder = allCards.map(function (el) {
        const key = el.getAttribute('data-module-key');
        cardsByKey[key] = el;
        return key;
    });

    function readJson(key, fallback) {
        try {
            const raw = window.localStorage.getItem(key);
            const parsed = raw ? JSON.parse(raw) : null;
            return parsed !== null ? parsed : fallback;
        } catch (e) {
            return fallback;
        }
    }

    function writeJson(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch (e) {}
    }

    function getSavedOrder() {
        const saved = readJson(orderStorageKey, []);
        return Array.isArray(saved) ? saved : [];
    }

    function saveGridOrder() {
        const keys = Array.from(allGrid.querySelectorAll('[data-module-card]')).map(function (el) {
            return el.getAttribute('data-module-key');
        });
        writeJson(orderStorageKey, keys);
    }

    function updateResetButton() {
        if (!resetBtn) return;
        const dirty = getSavedOrder().length > 0;
        resetBtn.classList.toggle('d-none', !dirty);
        resetBtn.classList.toggle('d-inline-flex', dirty);
    }

    function applyFilters() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const cards = Array.from(allGrid.querySelectorAll('[data-module-card]'));
        let visibleCount = 0;

        cards.forEach(function (card) {
            const haystack = card.getAttribute('data-search') || '';
            const status = card.getAttribute('data-module-status') || '';
            const matchesSearch = query === '' || haystack.indexOf(query) !== -1;
            const matchesStatus = activeStatus === 'all' || status === activeStatus;
            const visible = matchesSearch && matchesStatus;
            card.classList.toggle('d-none', !visible);
            if (visible) visibleCount++;
        });

        if (allCountBadge) allCountBadge.textContent = String(visibleCount);
        if (emptyNotice) emptyNotice.classList.toggle('d-none', visibleCount > 0);
    }

    function applyInitialState() {
        const savedOrder = getSavedOrder();
        const orderSource = savedOrder.length > 0 ? savedOrder : defaultAllOrder;

        orderSource.forEach(function (key) {
            const card = cardsByKey[key];
            if (card) allGrid.appendChild(card);
        });

        defaultAllOrder.forEach(function (key) {
            const card = cardsByKey[key];
            if (card && card.parentElement !== allGrid) {
                allGrid.appendChild(card);
            }
        });

        applyFilters();
        updateResetButton();
    }

    statusButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeStatus = btn.getAttribute('data-status-filter') || 'all';
            statusButtons.forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            applyFilters();
        });
    });

    workspace.addEventListener('click', function (e) {
        const secToggle = e.target.closest('[data-sections-toggle]');
        if (secToggle) {
            const card = secToggle.closest('[data-module-card]');
            const drawer = card ? card.querySelector('[data-sections-drawer]') : null;
            if (!drawer) return;
            const isHidden = drawer.classList.contains('d-none');
            drawer.classList.toggle('d-none', !isHidden);
            drawer.classList.toggle('d-flex', isHidden);
            secToggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        }
    });

    let draggedCard = null;

    function clearDragStates() {
        allGrid.querySelectorAll('.is-drag-over').forEach(function (el) {
            el.classList.remove('is-drag-over');
        });
    }

    allGrid.addEventListener('dragstart', function (e) {
        const card = e.target.closest('[data-module-card]');
        if (!card || !allGrid.contains(card)) return;
        draggedCard = card;
        card.classList.add('is-dragging');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', card.getAttribute('data-module-key') || '');
        }
    });

    allGrid.addEventListener('dragend', function () {
        if (draggedCard) draggedCard.classList.remove('is-dragging');
        clearDragStates();
        draggedCard = null;
    });

    allGrid.addEventListener('dragover', function (e) {
        if (!draggedCard) return;
        const targetCard = e.target.closest('[data-module-card]');
        if (!targetCard || targetCard === draggedCard || !allGrid.contains(targetCard)) return;
        e.preventDefault();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
        clearDragStates();
        targetCard.classList.add('is-drag-over');
    });

    allGrid.addEventListener('dragleave', function (e) {
        const targetCard = e.target.closest('[data-module-card]');
        if (targetCard) targetCard.classList.remove('is-drag-over');
    });

    allGrid.addEventListener('drop', function (e) {
        if (!draggedCard) return;
        const targetCard = e.target.closest('[data-module-card]');
        if (!targetCard || targetCard === draggedCard || !allGrid.contains(targetCard)) return;
        e.preventDefault();
        clearDragStates();

        const cards = Array.from(allGrid.querySelectorAll('[data-module-card]'));
        if (cards.indexOf(draggedCard) < cards.indexOf(targetCard)) {
            allGrid.insertBefore(draggedCard, targetCard.nextSibling);
        } else {
            allGrid.insertBefore(draggedCard, targetCard);
        }

        saveGridOrder();
        updateResetButton();
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            try {
                window.localStorage.removeItem(orderStorageKey);
            } catch (e) {}

            defaultAllOrder.forEach(function (key) {
                const card = cardsByKey[key];
                if (card) allGrid.appendChild(card);
            });

            applyFilters();
            updateResetButton();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    applyInitialState();
})();
</script>
<?= $this->endSection(); ?>
