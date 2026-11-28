<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
    <div><h1 class="h3 mb-1">Work Authority requests</h1><a href="<?= base_url('hr-system'); ?>">HR System</a></div>
</div>

<?php if ($employee === null) : ?>
    <div class="alert alert-warning" role="status">This account is not linked to exactly one HRMIS employee email. Contact an administrator.</div>
<?php else : ?>
    <section class="border-top pt-3 mb-4">
        <h2 class="h5">File a request</h2>
        <form method="post" action="<?= base_url('hr-system/requests/work-authority'); ?>" class="row g-3">
            <?= csrf_field(); ?>
            <div class="col-sm-6 col-lg-3"><label for="wa-date-from" class="form-label">Service date from</label><input id="wa-date-from" type="date" name="date_from" class="form-control" value="<?= esc(old('date_from')); ?>" required></div>
            <div class="col-sm-6 col-lg-3"><label for="wa-date-to" class="form-label">Service date to</label><input id="wa-date-to" type="date" name="date_to" class="form-control" value="<?= esc(old('date_to')); ?>" required></div>
            <div class="col-sm-6 col-lg-3"><label for="wa-time-from" class="form-label">Time from</label><input id="wa-time-from" type="time" name="time_from" class="form-control" value="<?= esc(old('time_from')); ?>" required></div>
            <div class="col-sm-6 col-lg-3"><label for="wa-time-to" class="form-label">Time to</label><input id="wa-time-to" type="time" name="time_to" class="form-control" value="<?= esc(old('time_to')); ?>" required></div>
            <div class="col-md-6"><label for="wa-location" class="form-label">Location or assignment</label><input id="wa-location" name="location" class="form-control" maxlength="500" value="<?= esc(old('location')); ?>" required></div>
            <div class="col-md-6"><label for="wa-output" class="form-label">Service output</label><input id="wa-output" name="output" class="form-control" maxlength="500" value="<?= esc(old('output')); ?>" required></div>
            <div class="col-md-8"><label for="wa-purpose" class="form-label">Purpose or work rendered</label><textarea id="wa-purpose" name="purpose" class="form-control" rows="3" maxlength="2000" required><?= esc(old('purpose')); ?></textarea></div>
            <div class="col-md-4"><label for="wa-remarks" class="form-label">Remarks</label><textarea id="wa-remarks" name="remarks" class="form-control" rows="3" maxlength="2000"><?= esc(old('remarks')); ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Submit request</button></div>
        </form>
    </section>

    <section class="border-top pt-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2"><h2 class="h5 mb-0">My requests</h2><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('hr-system/requests/review'); ?>">Review queue</a></div>
        <div class="table-responsive"><table class="table table-striped align-middle data-table"><thead><tr><th>Filed</th><th>Service dates</th><th>Location</th><th>Output</th><th>Status</th><th class="actions-column">Action</th></tr></thead><tbody>
        <?php foreach ($requests as $request) : $parts = array_pad(explode(';', (string) ($request['requestDetails'] ?? '')), 8, ''); ?>
            <tr><td><?= esc($request['requestDate'] ?? ''); ?></td><td><?= esc($parts[0] . ' – ' . $parts[1]); ?></td><td><?= esc($parts[4]); ?></td><td><?= esc($parts[5]); ?></td><td><?= esc($request['requestStatus'] ?? ''); ?></td><td>
                <?php if (strtolower(trim((string) ($request['requestStatus'] ?? ''))) === 'filed request') : ?>
                    <form method="post" action="<?= base_url('hr-system/requests/work-authority/' . (int) $request['requestID'] . '/cancel'); ?>" data-confirm="Cancel this request?">
                        <?= csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Cancel request filed <?= esc($request['requestDate'] ?? '', 'attr'); ?>">Cancel</button>
                    </form>
                <?php else : ?><span class="text-muted">—</span><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($requests === []) : ?><p class="text-muted">No Work Authority requests have been filed.</p><?php endif; ?>
    </section>
<?php endif; ?>
<?= $this->endSection(); ?>
