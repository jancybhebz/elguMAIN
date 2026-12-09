<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">LGU Audit Configuration</div>
            <h1 class="app-header__title">Dynamic Signatories (MSWDO / Mayor / COA)</h1>
        </div>
        <div class="app-header__actions">
            <button type="button" class="btn btn-primary" id="btnAddSignatory">
                <i data-feather="user-check" aria-hidden="true"></i>
                <span>Add Signatory</span>
            </button>
        </div>
    </header>

    <div class="card shadow-sm">
        <div class="card-body">
            <table class="table table-hover align-middle data-table w-100">
                <thead class="table-light">
                    <tr>
                        <th>Role Key</th>
                        <th>Full Name</th>
                        <th>Position Title</th>
                        <th>PRC License No.</th>
                        <th>Status</th>
                        <th class="actions-column text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($signatories as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($s['role_key']); ?></td>
                            <td><?= esc($s['full_name']); ?></td>
                            <td><?= esc($s['position_title']); ?></td>
                            <td><?= esc($s['prc_license_no'] ?: '—'); ?></td>
                            <td><span class="badge bg-<?= $s['is_active'] ? 'success' : 'secondary'; ?>"><?= $s['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-sig"
                                    data-sig='<?= esc(json_encode($s), 'attr'); ?>'>Edit</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="signatoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= base_url('social-welfare/signatories/save'); ?>" class="modal-content" id="signatoryForm">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" id="sig_id" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="sigModalTitle">Add Signatory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label">Role Key</label>
                    <select name="role_key" id="sig_role_key" class="form-select" required>
                        <option value="mswdo_head">MSWDO / CSWDO Head</option>
                        <option value="mayor">Local Chief Executive (Mayor)</option>
                        <option value="treasurer">Municipal Treasurer</option>
                        <option value="accountant">Municipal Accountant</option>
                        <option value="sdo">Special Disbursing Officer (SDO)</option>
                        <option value="rsw">Registered Social Worker (RSW)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Full Name (with Title/Credentials)</label>
                    <input type="text" name="full_name" id="sig_full_name" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Position / Designation Title</label>
                    <input type="text" name="position_title" id="sig_position_title" class="form-control" placeholder="e.g. MSWDO / OIC-MSWDO" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">PRC License No. (RSW)</label>
                    <input type="text" name="prc_license_no" id="sig_prc" class="form-control">
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="sig_active" checked>
                        <label class="form-check-label" for="sig_active">Set as Active for Role</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Signatory</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const modal = new bootstrap.Modal('#signatoryModal');
    $('#btnAddSignatory').on('click', function () {
        $('#signatoryForm')[0].reset();
        $('#sig_id').val('');
        $('#sigModalTitle').text('Add Signatory');
        modal.show();
    });
    $(document).on('click', '.btn-edit-sig', function () {
        const s = $(this).data('sig');
        $('#sig_id').val(s.id);
        $('#sig_role_key').val(s.role_key);
        $('#sig_full_name').val(s.full_name);
        $('#sig_position_title').val(s.position_title);
        $('#sig_prc').val(s.prc_license_no || '');
        $('#sig_active').prop('checked', Number(s.is_active) === 1);
        $('#sigModalTitle').text('Edit Signatory');
        modal.show();
    });
});
</script>
<?= $this->endSection(); ?>
