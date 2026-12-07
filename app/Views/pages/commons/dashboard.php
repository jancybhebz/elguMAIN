<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
    .module-stack-card {
        border: 1px solid var(--admin-line, #e7ebef);
        border-left-width: 4px;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }

    .module-stack-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 0.5rem 1.25rem rgba(32, 43, 54, 0.08) !important;
    }

    .module-stack-card[data-tone="primary"] { border-left-color: var(--bs-primary); }
    .module-stack-card[data-tone="info"] { border-left-color: var(--bs-info); }
    .module-stack-card[data-tone="success"] { border-left-color: var(--bs-success); }
    .module-stack-card[data-tone="warning"] { border-left-color: var(--bs-warning); }
    .module-stack-card[data-tone="danger"] { border-left-color: var(--bs-danger); }
    .module-stack-card[data-tone="secondary"] { border-left-color: var(--bs-secondary); }
    .module-stack-card[data-tone="dark"] { border-left-color: var(--bs-dark); }

    .module-icon-tile {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .module-submenu-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.65rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 500;
        color: var(--admin-ink, #202b36);
        background-color: #f4f7f9;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .module-submenu-pill:hover {
        background-color: var(--admin-primary-soft, #e8f2fb);
        border-color: var(--admin-primary, #2878c7);
        color: var(--admin-primary, #2878c7);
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
?>

<div class="container-fluid p-0">
    <!-- Workspace Header & Module Search -->
    <div class="card border-0 shadow-sm mb-4">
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
                        <span class="badge bg-light text-dark border fw-normal px-2 py-1">
                            <?= number_format($totalModules); ?> <?= $totalModules === 1 ? 'Module' : 'Modules'; ?> Enabled
                        </span>
                    </div>
                    <h1 class="h3 fw-bold mb-1">Welcome, <?= esc($firstName); ?>!</h1>
                    <p class="text-muted mb-0">
                        Launch any authorized module below for <?= esc($SystemPreferences['application_name'] ?? 'Municipal Government of Paete'); ?>.
                        Access is managed by your Menu Management permissions.
                    </p>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="d-flex flex-column gap-2">
                        <?php if ($hasExecutiveAccess) : ?>
                            <div class="d-flex justify-content-lg-end">
                                <a href="<?= esc(base_url('executive-dashboard'), 'attr'); ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2">
                                    <i data-feather="bar-chart-2" style="width:15px;height:15px;" aria-hidden="true"></i>
                                    <span>Open Executive &amp; Operations Dashboard</span>
                                </a>
                            </div>
                        <?php endif; ?>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i data-feather="search" style="width:16px;height:16px;" aria-hidden="true"></i>
                            </span>
                            <input
                                type="search"
                                id="moduleSearchInput"
                                class="form-control border-start-0"
                                placeholder="Filter modules, descriptions, or submenus…"
                                aria-label="Filter modules"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($moduleGroups !== []) : ?>
        <div id="moduleGroupsContainer" class="d-flex flex-column gap-4">
            <?php foreach ($moduleGroups as $group) : ?>
                <section class="module-category-section" data-category-section>
                    <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 text-uppercase text-secondary fw-bold mb-0 letter-spacing-1">
                                <?= esc($group['category_name']); ?>
                            </h2>
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                                <?= count($group['modules']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($group['modules'] as $module) : ?>
                            <?php
                            $submenus = is_array($module['submenus'] ?? null) ? $module['submenus'] : [];
                            $searchTokens = strtolower(trim(
                                $group['category_name'] . ' '
                                . $module['title'] . ' '
                                . $module['description'] . ' '
                                . implode(' ', array_column($submenus, 'title'))
                            ));
                            ?>
                            <div class="card border-0 shadow-sm module-stack-card" data-tone="<?= esc($module['tone'], 'attr'); ?>" data-module-card data-search="<?= esc($searchTokens, 'attr'); ?>">
                                <div class="card-body p-3 p-md-4">
                                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                        <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
                                            <div class="module-icon-tile bg-<?= esc($module['tone'], 'attr'); ?>-subtle text-<?= esc($module['tone'], 'attr'); ?>">
                                                <i data-feather="<?= esc($module['icon'], 'attr'); ?>" style="width:24px;height:24px;" aria-hidden="true"></i>
                                            </div>

                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <h3 class="h5 fw-bold mb-0">
                                                        <a href="<?= esc(base_url($module['url']), 'attr'); ?>" class="text-decoration-none text-reset">
                                                            <?= esc($module['title']); ?>
                                                        </a>
                                                    </h3>
                                                    <?php if ($submenus !== []) : ?>
                                                        <span class="badge bg-light text-secondary border fw-normal">
                                                            <?= count($submenus); ?> <?= count($submenus) === 1 ? 'section' : 'sections'; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <p class="text-muted small mb-0">
                                                    <?= esc($module['description']); ?>
                                                </p>

                                                <?php if ($submenus !== []) : ?>
                                                    <div class="d-flex flex-wrap gap-2 mt-3">
                                                        <?php foreach ($submenus as $sub) : ?>
                                                            <a href="<?= esc(base_url($sub['url']), 'attr'); ?>" class="module-submenu-pill">
                                                                <span><?= esc($sub['title']); ?></span>
                                                                <i data-feather="chevron-right" style="width:12px;height:12px;" aria-hidden="true"></i>
                                                            </a>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-end flex-shrink-0">
                                            <a href="<?= esc(base_url($module['url']), 'attr'); ?>" class="btn btn-outline-<?= esc($module['tone'], 'attr'); ?> d-inline-flex align-items-center gap-2 px-3">
                                                <span>Open Module</span>
                                                <i data-feather="arrow-right" style="width:16px;height:16px;" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <div id="moduleNoMatches" class="card border-0 shadow-sm d-none mt-3">
            <div class="card-body p-4 text-center text-muted">
                <i data-feather="search" class="mb-2" style="width:28px;height:28px;" aria-hidden="true"></i>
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
    const searchInput = document.getElementById('moduleSearchInput');
    const container = document.getElementById('moduleGroupsContainer');
    const emptyNotice = document.getElementById('moduleNoMatches');
    if (!searchInput || !container) return;

    searchInput.addEventListener('input', function () {
        const query = searchInput.value.trim().toLowerCase();
        const sections = container.querySelectorAll('[data-category-section]');
        let visibleCards = 0;

        sections.forEach(function (section) {
            const cards = section.querySelectorAll('[data-module-card]');
            let sectionVisible = 0;

            cards.forEach(function (card) {
                const haystack = card.getAttribute('data-search') || '';
                const matched = query === '' || haystack.indexOf(query) !== -1;
                card.classList.toggle('d-none', !matched);
                if (matched) {
                    sectionVisible++;
                    visibleCards++;
                }
            });

            section.classList.toggle('d-none', sectionVisible === 0);
        });

        if (emptyNotice) {
            emptyNotice.classList.toggle('d-none', visibleCards > 0);
        }
    });
})();
</script>
<?= $this->endSection(); ?>
