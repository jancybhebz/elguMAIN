<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0 fw-bold">CAFOA Registry & Obligations</h4>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNewCafoa">Create Draft CAFOA</button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover data-table align-middle">
                <thead>
                    <tr>
                        <th>CAFOA / Draft Ref</th>
                        <th>Office</th>
                        <th>Payee</th>
                        <th>Status</th>
                        <th class="text-end">Obligated</th>
                        <th class="text-end">Disbursed</th>
                        <th class="text-end">Unliquidated AP</th>
                        <th class="actions-column">Action</th>
                    </tr>
                </thead>
                <tbody style="font-variant-numeric: tabular-nums;">
                    <?php foreach ($obligations as $ob): ?>
                        <tr>
                            <td><strong><?= esc($ob['cafoa_no'] ?: $ob['draft_ref_no']); ?></strong></td>
                            <td><?= esc($ob['office_name'] ?? ''); ?></td>
                            <td><?= esc($ob['payee_name']); ?></td>
                            <td><span class="badge bg-info text-dark"><?= esc($ob['status']); ?></span></td>
                            <td class="text-end">₱<?= number_format((float) $ob['total_obligated_amount'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $ob['total_disbursed_amount'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $ob['unliquidated_balance'], 2); ?></td>
                            <td><a href="<?= base_url('budget/cafoa/' . (int) $ob['id']); ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Create Draft CAFOA -->
<div class="modal fade app-form-modal" id="modalNewCafoa" tabindex="-1" aria-labelledby="modalNewCafoaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/cafoa/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewCafoaLabel">Create Draft CAFOA</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-4"><label class="form-label">Fund Cluster</label><select name="fund_cluster" class="form-select"><option value="100">100 - General Fund</option><option value="200">200 - SEF</option><option value="300">300 - Trust Fund</option></select></div>
                <div class="col-md-8"><label class="form-label">Department / Office</label><select name="department_id" class="form-select" required><?php foreach ($offices as $o): ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Payee Name</label><input type="text" name="payee_name" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Payee TIN</label><input type="text" name="payee_tin" class="form-control"></div>
                <div class="col-12"><label class="form-label">Payee Address</label><input type="text" name="payee_address" class="form-control"></div>
                <div class="col-md-8">
                    <label class="form-label">Source Allotment (ARO)</label>
                    <select name="allotment_id" class="form-select" required>
                        <?php foreach ($allotments as $a): ?>
                            <?php $avail = (float) $a['released_amount'] - (float) $a['earmarked_amount'] - (float) $a['obligated_amount']; ?>
                            <option value="<?= (int) $a['id']; ?>"><?= esc($a['aro_no']); ?> &middot; <?= esc($a['uacs_object_code']); ?> (Avail: ₱<?= number_format($avail, 2); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Amount (PHP)</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                <div class="col-12"><label class="form-label">Particulars</label><textarea name="particulars" class="form-control" rows="2" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Draft CAFOA</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
