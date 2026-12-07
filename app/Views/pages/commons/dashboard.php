<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
    .bento-grid-col {
        transition: transform 0.15s ease, opacity 0.15s ease;
    }

    .bento-grid-col.is-dragging {
        opacity: 0.45;
        transform: scale(0.98);
    }

    .bento-grid-col.is-drag-over .bento-module-card {
        border-color: var(--admin-primary, #2878c7);
        box-shadow: 0 0 0 2px rgba(40, 120, 199, 0.22), 0 0.5rem 1rem rgba(32, 43, 54, 0.08) !important;
    }

    .bento-module-card {
        border: 1px solid var(--admin-line, #e7ebef);
        border-top-width: 3px;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }

    .bento-module-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 0.45rem 1.1rem rgba(32, 43, 54, 0.08) !important;
    }

    .bento-module-card.is-pinned {
        border-color: rgba(40, 120, 199, 0.35);
    }

    .bento-module-card[data-tone="primary"] { border-top-color: var(--bs-primary); }
    .bento-module-card[data-tone="info"] { border-top-color: var(--bs-info); }
    .bento-module-card[data-tone="success"] { border-top-color: var(--bs-success); }
    .bento-module-card[data-tone="warning"] { border-top-color: var(--bs-warning); }
    .bento-module-card[data-tone="danger"] { border-top-color: var(--bs-danger); }
    .bento-module-card[data-tone="secondary"] { border-top-color: var(--bs-secondary); }
    .bento-module-card[data-tone="dark"] { border-top-color: var(--bs-dark); }

    .bento-icon-tile {
        width: 40px;
        height: 40px;
        border-radius: 10px;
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
        min-height: 2.5em;
    }

    .bento-card-action {
        background: transparent;
        border: 0;
        padding: 0.25rem;
        border-radius: 6px;
        line-height: 1;
        color: var(--admin-muted, #788694);
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bento-card-action:hover {
        background-color: #f4f7f9;
        color: var(--admin-ink, #202b36);
    }

    .bento-pin-btn.is-active {
        color: #f59e0b;
    }

    .bento-pin-btn.is-active:hover {
        color: #d97706;
    }

    .bento-drag-handle {
        cursor: grab;
    }

    .bento-drag-handle:active {
        cursor: grabbing;
    }

    .bento-submenu-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 500;
        color: var(--admin-ink, #202b36);
        background-color: #f4f7f9;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .bento-submenu-pill:hover {
        background-color: var(--admin-primary-soft, #e8f2fb);
        border-color: var(--admin-primary, #2878c7);
        color: var(--admin-primary, #2878c7);
    }

    .pinned-dock-empty {
        border: 1px dashed #cbd5e1;
        background-color: rgba(255, 255, 255, 0.7);
    }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$firstName          = (string) ($firstName ?? 'User');
$moduleGroups       = is_array($moduleGroups ?? null) ? $moduleGroups : [];
$totalModules       = (int) ($totalModules ?? 0);
$hasExecutiveAccess = (bool) ($hasExecutiveAccess ?? false);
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
    <!-- Slim Workspace Toolbar -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="row align-items-center g-3">
                <div class="col-12 col-lg-6">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1"><?= esc($roleName !== '' ? $roleName : 'Staff'); ?></span>
                        <?php if ($officeName !== '') : ?>
                            <span class="badge bg-light text-secondary border fw-normal px-2 py-1">
                                <i data-feather="map-pin" class="align-text-bottom me-1" style="width:12px;height:12px;" aria-hidden="true"></i><?= esc($officeName); ?>
                            </span>
                        <?php endif; ?>
                        <span class="badge bg-light text-dark border fw-normal px-2 py-1">
                            <?= number_format($totalModules); ?> <?= $totalModules === 1 ? 'Module' : 'Modules'; ?> Enabled
                        </span>
                    </div>
                    <h1 class="h4 fw-bold mb-1">Welcome, <?= esc($firstName); ?>!</h1>
                    <p class="text-muted small mb-0">
                        Pin favorite modules to your Quick Launch dock or drag Bento cards to reorder.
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
                            <button type="button" id="resetLayoutBtn" class="btn btn-outline-secondary btn-sm d-none align-items-center justify-content-center gap-1 flex-shrink-0" title="Restore default pins and card order">
                                <i data-feather="rotate-ccw" style="width:14px;height:14px;" aria-hidden="true"></i>
                                <span>Reset Layout</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($flatModules !== []) : ?>
        <div id="bentoWorkspace" class="d-flex flex-column gap-4" data-user-order-key="<?= esc($userOrderKey, 'attr'); ?>">
            <!-- Pinned Quick Launch Dock -->
            <section id="pinnedDockSection">
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="h6 text-uppercase text-primary fw-bold mb-0">Pinned Quick Launch</h2>
                        <span id="pinnedCountBadge" class="badge rounded-pill bg-primary-subtle text-primary">0</span>
                    </div>
                    <span class="small text-muted d-none d-sm-inline">Click ★ on any card to pin or unpin</span>
                </div>

                <div id="pinnedDockEmpty" class="rounded-3 p-3 text-center text-muted small pinned-dock-empty">
                    <i data-feather="star" class="me-1 align-text-bottom" style="width:14px;height:14px;" aria-hidden="true"></i>
                    No pinned modules yet. Click the star icon on any module card below to pin it here for quick access.
                </div>

                <div id="pinnedDockGrid" class="row g-3 d-none" data-module-grid data-grid-id="pinned"></div>
            </section>

            <!-- Unified Compact Bento Grid -->
            <section id="allModulesSection">
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="h6 text-uppercase text-secondary fw-bold mb-0">All Authorized Modules</h2>
                        <span id="allModulesCountBadge" class="badge rounded-pill bg-secondary-subtle text-secondary">
                            <?= count($flatModules); ?>
                        </span>
                    </div>
                    <span class="small text-muted d-none d-sm-inline">Drag cards to reorder</span>
                </div>

                <div id="allModulesGrid" class="row g-3" data-module-grid data-grid-id="all">
                    <?php foreach ($flatModules as $module) : ?>
                        <?php
                        $submenus = is_array($module['submenus'] ?? null) ? $module['submenus'] : [];
                        $moduleKey = 'mod-' . ($module['id'] > 0 ? $module['id'] : $module['slug']);
                        $searchTokens = strtolower(trim(
                            $module['category_name'] . ' '
                            . $module['title'] . ' '
                            . $module['description'] . ' '
                            . implode(' ', array_column($submenus, 'title'))
                        ));
                        ?>
                        <div
                            class="col-12 col-sm-6 col-lg-4 col-xl-3 bento-grid-col"
                            draggable="true"
                            data-module-card
                            data-module-key="<?= esc($moduleKey, 'attr'); ?>"
                            data-search="<?= esc($searchTokens, 'attr'); ?>"
                        >
                            <div class="card border-0 shadow-sm h-100 bento-module-card" data-tone="<?= esc($module['tone'], 'attr'); ?>">
                                <div class="card-body p-3 d-flex flex-column">
                                    <!-- Top Row: Icon + Title + Pin + Drag -->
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
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" class="bento-card-action bento-pin-btn" data-pin-toggle aria-pressed="false" title="Pin to Quick Launch" aria-label="Pin <?= esc($module['title'], 'attr'); ?> to Quick Launch">
                                                <i data-feather="star" style="width:15px;height:15px;" aria-hidden="true"></i>
                                            </button>
                                            <span class="bento-card-action bento-drag-handle" title="Drag to reorder" aria-label="Drag to reorder <?= esc($module['title'], 'attr'); ?>">
                                                <i data-feather="move" style="width:14px;height:14px;" aria-hidden="true"></i>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- 2-line Clamped Description -->
                                    <p class="text-muted small bento-desc mb-3">
                                        <?= esc($module['description']); ?>
                                    </p>

                                    <!-- Bottom Bar: Sections Toggle + Open Link -->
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
            </section>
        </div>

        <div id="moduleNoMatches" class="card border-0 shadow-sm d-none mt-3">
            <div class="card-body p-4 text-center text-muted">
                <i data-feather="search" class="mb-2" style="width:26px;height:26px;" aria-hidden="true"></i>
                <p class="mb-0 fw-semibold">No authorized modules match your filter.</p>
                <p class="small mb-0">Try a different keyword or clear the search box.</p>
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
    const pinnedGrid = document.getElementById('pinnedDockGrid');
    const pinnedEmpty = document.getElementById('pinnedDockEmpty');
    const pinnedCountBadge = document.getElementById('pinnedCountBadge');
    const pinnedSection = document.getElementById('pinnedDockSection');
    const allGrid = document.getElementById('allModulesGrid');
    const allSection = document.getElementById('allModulesSection');
    const allCountBadge = document.getElementById('allModulesCountBadge');

    const userKey = workspace.getAttribute('data-user-order-key') || 'default';
    const orderStorageKey = 'elgu_bento_flat_order_' + userKey;
    const pinnedStorageKey = 'elgu_bento_flat_pinned_' + userKey;

    const grids = [pinnedGrid, allGrid];
    const allCards = Array.from(workspace.querySelectorAll('[data-module-card]'));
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

    function getPinnedKeys() {
        const saved = readJson(pinnedStorageKey, []);
        return Array.isArray(saved) ? saved : [];
    }

    function setPinnedKeys(keys) {
        writeJson(pinnedStorageKey, keys);
    }

    function getSavedAllOrder() {
        const saved = readJson(orderStorageKey, []);
        return Array.isArray(saved) ? saved : [];
    }

    function saveGridOrder(grid) {
        const keys = Array.from(grid.querySelectorAll('[data-module-card]')).map(function (el) {
            return el.getAttribute('data-module-key');
        });
        if (grid === pinnedGrid) {
            setPinnedKeys(keys);
        } else {
            writeJson(orderStorageKey, keys);
        }
    }

    function updateResetButton() {
        if (!resetBtn) return;
        const dirty = getPinnedKeys().length > 0 || getSavedAllOrder().length > 0;
        resetBtn.classList.toggle('d-none', !dirty);
        resetBtn.classList.toggle('d-inline-flex', dirty);
    }

    function syncPinVisuals(card, isPinned) {
        const innerCard = card.querySelector('.bento-module-card');
        const pinBtn = card.querySelector('[data-pin-toggle]');
        if (innerCard) innerCard.classList.toggle('is-pinned', isPinned);
        if (pinBtn) {
            pinBtn.classList.toggle('is-active', isPinned);
            pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
            pinBtn.setAttribute('title', isPinned ? 'Unpin from Quick Launch' : 'Pin to Quick Launch');
        }
    }

    function syncSectionVisibility() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let totalVisible = 0;

        const pinnedCards = Array.from(pinnedGrid.querySelectorAll('[data-module-card]'));
        let pinnedVisible = 0;
        pinnedCards.forEach(function (card) {
            const haystack = card.getAttribute('data-search') || '';
            const matched = query === '' || haystack.indexOf(query) !== -1;
            card.classList.toggle('d-none', !matched);
            if (matched) {
                pinnedVisible++;
                totalVisible++;
            }
        });

        pinnedCountBadge.textContent = String(pinnedCards.length);
        pinnedGrid.classList.toggle('d-none', pinnedVisible === 0);
        pinnedEmpty.classList.toggle('d-none', pinnedCards.length > 0 || query !== '');
        if (pinnedSection) {
            pinnedSection.classList.toggle('d-none', query !== '' && pinnedVisible === 0);
        }

        const unpinnedCards = Array.from(allGrid.querySelectorAll('[data-module-card]'));
        let allVisible = 0;
        unpinnedCards.forEach(function (card) {
            const haystack = card.getAttribute('data-search') || '';
            const matched = query === '' || haystack.indexOf(query) !== -1;
            card.classList.toggle('d-none', !matched);
            if (matched) {
                allVisible++;
                totalVisible++;
            }
        });

        if (allCountBadge) allCountBadge.textContent = String(unpinnedCards.length);
        if (allSection) {
            allSection.classList.toggle('d-none', unpinnedCards.length === 0 || (query !== '' && allVisible === 0));
        }

        if (emptyNotice) {
            emptyNotice.classList.toggle('d-none', totalVisible > 0);
        }
    }

    function applyInitialState() {
        const pinnedKeys = getPinnedKeys();
        const savedOrder = getSavedAllOrder();

        pinnedKeys.forEach(function (key) {
            const card = cardsByKey[key];
            if (card) {
                pinnedGrid.appendChild(card);
                syncPinVisuals(card, true);
            }
        });

        const orderSource = savedOrder.length > 0 ? savedOrder : defaultAllOrder;
        orderSource.forEach(function (key) {
            const card = cardsByKey[key];
            if (card && pinnedKeys.indexOf(key) === -1) {
                allGrid.appendChild(card);
                syncPinVisuals(card, false);
            }
        });

        defaultAllOrder.forEach(function (key) {
            const card = cardsByKey[key];
            if (card && pinnedKeys.indexOf(key) === -1 && card.parentElement !== allGrid) {
                allGrid.appendChild(card);
                syncPinVisuals(card, false);
            }
        });

        syncSectionVisibility();
        updateResetButton();
    }

    // Pin / Unpin & Sections Toggle
    workspace.addEventListener('click', function (e) {
        const pinBtn = e.target.closest('[data-pin-toggle]');
        if (pinBtn) {
            const card = pinBtn.closest('[data-module-card]');
            if (!card) return;
            const key = card.getAttribute('data-module-key');
            const pinnedKeys = getPinnedKeys();
            const idx = pinnedKeys.indexOf(key);

            if (idx === -1) {
                pinnedKeys.push(key);
                setPinnedKeys(pinnedKeys);
                pinnedGrid.appendChild(card);
                syncPinVisuals(card, true);
            } else {
                pinnedKeys.splice(idx, 1);
                setPinnedKeys(pinnedKeys);
                allGrid.appendChild(card);
                syncPinVisuals(card, false);
            }

            syncSectionVisibility();
            updateResetButton();
            return;
        }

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

    // Drag and Drop Reordering within Pinned Dock or All Modules Grid
    let draggedCard = null;
    let sourceGrid = null;

    function clearDragStates() {
        workspace.querySelectorAll('.is-drag-over').forEach(function (el) {
            el.classList.remove('is-drag-over');
        });
    }

    grids.forEach(function (grid) {
        grid.addEventListener('dragstart', function (e) {
            const card = e.target.closest('[data-module-card]');
            if (!card || !grid.contains(card)) return;
            draggedCard = card;
            sourceGrid = grid;
            card.classList.add('is-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', card.getAttribute('data-module-key') || '');
            }
        });

        grid.addEventListener('dragend', function () {
            if (draggedCard) draggedCard.classList.remove('is-dragging');
            clearDragStates();
            draggedCard = null;
            sourceGrid = null;
        });

        grid.addEventListener('dragover', function (e) {
            if (!draggedCard || sourceGrid !== grid) return;
            const targetCard = e.target.closest('[data-module-card]');
            if (!targetCard || targetCard === draggedCard || !grid.contains(targetCard)) return;
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            clearDragStates();
            targetCard.classList.add('is-drag-over');
        });

        grid.addEventListener('dragleave', function (e) {
            const targetCard = e.target.closest('[data-module-card]');
            if (targetCard) targetCard.classList.remove('is-drag-over');
        });

        grid.addEventListener('drop', function (e) {
            if (!draggedCard || sourceGrid !== grid) return;
            const targetCard = e.target.closest('[data-module-card]');
            if (!targetCard || targetCard === draggedCard || !grid.contains(targetCard)) return;
            e.preventDefault();
            clearDragStates();

            const cards = Array.from(grid.querySelectorAll('[data-module-card]'));
            if (cards.indexOf(draggedCard) < cards.indexOf(targetCard)) {
                grid.insertBefore(draggedCard, targetCard.nextSibling);
            } else {
                grid.insertBefore(draggedCard, targetCard);
            }

            saveGridOrder(grid);
            updateResetButton();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            try {
                window.localStorage.removeItem(orderStorageKey);
                window.localStorage.removeItem(pinnedStorageKey);
            } catch (e) {}

            defaultAllOrder.forEach(function (key) {
                const card = cardsByKey[key];
                if (card) {
                    allGrid.appendChild(card);
                    syncPinVisuals(card, false);
                }
            });

            syncSectionVisibility();
            updateResetButton();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', syncSectionVisibility);
    }

    applyInitialState();
})();
</script>
<?= $this->endSection(); ?>
