<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<style>
.sig-pad { width: 100%; height: 140px; border: 1px dashed #94a3b8; border-radius: 6px; background: #fff; touch-action: none; }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$raw = json_decode((string) ($dept['raw_data_json'] ?? ''), true) ?: [];
$defaultChecklist = [
    'Business Permit & Official Receipt conspicuously displayed',
    'Actual line of business matches declared permit',
    'Floor area & occupancy match declared record',
    'Sanitary Permit / Health Certificates valid and displayed',
    'Fire Safety Inspection Certificate (FSIC) & extinguishers valid',
    'Building / Structural & Zoning compliance maintained',
];
$existingFindings = $dept['findings'] ?? [];
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Mobile / Tablet Field Execution &bull; <?= esc($dept['order_no']); ?></div>
            <h1 class="bp-header__title"><?= esc($officeName); ?></h1>
            <p class="bp-header__subtitle"><?= esc($dept['business_name']); ?> (Permit: <?= esc($dept['permit_no'] ?: 'N/A'); ?>)</p>
        </div>
        <div class="bp-header__actions">
            <a href="<?= base_url('business-permits/inspections/' . (int) $dept['order_id']); ?>" class="btn btn-outline-secondary">Back to Order</a>
        </div>
    </header>

    <form method="post" enctype="multipart/form-data" id="fieldInspectionForm" class="bp-card p-3">
        <?= csrf_field(); ?>
        <input type="hidden" name="inspector_signature" id="inspector_signature_input">
        <input type="hidden" name="rep_signature" id="rep_signature_input">

        <h2 class="bp-card__title mb-3">1. Actual vs. Declared Verification</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Actual Line of Business <span class="text-secondary">(Declared: <?= esc($dept['nature_of_business'] ?: '—'); ?>)</span></label>
                <input type="text" name="actual_line_of_business" class="form-control" value="<?= esc((string) ($dept['actual_line_of_business'] ?? $dept['nature_of_business'] ?? '')); ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">Actual Floor Area (sqm) <span class="text-secondary">(Decl: <?= esc((string) ($raw['floor_area'] ?? '—')); ?>)</span></label>
                <input type="number" step="0.01" name="actual_floor_area" class="form-control" value="<?= esc((string) ($dept['actual_floor_area'] ?? $raw['floor_area'] ?? '')); ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">Actual Employees <span class="text-secondary">(Decl: <?= esc((string) ($raw['employee_count'] ?? '—')); ?>)</span></label>
                <input type="number" name="actual_employees" class="form-control" value="<?= esc((string) ($dept['actual_employees'] ?? $raw['employee_count'] ?? '')); ?>">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="bp-card__title mb-0">2. Checklist &amp; Geotagged Findings</h2>
            <button type="button" class="btn btn-sm btn-outline-primary" id="captureGpsBtn">Capture GPS Coordinates</button>
        </div>
        <div id="checklistRows" class="vstack gap-3 mb-4">
            <?php
            $rows = $existingFindings !== [] ? $existingFindings : array_map(static fn ($item) => [
                'checklist_item' => $item, 'result' => 'PASSED', 'violation_code' => '', 'ordinance_reference' => '', 'finding_description' => '', 'latitude' => '', 'longitude' => '',
            ], $defaultChecklist);
            foreach ($rows as $idx => $row):
            ?>
                <div class="border rounded p-3 bg-light">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="checklist_item[]" class="form-control form-control-sm fw-semibold" value="<?= esc($row['checklist_item']); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <select name="result[]" class="form-select form-select-sm">
                                <option value="PASSED" <?= $row['result'] === 'PASSED' ? 'selected' : ''; ?>>Passed</option>
                                <option value="FAILED" <?= $row['result'] === 'FAILED' ? 'selected' : ''; ?>>Failed</option>
                                <option value="NA" <?= $row['result'] === 'NA' ? 'selected' : ''; ?>>N/A</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="file" name="finding_photos[<?= $idx; ?>]" accept="image/*" capture="environment" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="violation_code[]" class="form-control form-control-sm" placeholder="Violation Code" value="<?= esc((string) ($row['violation_code'] ?? '')); ?>">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="ordinance_reference[]" class="form-control form-control-sm" placeholder="Ordinance / Legal Reference" value="<?= esc((string) ($row['ordinance_reference'] ?? '')); ?>">
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="finding_description[]" class="form-control form-control-sm" placeholder="Specific finding / remarks" value="<?= esc((string) ($row['finding_description'] ?? '')); ?>">
                        </div>
                        <input type="hidden" name="latitude[]" class="js-lat" value="<?= esc((string) ($row['latitude'] ?? '')); ?>">
                        <input type="hidden" name="longitude[]" class="js-lng" value="<?= esc((string) ($row['longitude'] ?? '')); ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2 class="bp-card__title mb-3">3. Overall Assessment &amp; Digital Signatures</h2>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Department Overall Result</label>
                <select name="overall_result" class="form-select" required>
                    <option value="COMPLIANT" <?= ($dept['overall_result'] ?? '') === 'COMPLIANT' ? 'selected' : ''; ?>>Compliant</option>
                    <option value="NON_COMPLIANT" <?= ($dept['overall_result'] ?? '') === 'NON_COMPLIANT' ? 'selected' : ''; ?>>Non-Compliant</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">On-Site Business Representative Name</label>
                <input type="text" name="rep_name" class="form-control" value="<?= esc((string) ($dept['rep_name'] ?? '')); ?>" placeholder="Full name &amp; position">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Inspector General Remarks</label>
                <textarea name="remarks" class="form-control" rows="2"><?= esc((string) ($dept['remarks'] ?? '')); ?></textarea>
            </div>
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-semibold mb-0">Inspector Signature</label>
                    <button type="button" class="btn btn-link btn-sm p-0 js-clear-pad" data-pad="inspectorPad">Clear</button>
                </div>
                <canvas id="inspectorPad" class="sig-pad"></canvas>
            </div>
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-semibold mb-0">Business Representative Signature</label>
                    <button type="button" class="btn btn-link btn-sm p-0 js-clear-pad" data-pad="repPad">Clear</button>
                </div>
                <canvas id="repPad" class="sig-pad"></canvas>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary btn-lg">Submit Field Report</button>
        </div>
    </form>
</div>

<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce(); ?>>
document.addEventListener('DOMContentLoaded', function () {
    const setupPad = (id) => {
        const canvas = document.getElementById(id);
        const ctx = canvas.getContext('2d');
        canvas.width = canvas.offsetWidth || 360;
        canvas.height = 140;
        let drawing = false, hasInk = false;
        const pos = (e) => {
            const rect = canvas.getBoundingClientRect();
            const pt = e.touches ? e.touches[0] : e;
            return { x: pt.clientX - rect.left, y: pt.clientY - rect.top };
        };
        const start = (e) => { drawing = true; hasInk = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); e.preventDefault(); };
        const move = (e) => { if (!drawing) return; const p = pos(e); ctx.lineWidth = 2; ctx.lineCap = 'round'; ctx.lineTo(p.x, p.y); ctx.stroke(); e.preventDefault(); };
        const end = () => { drawing = false; };
        canvas.addEventListener('mousedown', start); canvas.addEventListener('mousemove', move); window.addEventListener('mouseup', end);
        canvas.addEventListener('touchstart', start, { passive: false }); canvas.addEventListener('touchmove', move, { passive: false }); canvas.addEventListener('touchend', end);
        return { clear: () => { ctx.clearRect(0, 0, canvas.width, canvas.height); hasInk = false; }, toDataUrl: () => hasInk ? canvas.toDataURL('image/png') : '' };
    };
    const pads = { inspectorPad: setupPad('inspectorPad'), repPad: setupPad('repPad') };
    document.querySelectorAll('.js-clear-pad').forEach((btn) => btn.addEventListener('click', () => pads[btn.dataset.pad]?.clear()));
    document.getElementById('fieldInspectionForm').addEventListener('submit', () => {
        document.getElementById('inspector_signature_input').value = pads.inspectorPad.toDataUrl();
        document.getElementById('rep_signature_input').value = pads.repPad.toDataUrl();
    });
    document.getElementById('captureGpsBtn')?.addEventListener('click', () => {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition((pos) => {
            document.querySelectorAll('.js-lat').forEach((el) => el.value = pos.coords.latitude.toFixed(7));
            document.querySelectorAll('.js-lng').forEach((el) => el.value = pos.coords.longitude.toFixed(7));
        });
    });
});
</script>
<?= $this->endSection(); ?>
