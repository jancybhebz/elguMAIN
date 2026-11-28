<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
    <div><h1 class="h3 mb-1">Work Authority review</h1><a href="<?= base_url('hr-system/requests'); ?>">My requests</a></div>
</div>
<?php if (! $employeeLinked) : ?>
    <div class="alert alert-warning" role="status">This account is not linked to exactly one HRMIS employee email. Contact an administrator.</div>
<?php elseif ($requests === []) : ?>
    <p class="text-muted">No Work Authority requests are assigned to your current workflow step.</p>
<?php else : ?>
    <div class="table-responsive"><table class="table table-striped align-middle data-table"><thead><tr><th>Request</th><th>Service dates</th><th>Location</th><th>Purpose</th><th>Decision</th></tr></thead><tbody>
    <?php foreach ($requests as $request) : $details = $request['wa_details']; ?>
        <tr>
            <td><?= esc($request['empNumber']); ?><small class="d-block text-muted">Filed <?= esc($request['requestDate'] ?? ''); ?></small></td>
            <td><?= esc($details[0] . ' – ' . $details[1]); ?><small class="d-block text-muted"><?= esc($details[2] . ' – ' . $details[3]); ?></small></td>
            <td><?= esc($details[4]); ?></td><td><?= esc($details[6]); ?></td>
            <td>
                <form method="post" action="<?= base_url('hr-system/requests/review/' . (int) $request['requestID']); ?>" class="d-grid gap-2">
                    <?= csrf_field(); ?>
                    <label class="visually-hidden" for="remarks-<?= (int) $request['requestID']; ?>">Remarks</label>
                    <textarea id="remarks-<?= (int) $request['requestID']; ?>" name="remarks" class="form-control form-control-sm" maxlength="2000" rows="2" placeholder="Remarks"></textarea>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-primary" name="decision" value="CERTIFIED" type="submit">Certify</button>
                        <button class="btn btn-sm btn-outline-danger" name="decision" value="DISAPPROVED" type="submit" data-confirm="Disapprove this Work Authority request?">Disapprove</button>
                    </div>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
<?= $this->endSection(); ?>
