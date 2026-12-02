<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS</div>
            <h1 class="app-header__title">Classifications</h1>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#classificationModal">
                <i data-feather="plus" aria-hidden="true"></i>
                <span>Add classification</span>
            </button>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Active classifications</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Group</th>
                        <th>Classification</th>
                        <th>Code</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classifications as $item) : ?>
                        <tr>
                            <td><?= esc($item['group_name']); ?></td>
                            <td class="fw-semibold"><?= esc($item['name']); ?></td>
                            <td><code><?= esc($item['code'] ?? ''); ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($classifications === []) : ?>
                        <tr><td colspan="3" class="text-secondary">No classifications configured.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal" id="classificationModal" tabindex="-1" aria-labelledby="classificationModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">CIMS · Classifications</div>
                    <h2 class="modal-title fs-5" id="classificationModalTitle">Add classification</h2>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= base_url('cims/classifications'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4"><label class="form-label" for="group_id">Group</label><select id="group_id" name="group_id" class="form-select" required><option value="">Select group</option><?php foreach ($groups as $group) : ?><option value="<?= esc($group['id'], 'attr'); ?>"><?= esc($group['name']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="code">Code</label><input class="form-control" id="code" name="code" pattern="[a-zA-Z0-9_]{2,60}" maxlength="60" required></div>
                        <div class="col-12 col-md-4"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" maxlength="120" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="save" aria-hidden="true"></i>
                        <span>Save classification</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
