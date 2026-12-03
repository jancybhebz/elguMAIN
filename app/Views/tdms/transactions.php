<?= $this->extend('layouts/main'); ?><?= $this->section('content'); ?><?= $this->include('tdms/_nav'); ?>
<main class="container-fluid px-3 px-md-4 py-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h1 class="h3 mb-0">Transactions</h1><?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTransaction">Register request</button><?php endif; ?></div>
<form class="row g-2 mb-3"><div class="col-sm-8 col-lg-5"><input class="form-control" name="q" value="<?= esc($query); ?>" placeholder="Search number, subject, citizen, or type" aria-label="Search transactions"></div><div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div></form>
<?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?><form method="post" action="<?= base_url('transaction-documents/transactions/bulk-status'); ?>"><?= csrf_field(); ?><div class="d-flex gap-2 align-items-center mb-2"><select class="form-select form-select-sm" name="status" style="max-width:220px"><option value="in_review">Set in review</option><option value="pending_information">Set pending information</option><option value="approved">Set approved</option><option value="completed">Set completed</option><option value="rejected">Set rejected</option></select><button class="btn btn-sm btn-outline-primary">Apply to selected</button></div><?php endif; ?>
<div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?><th><input type="checkbox" class="form-check-input" aria-label="Select all transactions" onclick="document.querySelectorAll('.tdms-row-check').forEach(c=>c.checked=this.checked)"></th><?php endif; ?><th>Number</th><th>Request type</th><th>Subject</th><th>Citizen</th><th>Status</th><th>Office</th><th>Role</th><th>Priority</th><th>SLA due</th><th>Actions</th></tr></thead><tbody><?php foreach($transactions as $row): ?><tr data-transaction-id="<?= (int)$row['id']; ?>"><?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?><td><input class="form-check-input tdms-row-check" type="checkbox" name="transaction_ids[]" value="<?= (int)$row['id']; ?>" aria-label="Select <?= esc($row['transaction_number'],'attr'); ?>"></td><?php endif; ?><td><a href="<?= base_url('transaction-documents/transactions/'.$row['id']); ?>" data-bs-toggle="modal" data-bs-target="#transactionViewModal" data-transaction-url="<?= base_url('transaction-documents/transactions/'.$row['id'].'/view'); ?>"><?= esc($row['transaction_number']); ?></a></td><td><?= esc($row['request_type']); ?></td><td><?= esc($row['subject']); ?></td><td><?= esc($row['citizen_name']); ?></td><td data-col="status"><?= esc(ucwords(str_replace('_',' ',$row['status']))); ?></td><td data-col="office"><?= esc($row['office_name']??'—'); ?></td><td data-col="role"><?= esc($row['role_name']??'—'); ?></td><td><?= esc(ucfirst($row['priority'])); ?></td><td><?= esc($row['due_at']); ?></td><td class="text-nowrap"><button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#transactionViewModal" data-transaction-url="<?= base_url('transaction-documents/transactions/'.$row['id'].'/view'); ?>"><i class="fas fa-eye" aria-hidden="true"></i> View</button></td></tr><?php endforeach; ?></tbody></table></div><?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?></form><?php endif; ?>
<?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?><div class="modal fade" id="newTransaction" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content"><form method="post" enctype="multipart/form-data" action="<?= base_url('transaction-documents/transactions'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5">Register transaction request</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3"><div class="col-md-6"><label class="form-label">Citizen name</label><input class="form-control" name="citizen_name" maxlength="180" required></div><div class="col-md-6"><label class="form-label">Request type</label><select class="form-select" name="request_type" id="tdmsRequestTypeSelect" required><?php foreach($requestTypes as $type): ?><option value="<?= esc($type['name'],'attr'); ?>"><?= esc($type['name']); ?></option><?php endforeach; ?></select><div class="alert alert-info py-2 px-3 mt-2 mb-0 small" id="tdmsImsRoutingNotice" hidden>This request type automatically routes a service ticket to the <strong>Information Management Systems (IMS)</strong> module.</div></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="citizen_email"></div><div class="col-md-6"><label class="form-label">Mobile number</label><input class="form-control" type="tel" name="citizen_mobile" pattern="\+?[0-9]{7,18}"></div><div class="col-md-6"><label class="form-label">Responsible office</label><select class="form-select" name="office_id"><option value="">Unassigned</option><?php foreach($offices as $office): ?><option value="<?= (int)$office['id']; ?>"><?= esc($office['office_name']); ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">Responsible role</label><select class="form-select" name="assigned_role_id"><option value="">Unassigned</option><?php foreach($roles as $role): ?><option value="<?= (int)$role['id']; ?>"><?= esc($role['role_name']); ?></option><?php endforeach; ?></select></div><div class="col-md-9"><label class="form-label">Subject</label><input class="form-control" name="subject" maxlength="240" required></div><div class="col-md-3"><label class="form-label">Priority</label><select class="form-select" name="priority"><option value="normal">Normal</option><option value="low">Low</option><option value="high">High</option></select></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="attach_documents" value="1" id="attachTransactionDocuments"><label class="form-check-label" for="attachTransactionDocuments">Attach Document</label></div><div class="mt-2" id="transactionAttachmentPicker" hidden><label class="form-label" for="transactionAttachments">Files (PDF, DOC/DOCX, XLSX, TXT, JPEG, PNG, TIFF)</label><input class="form-control" id="transactionAttachments" name="attachments[]" type="file" multiple accept=".pdf,.doc,.docx,.xlsx,.txt,.jpg,.jpeg,.png,.tif,.tiff,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/plain,image/jpeg,image/png,image/tiff"><div class="form-text">Files are stored in the document archive and indexed for search. Each file must fit the configured upload limit.</div></div></div></div></div><div class="modal-footer"><button class="btn btn-primary">Create request</button></div></form></div></div></div>
<?php endif; ?>
<div class="modal fade tdms-modal" id="transactionViewModal" tabindex="-1" aria-labelledby="transactionViewTitle" aria-hidden="true" data-transactions-base="<?= base_url('transaction-documents/transactions'); ?>" data-documents-base="<?= base_url('transaction-documents/documents'); ?>">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="tdms-modal__header-main">
          <p class="tdms-modal__eyebrow">Transaction record</p>
          <div class="tdms-modal__title-row">
            <h2 class="modal-title" id="transactionViewTitle">Transaction details</h2>
            <span class="tdms-pill" id="transactionViewStatusBadge" hidden></span>
            <span class="tdms-pill" id="transactionViewPriorityBadge" hidden></span>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-sm btn-outline-secondary" id="transactionViewFullLink" href="#" hidden>Open full page</a>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      </div>
      <div class="modal-body">
        <div id="transactionViewLoading" class="text-secondary">Loading transaction details…</div>
        <div id="transactionViewError" class="alert alert-danger" hidden></div>
        <div id="transactionViewAlert" class="alert" hidden></div>
        <div id="transactionViewBody" hidden>
          <div class="tdms-tx-layout">
            <div class="tdms-tx-main">
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Request overview</h3>
                <p class="tdms-tx-subject" id="transactionViewSubject"></p>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                  <span class="small text-secondary" id="transactionViewType"></span>
                  <a class="badge bg-info text-dark text-decoration-none" id="transactionViewImsLink" href="<?= base_url('ims#requests'); ?>" hidden></a>
                </div>
                <p class="tdms-tx-description" id="transactionViewDescription"></p>
              </section>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Citizen &amp; routing details</h3>
                <div class="tdms-meta-grid">
                  <div><div class="tdms-meta-item__label">Citizen</div><div class="tdms-meta-item__value" id="transactionViewCitizen"></div></div>
                  <div><div class="tdms-meta-item__label">Email</div><div class="tdms-meta-item__value" id="transactionViewEmail"></div></div>
                  <div><div class="tdms-meta-item__label">Mobile</div><div class="tdms-meta-item__value" id="transactionViewMobile"></div></div>
                  <div><div class="tdms-meta-item__label">SLA due</div><div class="tdms-meta-item__value" id="transactionViewDue"></div></div>
                  <div><div class="tdms-meta-item__label">Assigned office</div><div class="tdms-meta-item__value" id="transactionViewOffice"></div></div>
                  <div><div class="tdms-meta-item__label">Responsible role</div><div class="tdms-meta-item__value" id="transactionViewRole"></div></div>
                  <div><div class="tdms-meta-item__label">Created</div><div class="tdms-meta-item__value" id="transactionViewCreated"></div></div>
                </div>
              </section>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Attached documents</h3>
                <div id="transactionViewDocuments"></div>
              </section>
            </div>
            <aside class="tdms-tx-side">
              <?php if(in_array('transactions.manage',$tdmsPermissions,true)): ?>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Assignment</h3>
                <form method="post" id="transactionViewAssignForm" action="#">
                  <?= csrf_field(); ?>
                  <div class="mb-2">
                    <label class="form-label form-label-sm mb-1" for="transactionViewOfficeSelect">Office</label>
                    <select class="form-select form-select-sm" id="transactionViewOfficeSelect" name="office_id">
                      <option value="">Unassigned</option>
                      <?php foreach($offices as $office): ?><option value="<?= (int)$office['id']; ?>"><?= esc($office['office_name']); ?></option><?php endforeach; ?>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label form-label-sm mb-1" for="transactionViewRoleSelect">Responsible role</label>
                    <select class="form-select form-select-sm" id="transactionViewRoleSelect" name="assigned_role_id">
                      <option value="">Unassigned</option>
                      <?php foreach($roles as $role): ?><option value="<?= (int)$role['id']; ?>"><?= esc($role['role_name']); ?></option><?php endforeach; ?>
                    </select>
                  </div>
                  <button class="btn btn-sm btn-outline-primary w-100" type="submit">Save assignment</button>
                </form>
              </section>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Update status</h3>
                <form method="post" id="transactionViewStatusForm" action="#">
                  <?= csrf_field(); ?>
                  <div class="mb-2">
                    <label class="form-label form-label-sm mb-1" for="transactionViewStatusSelect">Status</label>
                    <select class="form-select form-select-sm" id="transactionViewStatusSelect" name="status">
                      <option value="received">Received</option>
                      <option value="in_review">In review</option>
                      <option value="pending_information">Pending information</option>
                      <option value="approved">Approved</option>
                      <option value="completed">Completed</option>
                      <option value="rejected">Rejected</option>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label form-label-sm mb-1" for="transactionViewRemarks">Remarks</label>
                    <input class="form-control form-control-sm" id="transactionViewRemarks" name="remarks" placeholder="Staff note or reason">
                  </div>
                  <button class="btn btn-sm btn-primary w-100" type="submit">Save status</button>
                </form>
              </section>
              <?php endif; ?>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Status history</h3>
                <ol class="tdms-timeline" id="transactionViewHistory"></ol>
              </section>
            </aside>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
</main><?= $this->endSection(); ?>
<?= $this->section('styles'); ?><link href="<?= base_url('assets/css/tdms-modals.css'); ?>?v=<?= is_file(FCPATH . 'assets/css/tdms-modals.css') ? (int) filemtime(FCPATH . 'assets/css/tdms-modals.css') : 1; ?>" rel="stylesheet"><?= $this->endSection(); ?>
<?= $this->section('javascript'); ?><script src="<?= base_url('assets/js/tdms-transactions.js'); ?>?v=<?= is_file(FCPATH . 'assets/js/tdms-transactions.js') ? (int) filemtime(FCPATH . 'assets/js/tdms-transactions.js') : 1; ?>" defer></script><script <?= csp_script_nonce() ?>>
const attachDocumentsToggle=document.getElementById('attachTransactionDocuments');
const transactionAttachmentPicker=document.getElementById('transactionAttachmentPicker');
const transactionAttachmentFiles=document.getElementById('transactionAttachments');
if(attachDocumentsToggle&&transactionAttachmentPicker&&transactionAttachmentFiles){
    attachDocumentsToggle.addEventListener('change',()=>{
        transactionAttachmentPicker.hidden=!attachDocumentsToggle.checked;
        transactionAttachmentFiles.required=attachDocumentsToggle.checked;
    });
}
const tdmsRequestTypeSelect=document.getElementById('tdmsRequestTypeSelect');
const tdmsImsRoutingNotice=document.getElementById('tdmsImsRoutingNotice');
if(tdmsRequestTypeSelect&&tdmsImsRoutingNotice){
    const toggleImsNotice=()=>{tdmsImsRoutingNotice.hidden=tdmsRequestTypeSelect.value!=='Repair and Maintenance - ITE';};
    tdmsRequestTypeSelect.addEventListener('change',toggleImsNotice);
    toggleImsNotice();
}
</script><?= $this->endSection(); ?>
