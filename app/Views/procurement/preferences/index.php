<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$settings      = is_array($settings ?? null) ? $settings : [];
$hasTemplate   = (bool) ($hasTemplate ?? false);
$templateMtime = $templateMtime ?? null;
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Procurement Configuration</div>
            <h1 class="app-header__title">PPMP &amp; APP Preferences</h1>
        </div>
        <div class="app-header__actions d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">PPMP List</a>
            <a class="btn btn-outline-primary" href="<?= base_url('procurement/app'); ?>">APP Consolidation</a>
        </div>
    </header>

    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">General &amp; Numbering</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#signatories" type="button" role="tab">Signatories &amp; Header</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#catalogs" type="button" role="tab">NGPA Catalogs</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#exports" type="button" role="tab">Export &amp; Templates</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="general" role="tabpanel">
            <form method="post" action="<?= base_url('procurement/preferences/save'); ?>" class="card">
                <?= csrf_field(); ?>
                <div class="card-header fw-semibold">General &amp; Numbering Rules</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="ppmp_no_prefix">PPMP No. Prefix</label>
                            <input type="text" class="form-control" id="ppmp_no_prefix" name="ppmp_no_prefix" value="<?= esc((string) ($settings['ppmp_no_prefix'] ?? 'PPMP'), 'attr'); ?>" maxlength="15" required>
                            <div class="form-text">Format: <code>{PREFIX}-{FY}-{OFFICE}-{SEQ}</code></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="ppmp_seq_digits">Sequence Zero-Padding Digits</label>
                            <select class="form-select" id="ppmp_seq_digits" name="ppmp_seq_digits">
                                <?php foreach ([2, 3, 4, 5] as $d): ?>
                                    <option value="<?= $d; ?>"<?= ((int) ($settings['ppmp_seq_digits'] ?? 3) === $d) ? ' selected' : ''; ?>><?= $d; ?> digits (e.g. <?= str_pad('1', $d, '0', STR_PAD_LEFT); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="max_upload_mb">Max Scoping Attachment Size (MB)</label>
                            <input type="number" class="form-control" id="max_upload_mb" name="max_upload_mb" min="1" max="50" value="<?= esc((string) ($settings['max_upload_mb'] ?? '10'), 'attr'); ?>" required>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="require_market_scoping_file" name="require_market_scoping_file" value="1"<?= (($settings['require_market_scoping_file'] ?? '0') === '1') ? ' checked' : ''; ?>>
                                <label class="form-check-label" for="require_market_scoping_file">
                                    Strictly require uploaded Market Scoping Checklist file on PPMP submission (in addition to reference number)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Save General Preferences</button>
                </div>
            </form>
        </div>

        <div class="tab-pane fade" id="signatories" role="tabpanel">
            <form method="post" action="<?= base_url('procurement/preferences/save'); ?>" class="card">
                <?= csrf_field(); ?>
                <div class="card-header fw-semibold">LGU Header &amp; Default Signatory Blocks</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="lgu_header_name">LGU Header Name (Overrides System Name)</label>
                            <input type="text" class="form-control" id="lgu_header_name" name="lgu_header_name" value="<?= esc((string) ($settings['lgu_header_name'] ?? ''), 'attr'); ?>" placeholder="Leave blank to use System Preferences application name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="default_budget_officer_name">Default LGU Budget Officer Name</label>
                            <input type="text" class="form-control" id="default_budget_officer_name" name="default_budget_officer_name" value="<?= esc((string) ($settings['default_budget_officer_name'] ?? ''), 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="default_hope_name">Default HoPE / Local Chief Executive</label>
                            <input type="text" class="form-control" id="default_hope_name" name="default_hope_name" value="<?= esc((string) ($settings['default_hope_name'] ?? ''), 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="default_hope_title">Default HoPE Title</label>
                            <input type="text" class="form-control" id="default_hope_title" name="default_hope_title" value="<?= esc((string) ($settings['default_hope_title'] ?? 'Local Chief Executive (HoPE)'), 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bac_chairperson_name">BAC Chairperson Name (APP)</label>
                            <input type="text" class="form-control" id="bac_chairperson_name" name="bac_chairperson_name" value="<?= esc((string) ($settings['bac_chairperson_name'] ?? ''), 'attr'); ?>">
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Save Signatory Defaults</button>
                </div>
            </form>
        </div>

        <div class="tab-pane fade" id="catalogs" role="tabpanel">
            <form method="post" action="<?= base_url('procurement/preferences/save'); ?>" class="card">
                <?= csrf_field(); ?>
                <div class="card-header fw-semibold">Customizable NGPA Dropdowns (One Entry Per Line)</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="procurement_modes">Col 4: Modes of Procurement</label>
                            <textarea class="form-control" id="procurement_modes" name="procurement_modes" rows="10" required><?= esc(implode("\n", (array) ($settings['procurement_modes'] ?? []))); ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fund_sources">Col 9: Sources of Funds</label>
                            <textarea class="form-control" id="fund_sources" name="fund_sources" rows="10" required><?= esc(implode("\n", (array) ($settings['fund_sources'] ?? []))); ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="supporting_doc_types">Col 11: Supporting Document Types</label>
                            <textarea class="form-control" id="supporting_doc_types" name="supporting_doc_types" rows="10" required><?= esc(implode("\n", (array) ($settings['supporting_doc_types'] ?? []))); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Save NGPA Catalogs</button>
                </div>
            </form>
        </div>

        <div class="tab-pane fade" id="exports" role="tabpanel">
            <div class="row g-4">
                <div class="col-md-6">
                    <form method="post" action="<?= base_url('procurement/preferences/save'); ?>" class="card h-100">
                        <?= csrf_field(); ?>
                        <div class="card-header fw-semibold">PDF Print Layout (Dompdf)</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="pdf_paper_size">Paper Size</label>
                                <select class="form-select" id="pdf_paper_size" name="pdf_paper_size">
                                    <?php foreach (['legal' => 'Legal (8.5" x 14")', 'a4' => 'A4', 'letter' => 'Letter (8.5" x 11")'] as $val => $lbl): ?>
                                        <option value="<?= esc($val, 'attr'); ?>"<?= (($settings['pdf_paper_size'] ?? 'legal') === $val) ? ' selected' : ''; ?>><?= esc($lbl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pdf_orientation">Orientation</label>
                                <select class="form-select" id="pdf_orientation" name="pdf_orientation">
                                    <option value="landscape"<?= (($settings['pdf_orientation'] ?? 'landscape') === 'landscape') ? ' selected' : ''; ?>>Landscape (Recommended for 12-Column Form)</option>
                                    <option value="portrait"<?= (($settings['pdf_orientation'] ?? 'landscape') === 'portrait') ? ' selected' : ''; ?>>Portrait</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-footer text-end">
                            <button type="submit" class="btn btn-primary">Save Print Preferences</button>
                        </div>
                    </form>
                </div>

                <div class="col-md-6">
                    <form method="post" action="<?= base_url('procurement/preferences/upload-template'); ?>" enctype="multipart/form-data" class="card h-100">
                        <?= csrf_field(); ?>
                        <div class="card-header fw-semibold">Official GPPB Excel Template Override</div>
                        <div class="card-body">
                            <p class="small text-muted">
                                When present at <code>writable/templates/NGPA_PPMP_Template.xlsx</code>, Excel exports load your custom template instead of generating a default workbook.
                            </p>
                            <div class="alert alert-<?= $hasTemplate ? 'success' : 'secondary'; ?> py-2">
                                Status: <strong><?= $hasTemplate ? 'Custom Template Active' : 'Using Built-in 12-Column Generator'; ?></strong>
                                <?php if ($hasTemplate && $templateMtime): ?>
                                    <div class="small">Last updated: <?= esc($templateMtime); ?></div>
                                <?php endif; ?>
                            </div>
                            <label class="form-label" for="ngpa_excel_template">Upload Custom <code>NGPA_PPMP_Template.xlsx</code></label>
                            <input type="file" class="form-control" id="ngpa_excel_template" name="ngpa_excel_template" accept=".xlsx" required>
                        </div>
                        <div class="card-footer text-end">
                            <button type="submit" class="btn btn-outline-primary">Upload .xlsx Template</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
