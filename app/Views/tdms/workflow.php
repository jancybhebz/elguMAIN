<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?= $this->include('tdms/_nav'); ?>

<section class="tdms-workflow" aria-labelledby="workflowTitle">
    <header class="tdms-workflow__header">
        <div>
            <p class="tdms-workflow__eyebrow">DOCUMENT ROUTING</p>
            <h1 id="workflowTitle">Routing workflow designer</h1>
        </div>
        <div class="tdms-workflow__header-actions">
            <span class="tdms-workflow__save-state" id="workflowSaveState" aria-live="polite"></span>
            <button class="btn btn-outline-primary" type="button" id="addWorkflowStep">
                <i class="fas fa-plus" aria-hidden="true"></i>
                <span>Add step</span>
            </button>
        </div>
    </header>

    <form method="post" action="<?= base_url('transaction-documents/workflow'); ?>" id="workflowForm" class="tdms-workflow__form" data-step-limit="30">
        <?= csrf_field(); ?>
        <div class="tdms-workflow__layout">
            <section class="tdms-workflow__editor" aria-labelledby="workflowStepsTitle">
                <div class="tdms-workflow__section-heading">
                    <div>
                        <h2 id="workflowStepsTitle">Review steps</h2>
                    </div>
                    <span class="tdms-workflow__count" id="workflowStepCount" aria-live="polite"></span>
                </div>

                <div class="tdms-workflow__steps" id="workflowSteps">
                    <?php foreach ($steps as $index => $step): ?>
                        <article class="tdms-workflow-step" data-workflow-step>
                            <div class="tdms-workflow-step__marker" aria-hidden="true"><span data-step-number><?= $index + 1; ?></span></div>
                            <div class="tdms-workflow-step__body">
                                <div class="tdms-workflow-step__topline">
                                    <span class="tdms-workflow-step__label">STEP <span data-step-label><?= $index + 1; ?></span></span>
                                    <div class="tdms-workflow-step__actions">
                                        <button class="btn btn-sm btn-light workflow-move-up" type="button" title="Move step up" aria-label="Move step <?= $index + 1; ?> up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                                        <button class="btn btn-sm btn-light workflow-move-down" type="button" title="Move step down" aria-label="Move step <?= $index + 1; ?> down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
                                        <button class="btn btn-sm btn-light text-danger workflow-remove" type="button" title="Remove step" aria-label="Remove step <?= $index + 1; ?>"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label" for="workflow-step-<?= $index + 1; ?>-name" data-label-for="name">Step name</label>
                                        <input class="form-control" id="workflow-step-<?= $index + 1; ?>-name" data-field="name" name="step_name[]" value="<?= esc($step['step_name'], 'attr'); ?>" maxlength="120" required>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label" for="workflow-step-<?= $index + 1; ?>-office" data-label-for="office">Office</label>
                                        <select class="form-select" id="workflow-step-<?= $index + 1; ?>-office" data-field="office" name="office_id[]">
                                            <option value="">Any office</option>
                                            <?php foreach ($offices as $office): ?>
                                                <option value="<?= (int) $office['id']; ?>" <?= (int) $step['office_id'] === (int) $office['id'] ? 'selected' : ''; ?>><?= esc($office['office_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label" for="workflow-step-<?= $index + 1; ?>-role" data-label-for="role">Role</label>
                                        <select class="form-select" id="workflow-step-<?= $index + 1; ?>-role" data-field="role" name="role_id[]">
                                            <option value="">Any role</option>
                                            <?php foreach ($roles as $role): ?>
                                                <option value="<?= (int) $role['id']; ?>" <?= (int) $step['role_id'] === (int) $role['id'] ? 'selected' : ''; ?>><?= esc($role['role_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label" for="workflow-step-<?= $index + 1; ?>-type" data-label-for="type">Document type</label>
                                        <input class="form-control" id="workflow-step-<?= $index + 1; ?>-type" data-field="type" name="document_type[]" value="<?= esc($step['document_type'] ?? '', 'attr'); ?>" maxlength="100" placeholder="All document types" list="workflowDocumentTypes">
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    <div class="tdms-workflow__empty" id="workflowEmptyState" <?= $steps !== [] ? 'hidden' : ''; ?>>
                        <span class="tdms-workflow__empty-icon" aria-hidden="true"><i class="fas fa-route"></i></span>
                        <p>No review steps configured</p>
                    </div>
                </div>

                <div class="tdms-workflow__footer">
                    <button class="btn btn-outline-primary" type="button" id="addWorkflowStepBottom"><i class="fas fa-plus" aria-hidden="true"></i> Add step</button>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> Save workflow</button>
                </div>
            </section>

            <aside class="tdms-workflow-preview" aria-labelledby="workflowPreviewTitle">
                <div class="tdms-workflow-preview__header">
                    <div>
                        <p class="tdms-workflow__eyebrow">LIVE PREVIEW</p>
                        <h2 id="workflowPreviewTitle">Route preview</h2>
                    </div>
                    <span class="tdms-workflow-preview__count" id="workflowPreviewCount" aria-live="polite"></span>
                </div>
                <label for="workflowPreviewType" class="form-label">Document type</label>
                <select class="form-select" id="workflowPreviewType">
                    <option value="">Shared steps only</option>
                    <?php
                        $previewTypeNames = array_values(array_unique(array_filter(array_merge(array_column($documentTypes, 'name'), array_column($steps, 'document_type')))));
                        sort($previewTypeNames, SORT_NATURAL | SORT_FLAG_CASE);
                    ?>
                    <?php foreach ($previewTypeNames as $previewTypeName): ?>
                        <option value="<?= esc($previewTypeName, 'attr'); ?>"><?= esc($previewTypeName); ?></option>
                    <?php endforeach; ?>
                </select>
                <ol class="tdms-workflow-preview__list" id="workflowPreviewList"></ol>
                <p class="tdms-workflow-preview__empty" id="workflowPreviewEmpty" hidden>No steps apply to this document type.</p>
            </aside>
        </div>

        <datalist id="workflowDocumentTypes">
            <?php foreach ($previewTypeNames as $previewTypeName): ?>
                <option value="<?= esc($previewTypeName, 'attr'); ?>"></option>
            <?php endforeach; ?>
        </datalist>
    </form>
</section>

<template id="workflowStepTemplate">
    <article class="tdms-workflow-step" data-workflow-step>
        <div class="tdms-workflow-step__marker" aria-hidden="true"><span data-step-number></span></div>
        <div class="tdms-workflow-step__body">
            <div class="tdms-workflow-step__topline">
                <span class="tdms-workflow-step__label">STEP <span data-step-label></span></span>
                <div class="tdms-workflow-step__actions">
                    <button class="btn btn-sm btn-light workflow-move-up" type="button" title="Move step up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                    <button class="btn btn-sm btn-light workflow-move-down" type="button" title="Move step down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
                    <button class="btn btn-sm btn-light text-danger workflow-remove" type="button" title="Remove step"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <label class="form-label" data-label-for="name">Step name</label>
                    <input class="form-control" data-field="name" name="step_name[]" maxlength="120" required>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" data-label-for="office">Office</label>
                    <select class="form-select" data-field="office" name="office_id[]">
                        <option value="">Any office</option>
                        <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id']; ?>"><?= esc($office['office_name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" data-label-for="role">Role</label>
                    <select class="form-select" data-field="role" name="role_id[]">
                        <option value="">Any role</option>
                        <?php foreach ($roles as $role): ?><option value="<?= (int) $role['id']; ?>"><?= esc($role['role_name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" data-label-for="type">Document type</label>
                    <input class="form-control" data-field="type" name="document_type[]" maxlength="100" placeholder="All document types" list="workflowDocumentTypes">
                </div>
            </div>
        </div>
    </article>
</template>

<?= $this->endSection(); ?>
<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/tdms-workflow.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script src="<?= base_url('assets/js/tdms-workflow.js'); ?>" defer></script>
<?= $this->endSection(); ?>
