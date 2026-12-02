<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Citizen Portal</div>
            <h1 class="app-header__title">Citizen portal requests</h1>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Profile corrections</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Requester</th><th>Citizen</th><th>Proposed changes</th><th class="text-end actions-column">Review</th></tr></thead>
                <tbody>
                    <?php foreach ($profileRequests as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['requester_name']) ?></td>
                            <td><?= esc($row['cid'] . ' · ' . $row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><pre class="mb-0 small bg-light border rounded p-2"><?= esc($row['requested_changes_json']) ?></pre></td>
                            <td class="text-end">
                                <div class="app-table-actions">
                                    <form method="post" action="<?= base_url('cims/portal-requests/profile/' . (int) $row['id'] . '/approve') ?>" class="d-inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Review note" required style="max-width:160px">
                                        <button class="btn btn-sm btn-success" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve &amp; apply</span></button>
                                    </form>
                                    <form method="post" action="<?= base_url('cims/portal-requests/profile/' . (int) $row['id'] . '/reject') ?>" class="d-inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Reason" required style="max-width:140px">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($profileRequests === []): ?><tr><td colspan="4" class="text-secondary">No profile corrections awaiting review.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Privacy requests</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Requester</th><th>Citizen</th><th>Type</th><th>Details</th><th class="text-end actions-column">Decision</th></tr></thead>
                <tbody>
                    <?php foreach ($dataRequests as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['requester_name']) ?></td>
                            <td><?= esc($row['cid']) ?></td>
                            <td><span class="badge text-bg-light border"><?= esc($row['request_type']) ?></span></td>
                            <td><?= esc($row['details']) ?></td>
                            <td class="text-end">
                                <form method="post" action="<?= base_url('cims/portal-requests/privacy/' . (int) $row['id']) ?>" class="app-table-actions">
                                    <?= csrf_field() ?>
                                    <select class="form-select form-select-sm" name="decision" style="max-width:130px"><option value="in_review">In review</option><option value="closed">Close</option></select>
                                    <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Review note" required style="max-width:160px">
                                    <button class="btn btn-sm btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Record review</span></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($dataRequests === []): ?><tr><td colspan="5" class="text-secondary">No privacy requests awaiting review.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
