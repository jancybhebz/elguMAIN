<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Identity Review</div>
            <h1 class="app-header__title">Verification queue</h1>
        </div>
    </header>

    <section class="app-card">
        <?php if ($requests === []) : ?>
            <div class="app-empty">No citizen verification requests are pending.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Citizen</th>
                            <th>Request</th>
                            <th>Submitted</th>
                            <th>Note</th>
                            <th class="text-end actions-column">Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request) : ?>
                            <tr>
                                <td><a href="<?= base_url('cims/citizens/' . $request['subject_id']); ?>"><?= esc($request['cid'] . ' · ' . $request['last_name'] . ', ' . $request['first_name']); ?></a></td>
                                <td><?= esc($request['request_type']); ?></td>
                                <td class="text-secondary small"><?= esc($request['created_at']); ?></td>
                                <td><?= esc($request['remarks'] ?? '—'); ?></td>
                                <td class="text-end">
                                    <div class="app-table-actions">
                                        <form method="post" action="<?= base_url('cims/verification/' . $request['id'] . '/approve'); ?>" class="d-inline-flex gap-1">
                                            <?= csrf_field(); ?>
                                            <input class="form-control form-control-sm" name="remarks" placeholder="Review note" maxlength="500" required style="max-width:160px">
                                            <button class="btn btn-sm btn-primary" type="submit"><i data-feather="check-circle" aria-hidden="true"></i><span>Verify</span></button>
                                        </form>
                                        <form method="post" action="<?= base_url('cims/verification/' . $request['id'] . '/reject'); ?>" class="d-inline-flex gap-1">
                                            <?= csrf_field(); ?>
                                            <input class="form-control form-control-sm" name="remarks" placeholder="Reason" maxlength="500" required style="max-width:140px">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                        </form>
                                    </div>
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
