<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?= $this->include('tdms/_nav'); ?>

<?php $workflowScriptPath = FCPATH . 'assets/js/tdms-workflow.js'; ?>

<?php
    $activeRequests = array_values(array_filter($requestTypes, static fn($type) => (int) $type['active'] === 1));
    $activeDocuments = array_values(array_filter($documentTypes, static fn($type) => (int) $type['active'] === 1));
?>
<section class="tdms-workflow" aria-labelledby="workflowTitle">
    <header class="tdms-workflow__header">
        <div><p class="tdms-workflow__eyebrow">TRANSACTION AND DOCUMENT ROUTING</p><h1 id="workflowTitle">Routing workflow designer</h1></div>
        <div class="tdms-workflow__header-actions"><span class="tdms-workflow__save-state" id="workflowSaveState" aria-live="polite"></span><button class="btn btn-outline-primary" type="button" id="addWorkflowStep"><i class="fas fa-plus" aria-hidden="true"></i> Add step</button></div>
    </header>

    <form method="post" action="<?= base_url('transaction-documents/workflow'); ?>" id="workflowForm" class="tdms-workflow__form" data-step-limit="30">
        <?= csrf_field(); ?>
        <div class="tdms-workflow__layout">
            <section class="tdms-workflow__editor" aria-labelledby="workflowStepsTitle">
                <div class="tdms-workflow__section-heading"><h2 id="workflowStepsTitle">Review steps</h2><span class="tdms-workflow__count" id="workflowStepCount" aria-live="polite"></span></div>
                <div class="tdms-workflow__steps" id="workflowSteps">
                    <?php foreach ($steps as $index => $step): ?>
                        <?php $currentRequestType = (string) ($step['request_type'] ?? ''); $currentDocumentType = (string) ($step['document_type'] ?? ''); ?>
                        <article class="tdms-workflow-step" data-workflow-step>
                            <div class="tdms-workflow-step__marker" aria-hidden="true"><span data-step-number><?= $index + 1; ?></span></div>
                            <div class="tdms-workflow-step__body">
                                <div class="tdms-workflow-step__topline"><span class="tdms-workflow-step__label">STEP <span data-step-label><?= $index + 1; ?></span></span><div class="tdms-workflow-step__actions"><button class="btn btn-sm btn-light workflow-move-up" type="button" title="Move step up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button><button class="btn btn-sm btn-light workflow-move-down" type="button" title="Move step down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button><button class="btn btn-sm btn-light text-danger workflow-remove" type="button" title="Remove step"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></div></div>
                                <div class="row g-3">
                                    <div class="col-12 col-lg-6"><label class="form-label" data-label-for="name">Step name</label><input class="form-control" data-field="name" name="step_name[]" value="<?= esc($step['step_name'], 'attr'); ?>" maxlength="120" required></div>
                                    <div class="col-12 col-lg-6"><label class="form-label" data-label-for="office">Office</label><select class="form-select" data-field="office" name="office_id[]"><option value="">Any office</option><?php foreach ($offices as $office): ?><option value="<?= (int) $office['id']; ?>" <?= (int) $step['office_id'] === (int) $office['id'] ? 'selected' : ''; ?>><?= esc($office['office_name']); ?></option><?php endforeach; ?></select></div>
                                    <div class="col-12 col-lg-6"><label class="form-label" data-label-for="role">Role</label><select class="form-select" data-field="role" name="role_id[]"><option value="">Any role</option><?php foreach ($roles as $role): ?><option value="<?= (int) $role['id']; ?>" <?= (int) $step['role_id'] === (int) $role['id'] ? 'selected' : ''; ?>><?= esc($role['role_name']); ?></option><?php endforeach; ?></select></div>
                                    <div class="col-12 col-lg-6"><label class="form-label" data-label-for="requestType">Transaction request type</label><select class="form-select" data-field="requestType" name="request_type[]"><option value="">Any request type</option><?php foreach ($requestTypes as $type): ?><option value="<?= esc($type['name'], 'attr'); ?>" <?= $currentRequestType === $type['name'] ? 'selected' : ''; ?> <?= (int) $type['active'] !== 1 && $currentRequestType !== $type['name'] ? 'disabled' : ''; ?>><?= esc($type['name']); ?><?= (int) $type['active'] !== 1 ? ' (inactive)' : ''; ?></option><?php endforeach; ?></select></div>
                                    <div class="col-12 col-lg-6"><label class="form-label" data-label-for="documentType">Document type</label><select class="form-select" data-field="documentType" name="document_type[]"><option value="">Any document type</option><?php foreach ($documentTypes as $type): ?><option value="<?= esc($type['name'], 'attr'); ?>" <?= $currentDocumentType === $type['name'] ? 'selected' : ''; ?> <?= (int) $type['active'] !== 1 && $currentDocumentType !== $type['name'] ? 'disabled' : ''; ?>><?= esc($type['name']); ?><?= (int) $type['active'] !== 1 ? ' (inactive)' : ''; ?></option><?php endforeach; ?></select></div>
                                    <div class="col-12"><fieldset><legend class="form-label mb-2">Reviewer actions</legend><div class="d-flex flex-wrap gap-3"><div class="form-check"><input type="hidden" data-action-value="allowApprove" name="allow_approve[]" value="<?= (int) ($step['allow_approve'] ?? 1) === 1 ? '1' : '0'; ?>"><input class="form-check-input" type="checkbox" data-field="allowApprove" data-label-for="allowApprove" id="workflow-step-<?= $index + 1; ?>-allowApprove" <?= (int) ($step['allow_approve'] ?? 1) === 1 ? 'checked' : ''; ?>><label class="form-check-label" for="workflow-step-<?= $index + 1; ?>-allowApprove">Approve</label></div><div class="form-check"><input type="hidden" data-action-value="allowReject" name="allow_reject[]" value="<?= (int) ($step['allow_reject'] ?? 1) === 1 ? '1' : '0'; ?>"><input class="form-check-input" type="checkbox" data-field="allowReject" data-label-for="allowReject" id="workflow-step-<?= $index + 1; ?>-allowReject" <?= (int) ($step['allow_reject'] ?? 1) === 1 ? 'checked' : ''; ?>><label class="form-check-label" for="workflow-step-<?= $index + 1; ?>-allowReject">Reject</label></div></div></fieldset></div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    <div class="tdms-workflow__empty" id="workflowEmptyState" <?= $steps !== [] ? 'hidden' : ''; ?>><span class="tdms-workflow__empty-icon" aria-hidden="true"><i class="fas fa-route"></i></span><p>No review steps configured</p></div>
                </div>
                <div class="tdms-workflow__footer"><button class="btn btn-outline-primary" type="button" id="addWorkflowStepBottom"><i class="fas fa-plus" aria-hidden="true"></i> Add step</button><button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> Save workflow</button></div>
            </section>

            <aside class="tdms-workflow-preview" aria-labelledby="workflowPreviewTitle">
                <div class="tdms-workflow-preview__header"><div><p class="tdms-workflow__eyebrow">LIVE PREVIEW</p><h2 id="workflowPreviewTitle">Route preview</h2></div><span class="tdms-workflow-preview__count" id="workflowPreviewCount" aria-live="polite"></span></div>
                <label for="workflowPreviewRequestType" class="form-label">Transaction request type</label>
                <select class="form-select mb-3" id="workflowPreviewRequestType"><option value="__unlinked__">Unlinked document</option><?php foreach ($requestTypes as $type): ?><option value="<?= esc($type['name'], 'attr'); ?>"><?= esc($type['name']); ?><?= (int) $type['active'] !== 1 ? ' (inactive)' : ''; ?></option><?php endforeach; ?></select>
                <label for="workflowPreviewDocumentType" class="form-label">Document type</label>
                <select class="form-select" id="workflowPreviewDocumentType"><option value="">Select a document type</option><?php foreach ($documentTypes as $type): ?><option value="<?= esc($type['name'], 'attr'); ?>"><?= esc($type['name']); ?><?= (int) $type['active'] !== 1 ? ' (inactive)' : ''; ?></option><?php endforeach; ?></select>
                <ol class="tdms-workflow-preview__list" id="workflowPreviewList"></ol>
                <p class="tdms-workflow-preview__empty" id="workflowPreviewEmpty" hidden>No steps apply to this transaction and document type.</p>
            </aside>
        </div>
    </form>
</section>

<template id="workflowStepTemplate">
    <article class="tdms-workflow-step" data-workflow-step>
        <div class="tdms-workflow-step__marker" aria-hidden="true"><span data-step-number></span></div>
        <div class="tdms-workflow-step__body">
            <div class="tdms-workflow-step__topline"><span class="tdms-workflow-step__label">STEP <span data-step-label></span></span><div class="tdms-workflow-step__actions"><button class="btn btn-sm btn-light workflow-move-up" type="button" title="Move step up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button><button class="btn btn-sm btn-light workflow-move-down" type="button" title="Move step down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button><button class="btn btn-sm btn-light text-danger workflow-remove" type="button" title="Remove step"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></div></div>
            <div class="row g-3">
                <div class="col-12 col-lg-6"><label class="form-label" data-label-for="name">Step name</label><input class="form-control" data-field="name" name="step_name[]" maxlength="120" required></div>
                <div class="col-12 col-lg-6"><label class="form-label" data-label-for="office">Office</label><select class="form-select" data-field="office" name="office_id[]"><option value="">Any office</option><?php foreach ($offices as $office): ?><option value="<?= (int) $office['id']; ?>"><?= esc($office['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-12 col-lg-6"><label class="form-label" data-label-for="role">Role</label><select class="form-select" data-field="role" name="role_id[]"><option value="">Any role</option><?php foreach ($roles as $role): ?><option value="<?= (int) $role['id']; ?>"><?= esc($role['role_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-12 col-lg-6"><label class="form-label" data-label-for="requestType">Transaction request type</label><select class="form-select" data-field="requestType" name="request_type[]"><option value="">Any request type</option><?php foreach ($activeRequests as $type): ?><option value="<?= esc($type['name'], 'attr'); ?>"><?= esc($type['name']); ?></option><?php endforeach; ?></select></div>
      <div class="col-12 col-lg-6"><label class="form-label" data-label-for="documentType">Document type</label><select class="form-select" data-field="documentType" name="document_type[]"><option value="">Any document type</option><?php foreach ($activeDocuments as $type): ?><option value="<?= esc($type['name'], 'attr'); ?>"><?= esc($type['name']); ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><fieldset><legend class="form-label mb-2">Reviewer actions</legend><div class="d-flex flex-wrap gap-3"><div class="form-check"><input type="hidden" data-action-value="allowApprove" name="allow_approve[]" value="1"><input class="form-check-input" type="checkbox" data-field="allowApprove" data-label-for="allowApprove" checked><label class="form-check-label" for="workflow-step-new-allowApprove">Approve</label></div><div class="form-check"><input type="hidden" data-action-value="allowReject" name="allow_reject[]" value="1"><input class="form-check-input" type="checkbox" data-field="allowReject" data-label-for="allowReject" checked><label class="form-check-label" for="workflow-step-new-allowReject">Reject</label></div></div></fieldset></div>
            </div>
        </div>
    </article>
</template>

<?= $this->endSection(); ?>
<?= $this->section('styles'); ?><link href="<?= base_url('assets/css/tdms-workflow.css'); ?>" rel="stylesheet"><?= $this->endSection(); ?>
<?= $this->section('javascript'); ?><script src="<?= base_url('assets/js/tdms-workflow.js'); ?>?v=<?= is_file($workflowScriptPath) ? (int) filemtime($workflowScriptPath) : 1; ?>" defer></script><?= $this->endSection(); ?>
