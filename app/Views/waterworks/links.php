<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Citizen account links</h1>
            <p class="app-header__subtitle">Approve only after confirming that the CIMS citizen is the Waterworks account holder or authorized household representative.</p>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Waterworks account</th>
                        <th>Waterworks customer</th>
                        <th>CIMS citizen</th>
                        <th>Match</th>
                        <th class="text-end actions-column">Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($links as $link): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($link['account_number']); ?></td>
                            <td>
                                <?= esc($link['ww_last_name'] . ', ' . $link['ww_first_name']); ?>
                                <div class="small text-secondary"><?= esc($link['ww_barangay'] . ' · ' . ($link['ww_area'] ?: 'Area not assigned')); ?></div>
                            </td>
                            <td><?= esc($link['last_name'] . ', ' . $link['first_name'] . ' ' . ($link['middle_name'] ?? '')); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc($link['match_source']); ?></span></td>
                            <td class="text-end">
                                <div class="app-table-actions">
                                    <form class="d-inline-flex gap-1" method="post" action="<?= base_url('waterworks/links/' . $link['id'] . '/approve'); ?>">
                                        <?= csrf_field(); ?>
                                        <input class="form-control form-control-sm" name="review_note" maxlength="500" placeholder="Review note" aria-label="Review note" style="max-width:170px">
                                        <button class="btn btn-sm btn-success" type="submit">
                                            <i data-feather="check" aria-hidden="true"></i>
                                            <span>Approve</span>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= base_url('waterworks/links/' . $link['id'] . '/reject'); ?>">
                                        <?= csrf_field(); ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            <i data-feather="x" aria-hidden="true"></i>
                                            <span>Reject</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($links === []): ?>
                        <tr><td colspan="5" class="text-secondary">No citizen links are awaiting review.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
