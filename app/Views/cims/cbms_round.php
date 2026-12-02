<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CBMS · <?= esc($round['round_code']); ?></div>
            <h1 class="app-header__title"><?= esc($round['name']); ?></h1>
            <p class="app-header__subtitle"><?= esc(($round['barangay'] ?: 'All barangays') . ' · ' . ($round['collection_date'] ?: 'No collection date') . ' · ' . ucfirst($round['status'])); ?></p>
        </div>
        <div class="app-header__actions">
            <?php if ($canManage && $round['status'] === 'open'): ?>
                <form method="post" action="<?= base_url('cims/cbms/' . (int) $round['id'] . '/close'); ?>" data-confirm="Close this CBMS round? New observations will no longer be accepted.">
                    <?= csrf_field(); ?>
                    <button class="btn btn-outline-danger" type="submit">
                        <i data-feather="lock" aria-hidden="true"></i><span>Close round</span>
                    </button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/cbms'); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i><span>All rounds</span>
            </a>
        </div>
    </header>

    <?php if ($canManage && $round['status'] === 'open'): ?>
        <section class="app-card">
            <div class="app-card__header"><h2 class="app-card__title">Record household observation</h2></div>
            <div class="app-card__body">
                <form method="post" action="<?= base_url('cims/cbms/' . (int) $round['id'] . '/observations'); ?>" class="row g-2 align-items-end">
                    <?= csrf_field(); ?>
                    <div class="col-12 col-md-4"><label class="form-label" for="household_id">Household</label><select class="form-select" id="household_id" name="household_id" required><option value="">Select household</option><?php foreach ($households as $household): ?><option value="<?= (int) $household['id']; ?>"><?= esc($household['household_no'] . ' · ' . ($household['reference_label'] ?: 'Household')); ?></option><?php endforeach; ?></select></div>
                    <div class="col-12 col-md-2"><label class="form-label" for="indicator_code">Indicator code</label><input class="form-control" id="indicator_code" name="indicator_code" maxlength="80" required></div>
                    <div class="col-12 col-md-3"><label class="form-label" for="value_text">Response</label><input class="form-control" id="value_text" name="value_text" maxlength="1000" required></div>
                    <div class="col-12 col-md-2"><label class="form-label" for="remarks">Remarks</label><input class="form-control" id="remarks" name="remarks" maxlength="500"></div>
                    <div class="col-12 col-md-1"><button class="btn btn-primary w-100" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save</span></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Observations</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Household</th>
                        <th>Barangay</th>
                        <th>Indicator</th>
                        <th>Response</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <?php if ($canReview): ?><th class="text-end actions-column">Review</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($round['observations'] as $observation): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($observation['household_no'] . ' · ' . ($observation['reference_label'] ?: 'Household')); ?></td>
                            <td><?= esc($observation['barangay'] ?: '—'); ?></td>
                            <td><code><?= esc($observation['indicator_code']); ?></code></td>
                            <td><?= esc($observation['value_text']); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(ucfirst($observation['verification_status'])); ?></span></td>
                            <td><?= esc($observation['remarks'] ?: '—'); ?></td>
                            <?php if ($canReview): ?>
                                <td class="text-end">
                                    <?php if ($observation['verification_status'] === 'unverified'): ?>
                                        <div class="app-table-actions">
                                            <form method="post" action="<?= base_url('cims/cbms/observations/' . (int) $observation['id'] . '/verified'); ?>">
                                                <?= csrf_field(); ?>
                                                <button class="btn btn-sm btn-outline-success" type="submit" aria-label="Verify observation"><i data-feather="check" aria-hidden="true"></i><span>Verify</span></button>
                                            </form>
                                            <form method="post" action="<?= base_url('cims/cbms/observations/' . (int) $observation['id'] . '/rejected'); ?>">
                                                <?= csrf_field(); ?>
                                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Reject observation"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($round['observations'] === []): ?><tr><td colspan="7" class="text-secondary">No observations in this round.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
