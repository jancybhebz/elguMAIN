<?= $this->extend('layouts/main'); ?><?= $this->section('content'); ?><?= $this->include('tdms/_nav'); ?>
<main class="container-fluid px-3 px-md-4 py-3"><div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">Document archive</h1><?php if(in_array('documents.manage',$tdmsPermissions,true)): ?><button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadDocument">Archive document</button><?php endif; ?></div>
<?php if(in_array('documents.manage',$tdmsPermissions,true)): ?><section class="collapse mb-4" id="uploadDocument"><form class="border-top border-bottom py-3" method="post" enctype="multipart/form-data" action="<?= base_url('transaction-documents/documents'); ?>"><?= csrf_field(); ?><div class="row g-3"><div class="col-md-3"><label class="form-label">Direction</label><select class="form-select" name="direction"><option value="incoming">Incoming</option><option value="outgoing">Outgoing</option></select></div><div class="col-md-3"><label class="form-label">Document type</label><select class="form-select" name="document_type" required><?php foreach($documentTypes as $type): ?><option value="<?= esc($type['name'],'attr'); ?>"><?= esc($type['name']); ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" maxlength="240" required></div><div class="col-md-6"><label class="form-label">Related transaction</label><select class="form-select" name="transaction_id"><option value="">None</option><?php foreach($transactions as $transaction): ?><option value="<?= (int)$transaction['id']; ?>"><?= esc($transaction['transaction_number'].' · '.$transaction['subject']); ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">File (PDF, JPEG, PNG)</label><input class="form-control" name="document" type="file" accept="application/pdf,image/jpeg,image/png" required></div><div class="col-12"><label class="form-label">Description and search keywords</label><textarea class="form-control" name="description" rows="2"></textarea></div><div class="col-12"><button class="btn btn-primary">Store in archive</button></div></div></form></section><?php endif; ?>
<form class="row g-2 mb-3"><div class="col-sm-8 col-lg-5"><input class="form-control" name="q" value="<?= esc($query); ?>" placeholder="Search title, type, transaction, or keywords" aria-label="Search documents"></div><div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>Direction</th><th>Title</th><th>Type</th><th>Transaction</th><th>Text indexing</th><th>Route</th><th>Assigned to</th><th>Stored</th><th>Actions</th></tr></thead><tbody><?php foreach($documents as $row): ?><tr><td><?= esc(ucfirst($row['direction'])); ?></td><td><?= esc($row['title']); ?><div class="small text-secondary"><?= esc($row['original_name']); ?></div></td><td><?= esc($row['document_type']); ?></td><td><?= esc($row['transaction_number']??'—'); ?></td><td><?= esc(ucfirst(str_replace('_',' ',$row['text_extraction_status']??'not processed'))); ?><?php if(($row['text_extraction_status']??'')==='failed'&&$row['text_extraction_error']): ?><div class="small text-danger"><?= esc($row['text_extraction_error']); ?></div><?php endif; ?></td><td><?= esc(ucfirst(str_replace('_',' ',$row['route_status']))); ?></td><td><?= esc(trim(($row['assigned_office']??'').' · '.($row['assigned_role']??''),' ·')); ?></td><td><?= esc($row['created_at']); ?></td><td class="text-nowrap">
<button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#documentViewModal" data-document-url="<?= base_url('transaction-documents/documents/'.$row['id'].'/view'); ?>" data-file-url="<?= base_url('transaction-documents/documents/'.$row['id'].'/file'); ?>"><i class="fas fa-eye" aria-hidden="true"></i> View</button>
<?php if(in_array('documents.manage',$tdmsPermissions,true)): ?><?php if(($row['text_extraction_status']??'')==='failed'): ?><form method="post" action="<?= base_url('transaction-documents/documents/'.$row['id'].'/reindex'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-sm btn-outline-warning" title="Retry text extraction">Reindex</button></form><?php endif; ?><?php if($row['route_status']==='unrouted'): ?><form method="post" action="<?= base_url('transaction-documents/documents/'.$row['id'].'/route'); ?>" class="d-inline"><?= csrf_field(); ?><input type="hidden" name="action" value="start"><button class="btn btn-sm btn-outline-primary" title="Start routing">Route</button></form><?php elseif($row['route_status']==='in_progress'): ?><?php if((int)($row['allow_approve']??0)===1): ?><form method="post" action="<?= base_url('transaction-documents/documents/'.$row['id'].'/route'); ?>" class="d-inline"><?= csrf_field(); ?><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-outline-primary" title="Approve current step">Approve</button></form><?php endif; ?><?php if((int)($row['allow_reject']??0)===1): ?><form method="post" action="<?= base_url('transaction-documents/documents/'.$row['id'].'/route'); ?>" class="d-inline"><?= csrf_field(); ?><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-outline-danger" title="Reject current step">Reject</button></form><?php endif; ?><?php endif; ?><?php endif; ?>
<?php $qr=session()->getFlashdata('tdms_document_qr_'.$row['id']); if($qr): ?><div class="mt-2"><img src="<?= esc($qr,'attr'); ?>" width="120" alt="Document verification QR code"></div><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="modal fade tdms-modal tdms-document-modal" id="documentViewModal" tabindex="-1" aria-labelledby="documentViewTitle" aria-hidden="true" data-file-base="<?= base_url('transaction-documents/documents'); ?>">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <div class="tdms-modal__header-main">
          <p class="tdms-modal__eyebrow">Document archive</p>
          <div class="tdms-modal__title-row">
            <h2 class="modal-title" id="documentViewTitle">Document details</h2>
            <div class="small text-secondary" id="documentViewStatus" aria-live="polite"></div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="documentViewLoading" class="text-secondary">Loading document details…</div>
        <div id="documentViewError" class="alert alert-danger" hidden></div>
        <div id="documentViewBody" hidden>
          <div class="tdms-doc-split">
            <div class="tdms-doc-split__left">
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Document metadata</h3>
                <dl class="row mb-0 small g-2">
                  <dt class="col-sm-4 text-secondary">Document type</dt><dd class="col-sm-8 mb-1" id="documentViewType"></dd>
                  <dt class="col-sm-4 text-secondary">Transaction</dt><dd class="col-sm-8 mb-1" id="documentViewTransaction"></dd>
                  <dt class="col-sm-4 text-secondary">File</dt><dd class="col-sm-8 mb-1" id="documentViewFile"></dd>
                  <dt class="col-sm-4 text-secondary">Stored</dt><dd class="col-sm-8 mb-0" id="documentViewCreated"></dd>
                </dl>
              </section>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Indexed contents</h3>
                <pre class="tdms-doc-contents text-wrap" id="documentViewContents"></pre>
                <p class="small text-secondary mb-0" id="documentViewExtractionStatus"></p>
              </section>
              <section class="tdms-panel">
                <h3 class="tdms-panel__title">Attached documents</h3>
                <ul class="list-group list-group-flush" id="documentViewAttachments"></ul>
              </section>
            </div>
            <div class="tdms-doc-split__right">
              <section class="tdms-preview-panel" id="documentViewPreviewPanel" aria-labelledby="documentViewPreviewTitle">
                <div class="tdms-preview-panel__header">
                  <h3 class="h6 mb-0 text-break" id="documentViewPreviewTitle">Document preview</h3>
                  <button class="btn btn-sm btn-outline-secondary" type="button" id="closeDocumentPreview" aria-label="Close preview" hidden><i class="fas fa-times" aria-hidden="true"></i></button>
                </div>
                <div class="tdms-preview-panel__body">
                  <div class="tdms-preview-empty" id="documentViewPreviewEmpty">
                    <i class="fas fa-file-alt tdms-preview-empty__icon" aria-hidden="true"></i>
                    <div class="fw-semibold text-dark mb-1">No document preview selected</div>
                    <div class="small">Select <strong>Preview</strong> on the file or an attachment on the left to display it here.</div>
                  </div>
                  <iframe id="documentViewPreviewFrame" class="tdms-preview-frame" title="Document preview" loading="lazy" referrerpolicy="no-referrer" hidden></iframe>
                </div>
              </section>
            </div>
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
<?= $this->section('javascript'); ?><script src="<?= base_url('assets/js/tdms-documents.js'); ?>?v=<?= is_file(FCPATH . 'assets/js/tdms-documents.js') ? (int) filemtime(FCPATH . 'assets/js/tdms-documents.js') : 1; ?>" defer></script><?= $this->endSection(); ?>
