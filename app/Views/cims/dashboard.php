<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$citizenStats = $stats['citizens'] ?? [];
$residency = array_column($stats['residency'] ?? [], 'total', 'residency_status');
?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><div class="text-uppercase small text-secondary">Citizens Information Management System</div><h1 class="h3 mb-0">Dashboard</h1></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="<?= base_url('cims/households'); ?>">Households</a><a class="btn btn-primary" href="<?= base_url('cims/citizens'); ?>">Citizen registry</a></div>
    </div>
        <nav class="d-flex flex-wrap gap-2 pb-3 border-bottom" aria-label="CIMS registry tools"><?php if ($canViewImports): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/imports'); ?>">Imports</a><?php endif; ?><?php if ($canViewCbms): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/cbms'); ?>">CBMS rounds</a><?php endif; ?><?php if ($canViewDuplicates): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/duplicates'); ?>">Duplicate review</a><?php endif; ?></nav>
    <div class="row g-3 mb-4">
        <?php foreach ([['Citizens', $citizenStats['total'] ?? 0], ['Active records', $citizenStats['active'] ?? 0], ['Verified', $citizenStats['verified'] ?? 0], ['Unverified', $citizenStats['unverified'] ?? 0], ['Households', $stats['households'] ?? 0]] as [$label, $value]) : ?>
            <div class="col-6 col-xl"><div class="card h-100"><div class="card-body"><div class="small text-secondary"><?= esc($label); ?></div><div class="h3 mb-0 mt-2"><?= number_format((int) $value); ?></div></div></div></div>
        <?php endforeach; ?>
    </div>
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="border-top pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Citizens by barangay</h2><a href="<?= base_url('cims/citizens'); ?>">View registry</a></div>
                <?php if (($stats['barangays'] ?? []) === []) : ?><p class="text-secondary mb-0">No barangay references or citizen addresses have been recorded.</p><?php else : ?>
                    <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Barangay</th><th class="text-end">Citizens</th></tr></thead><tbody>
                    <?php foreach ($stats['barangays'] as $row) : ?><tr><td><?= esc($row['name'] ?: 'Unassigned'); ?></td><td class="text-end"><?= number_format((int) $row['total']); ?></td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="border-top pt-3">
                <h2 class="h5 mb-2">Residency</h2>
                <?php if ($residency === []) : ?><p class="text-secondary mb-0">No active citizen records.</p><?php else : ?>
                    <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Status</th><th class="text-end">Citizens</th></tr></thead><tbody>
                    <?php foreach (['permanent' => 'Permanent', 'temporary' => 'Temporary', 'non_resident' => 'Non-resident'] as $key => $label) : ?><tr><td><?= esc($label); ?></td><td class="text-end"><?= number_format((int) ($residency[$key] ?? 0)); ?></td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
