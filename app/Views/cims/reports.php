<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$totals = $report['totals'] ?? [];
$statCards = [
    ['Active citizens', $totals['citizens'] ?? 0, 'users'],
    ['Verified citizens', $totals['verified'] ?? 0, 'check-circle'],
    ['Unverified citizens', $totals['unverified'] ?? 0, 'alert-circle'],
    ['Active households', $totals['households'] ?? 0, 'home'],
];
?>
<style <?= csp_style_nonce() ?>>
    @media print {
        .admin-sidebar, .admin-topbar, .admin-footer, .app-header__actions, .app-filter-bar { display: none !important; }
        main, .content-wrapper { margin: 0 !important; padding: 0 !important; }
    }
</style>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Analytics</div>
            <h1 class="app-header__title">Demographic &amp; Classification Reports</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/reports/export' . ($selectedBarangayId ? '?barangay_id=' . (int) $selectedBarangayId : '')); ?>">
                <i data-feather="download" aria-hidden="true"></i><span>Export CSV</span>
            </a>
            <button class="btn btn-primary" type="button" id="printCimsReport">
                <i data-feather="printer" aria-hidden="true"></i><span>Print report</span>
            </button>
        </div>
    </header>

    <form method="get" action="<?= base_url('cims/reports'); ?>" class="app-filter-bar">
        <select name="barangay_id" class="form-select" style="max-width:260px" aria-label="Filter by barangay">
            <option value="">All barangays</option>
            <?php foreach ($barangays as $barangay) : ?>
                <option value="<?= (int) $barangay['id']; ?>" <?= (int) $selectedBarangayId === (int) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary" type="submit">Apply filter</button>
        <?php if ($selectedBarangayId) : ?>
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/reports'); ?>">Reset</a>
        <?php endif; ?>
    </form>

    <div class="row g-3">
        <?php foreach ($statCards as [$label, $value, $icon]) : ?>
            <div class="col-6 col-xl-3">
                <div class="app-stat-card">
                    <div class="app-stat-card__top">
                        <span class="app-stat-card__label"><?= esc($label); ?></span>
                        <span class="app-stat-card__icon"><i data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i></span>
                    </div>
                    <div class="app-stat-card__value"><?= number_format((int) $value); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <?php
        $sections = [
            'Population by Barangay' => $report['by_barangay'] ?? [],
            'Age Brackets' => $report['age_brackets'] ?? [],
            'Sex' => $report['by_sex'] ?? [],
            'Civil Status' => $report['by_civil_status'] ?? [],
            'Residency Status' => $report['by_residency'] ?? [],
            'Verification Status' => $report['by_verification'] ?? [],
        ];
        ?>
        <?php foreach ($sections as $sectionTitle => $rows) : ?>
            <div class="col-12 col-lg-6 col-xl-4">
                <section class="app-card h-100">
                    <div class="app-card__header"><h2 class="app-card__title"><?= esc($sectionTitle); ?></h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead><tr><th>Category</th><th class="text-end">Count</th></tr></thead>
                            <tbody>
                                <?php if ($rows === []) : ?>
                                    <tr><td colspan="2" class="text-secondary">No data recorded.</td></tr>
                                <?php else : ?>
                                    <?php foreach ($rows as $label => $count) : ?>
                                        <tr><td><?= esc($label); ?></td><td class="text-end fw-semibold"><?= number_format((int) $count); ?></td></tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>

        <div class="col-12">
            <section class="app-card">
                <div class="app-card__header"><h2 class="app-card__title">Citizen Classifications</h2></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead><tr><th>Group</th><th>Classification</th><th class="text-end">Citizens</th></tr></thead>
                        <tbody>
                            <?php if (($report['classifications'] ?? []) === []) : ?>
                                <tr><td colspan="3" class="text-secondary">No citizen classifications assigned.</td></tr>
                            <?php else : ?>
                                <?php foreach ($report['classifications'] as $item) : ?>
                                    <tr>
                                        <td><?= esc($item['group_name']); ?></td>
                                        <td><?= esc($item['classification_name']); ?></td>
                                        <td class="text-end fw-semibold"><?= number_format((int) $item['total']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
document.getElementById('printCimsReport')?.addEventListener('click', function () { window.print(); });
</script>
<?= $this->endSection(); ?>
