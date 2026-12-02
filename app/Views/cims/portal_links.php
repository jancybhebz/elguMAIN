<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Citizen Portal</div>
            <h1 class="app-header__title">Citizen portal link review</h1>
        </div>
    </header>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Applicant</th>
                        <th>Citizen record</th>
                        <th>Relationship</th>
                        <th>Submitted</th>
                        <th class="text-end actions-column">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $row): ?>
                        <tr>
                            <td>
                                <span class="fw-semibold"><?= esc($row['fullname']) ?></span> <small class="text-secondary">(<?= esc($row['username']) ?>)</small>
                                <?php if (! empty($row['applicant_note'])): ?><div class="small text-secondary"><?= esc($row['applicant_note']) ?></div><?php endif; ?>
                            </td>
                            <td><?= esc($row['cid']) ?> · <?= esc($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= esc($row['relationship_type']) ?></td>
                            <td class="text-secondary small"><?= esc($row['created_at']) ?></td>
                            <td class="text-end">
                                <div class="app-table-actions">
                                    <form method="post" action="<?= base_url('cims/portal-links/' . (int) $row['id'] . '/approve') ?>" class="d-inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="In-person verification note" required style="max-width:190px">
                                        <button class="btn btn-sm btn-success" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button>
                                    </form>
                                    <form method="post" action="<?= base_url('cims/portal-links/' . (int) $row['id'] . '/reject') ?>" class="d-inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Reason for rejection" required style="max-width:170px">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($requests === []): ?>
                        <tr><td colspan="5" class="text-secondary">No pending link requests.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
