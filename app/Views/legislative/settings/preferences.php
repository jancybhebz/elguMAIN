<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<h1 class="h3 mb-3"><?= esc($title); ?></h1>
<?= $this->include('legislative/_nav'); ?>

<form method="post" action="<?= base_url('legislative/preferences/save'); ?>" class="card shadow-sm">
    <?= csrf_field(); ?>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <label class="form-label">LGU / Municipality Name</label>
            <input type="text" name="lgu_name" class="form-control" value="<?= esc($settings['lgu_name'] ?? '', 'attr'); ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Sanggunian Office Title</label>
            <input type="text" name="sanggunian_title" class="form-control" value="<?= esc($settings['sanggunian_title'] ?? '', 'attr'); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Regular SB Members (excluding Vice Mayor)</label>
            <input type="number" name="total_regular_members" class="form-control" min="1" value="<?= esc($settings['total_regular_members'] ?? '10', 'attr'); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Mayor Action Window (Days, RA 7160 Sec. 54)</label>
            <input type="number" name="mayor_action_days" class="form-control" min="1" value="<?= esc($settings['mayor_action_days'] ?? '10', 'attr'); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">SP Transmittal Window (Days, RA 7160 Sec. 56)</label>
            <input type="number" name="sp_transmittal_days" class="form-control" min="1" value="<?= esc($settings['sp_transmittal_days'] ?? '3', 'attr'); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">SB Secretary Signatory</label>
            <input type="text" name="sb_secretary_name" class="form-control" value="<?= esc($settings['sb_secretary_name'] ?? '', 'attr'); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Presiding Officer (Vice Mayor) Signatory</label>
            <input type="text" name="vice_mayor_name" class="form-control" value="<?= esc($settings['vice_mayor_name'] ?? '', 'attr'); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Municipal Mayor Signatory</label>
            <input type="text" name="mayor_name" class="form-control" value="<?= esc($settings['mayor_name'] ?? '', 'attr'); ?>">
        </div>
    </div>
    <div class="card-footer text-end">
        <button type="submit" class="btn btn-primary">Save Preferences</button>
    </div>
</form>
<?= $this->endSection(); ?>
