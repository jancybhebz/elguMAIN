<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Data Quality</div>
            <h1 class="app-header__title">Citizen merge review</h1>
            <p class="app-header__subtitle">A separate approver and executor are required. Source citizen records remain as merged history, with an encrypted recovery snapshot and CID alias.</p>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Awaiting approval</h2></div>
        <?php if ($merges === []) : ?>
            <div class="app-empty">No merge requests are awaiting approval.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Source record</th><th>Surviving record</th><th>Request</th><th class="text-end actions-column">Decision</th></tr></thead>
                    <tbody>
                        <?php foreach ($merges as $merge) : ?>
                            <tr>
                                <td><?= esc($merge['merged_cid'] . ' · ' . $merge['merged_last_name'] . ', ' . $merge['merged_first_name']); ?></td>
                                <td><?= esc($merge['survivor_cid'] . ' · ' . $merge['survivor_last_name'] . ', ' . $merge['survivor_first_name']); ?></td>
                                <td><?= esc($merge['review_note']); ?><small class="d-block text-secondary"><?= esc($merge['created_at']); ?></small></td>
                                <td class="text-end">
                                    <form method="post" action="<?= base_url('cims/merges/' . $merge['id'] . '/approve'); ?>" class="app-table-actions">
                                        <?= csrf_field(); ?>
                                        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Approval evidence" required style="max-width:180px">
                                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Approved for execution</h2></div>
        <?php if ($approved === []) : ?>
            <div class="app-empty">No merges are awaiting execution.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Source record</th><th>Surviving record</th><th>Approved</th><th class="text-end actions-column">Execution</th></tr></thead>
                    <tbody>
                        <?php foreach ($approved as $merge) : ?>
                            <tr>
                                <td><?= esc($merge['merged_cid'] . ' · ' . $merge['merged_last_name'] . ', ' . $merge['merged_first_name']); ?></td>
                                <td><?= esc($merge['survivor_cid'] . ' · ' . $merge['survivor_last_name'] . ', ' . $merge['survivor_first_name']); ?></td>
                                <td class="text-secondary small"><?= esc($merge['approved_at']); ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= base_url('cims/merges/' . $merge['id'] . '/execute'); ?>" data-confirm="Execute this approved citizen record merge?">
                                        <?= csrf_field(); ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            <i data-feather="git-merge" aria-hidden="true"></i><span>Execute merge</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection(); ?>
