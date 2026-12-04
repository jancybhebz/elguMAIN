<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$ppmp     = is_array($ppmp ?? null) ? $ppmp : [];
$items    = is_array($ppmp['items'] ?? null) ? $ppmp['items'] : [];
$roleSlug = (string) ($roleSlug ?? '');
$status   = (string) ($ppmp['status'] ?? 'draft');

$badgeMap = [
    'draft'           => 'secondary',
    'submitted'       => 'warning',
    'budget_verified' => 'info',
    'approved'        => 'success',
    'consolidated'    => 'primary',
];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; <?= esc(strtoupper((string) ($ppmp['plan_type'] ?? 'indicative'))); ?> PPMP (v<?= (int) ($ppmp['version'] ?? 1); ?>)</div>
            <h1 class="app-header__title">
                <?= esc($ppmp['ppmp_no']); ?>
                <span class="badge bg-<?= $badgeMap[$status] ?? 'secondary'; ?> fs-6 align-middle ms-2"><?= esc(ucwords(str_replace('_', ' ', $status))); ?></span>
            </h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Back to List</a>
            <a class="btn btn-outline-success" href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/export-excel'); ?>">Export Excel (.xlsx)</a>
            <a class="btn btn-outline-danger" href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/export-pdf'); ?>" target="_blank">Print NGPA PDF</a>
            <?php if ($status === 'draft' && in_array($roleSlug, ['administrator', 'end_user', 'dept_head'], true)): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/edit'); ?>">Edit Draft</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><strong>Office / End-User Unit:</strong><br><?= esc(($ppmp['office_code'] ? $ppmp['office_code'] . ' — ' : '') . ($ppmp['office_name'] ?? '')); ?></div>
                <div class="col-md-2"><strong>Fiscal Year:</strong><br><?= esc((string) $ppmp['fiscal_year']); ?></div>
                <div class="col-md-3"><strong>Market Scoping Ref.:</strong><br><?= esc($ppmp['market_scoping_ref'] ?: '—'); ?></div>
                <div class="col-md-3">
                    <strong>Market Scoping Attachment:</strong><br>
                    <?php if (! empty($ppmp['market_scoping_file'])): ?>
                        <a href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/scoping-file'); ?>" target="_blank">View Attached Checklist</a>
                    <?php else: ?>
                        <span class="text-muted">None uploaded</span>
                    <?php endif; ?>
                </div>
                <div class="col-md-3"><strong>Prepared By:</strong><br><?= esc($ppmp['prepared_by_name'] ?: '—'); ?> <?= $ppmp['prepared_date'] ? '(' . esc($ppmp['prepared_date']) . ')' : ''; ?></div>
                <div class="col-md-3"><strong>Submitted By:</strong><br><?= esc($ppmp['submitted_by_name'] ?: '—'); ?> <?= $ppmp['submitted_date'] ? '(' . esc($ppmp['submitted_date']) . ')' : ''; ?></div>
                <div class="col-md-3"><strong>Budget Verified By:</strong><br><?= esc($ppmp['verified_by_name'] ?: '—'); ?> <?= $ppmp['verified_date'] ? '(' . esc($ppmp['verified_date']) . ')' : ''; ?></div>
                <div class="col-md-3"><strong>Approved By (HoPE):</strong><br><?= esc($ppmp['approved_by_name'] ?: '—'); ?> <?= $ppmp['approved_date'] ? '(' . esc($ppmp['approved_date']) . ')' : ''; ?></div>
                <?php if (! empty($ppmp['remarks'])): ?>
                    <div class="col-12"><strong>Remarks:</strong> <?= esc($ppmp['remarks']); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">12-Column NGPA Line Items</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>1. Description &amp; Objective</th>
                            <th>2. Type</th>
                            <th>3. Qty &amp; Size</th>
                            <th>4. Mode</th>
                            <th class="text-center">5. Pre-Proc</th>
                            <th class="text-center">6. Start</th>
                            <th class="text-center">7. End</th>
                            <th class="text-center">8. Delivery</th>
                            <th>9. Source of Funds</th>
                            <th class="text-end">10. Est. Budget</th>
                            <th>11. Supporting Docs</th>
                            <th>12. Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= esc($item['project_description']); ?></td>
                                <td><?= esc($item['project_type']); ?></td>
                                <td><?= esc($item['quantity_size']); ?></td>
                                <td><?= esc($item['procurement_mode']); ?></td>
                                <td class="text-center"><?= ! empty($item['pre_proc_conference']) ? 'Yes' : 'No'; ?></td>
                                <td class="text-center"><?= esc($item['start_procurement']); ?></td>
                                <td class="text-center"><?= esc($item['end_procurement']); ?></td>
                                <td class="text-center"><?= esc($item['delivery_period']); ?></td>
                                <td><?= esc($item['source_of_funds']); ?></td>
                                <td class="text-end fw-semibold">&#8369;<?= esc(number_format((float) $item['estimated_budget'], 2)); ?></td>
                                <td>
                                    <?= esc($item['supporting_docs'] ?: '—'); ?>
                                    <?php if (! empty($item['market_scoping_id']) && ! empty($item['scoping_attachment_file'])): ?>
                                        <br><a class="small" href="<?= base_url('procurement/ppmp/market-scoping/' . (int) $item['market_scoping_id'] . '/file'); ?>" target="_blank">View Scoping File</a>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($item['remarks'] ?: '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="9" class="text-end fw-bold">TOTAL ESTIMATED BUDGET (PhP):</td>
                            <td class="text-end fw-bold">&#8369;<?= esc(number_format((float) ($ppmp['total_budget'] ?? 0), 2)); ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Workflow Actions</div>
        <div class="card-body d-flex flex-wrap gap-2 align-items-center">
            <?php if ($status === 'draft' && in_array($roleSlug, ['administrator', 'end_user', 'dept_head'], true)): ?>
                <form method="post" action="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/submit'); ?>" data-confirm="Submit this PPMP for Budget Officer verification?">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-warning">Submit PPMP</button>
                </form>
            <?php endif; ?>

            <?php if ($status === 'submitted' && in_array($roleSlug, ['administrator', 'budget_officer'], true)): ?>
                <form method="post" action="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/verify-budget'); ?>" class="d-flex gap-2" data-confirm="Confirm source of funds and budget ceiling verification?">
                    <?= csrf_field(); ?>
                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Budget verification remarks (optional)">
                    <button type="submit" class="btn btn-info text-white text-nowrap">Verify Budget</button>
                </form>
            <?php endif; ?>

            <?php if ($status === 'budget_verified' && in_array($roleSlug, ['administrator', 'hope'], true)): ?>
                <form method="post" action="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/approve'); ?>" data-confirm="Approve this PPMP as Head of Procuring Entity (HoPE)?">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-success">Approve PPMP (HoPE)</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($status, ['submitted', 'budget_verified'], true) && in_array($roleSlug, ['administrator', 'budget_officer', 'hope', 'bac_secretariat'], true)): ?>
                <form method="post" action="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/return'); ?>" class="d-flex gap-2" data-confirm="Return this PPMP to draft for correction?">
                    <?= csrf_field(); ?>
                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Reason for return">
                    <button type="submit" class="btn btn-outline-danger text-nowrap">Return to Draft</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($status, ['approved', 'consolidated'], true) && in_array($roleSlug, ['administrator', 'end_user', 'dept_head', 'bac_secretariat'], true)): ?>
                <form method="post" action="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/clone-revision'); ?>" class="d-flex gap-2" data-confirm="Clone this approved PPMP into a new draft revision (for Supplemental Budget / realignment)?">
                    <?= csrf_field(); ?>
                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Supplemental Budget / Revision reason">
                    <button type="submit" class="btn btn-outline-primary text-nowrap">Clone Revision (v<?= (int) $ppmp['version'] + 1; ?>)</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
