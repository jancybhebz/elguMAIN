<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= esc($title); ?></h1>
    <a href="<?= base_url('legislative/committees/referrals'); ?>" class="btn btn-sm btn-outline-primary">Referrals Dashboard</a>
</div>

<?= $this->include('legislative/_nav'); ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Committee Name</th><th>Chairperson</th><th>Vice Chair</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($committees === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No committees created yet.</td></tr>
                    <?php else: foreach ($committees as $c): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($c['name']); ?></td>
                            <td><?= esc($c['chairperson_name'] ?? '—'); ?></td>
                            <td><?= esc($c['vice_chair_name'] ?? '—'); ?></td>
                            <td><span class="badge bg-success">Active</span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (in_array('legis.committees.manage', $legisPermissions ?? [], true)): ?>
    <div class="col-lg-4">
        <form method="post" action="<?= base_url('legislative/committees/store'); ?>" class="card shadow-sm">
            <?= csrf_field(); ?>
            <div class="card-header fw-semibold">Add Committee</div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label small">Committee Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Committee on Finance, Budget & Appropriations" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Chairperson</label>
                    <select name="chairperson_id" class="form-select form-select-sm" required>
                        <option value="">Select Chairperson</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Vice Chairperson</label>
                    <select name="vice_chair_id" class="form-select form-select-sm">
                        <option value="">Optional</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Members</label>
                    <select name="members[]" class="form-select form-select-sm" multiple size="5">
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-sm btn-primary w-100">Save Committee</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
