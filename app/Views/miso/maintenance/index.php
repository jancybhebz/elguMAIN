<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $lk = $lookups ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div><div class="app-eyebrow">Preventive Maintenance &amp; Infrastructure</div><h1 class="app-header__title">Maintenance Plans, Network Incidents &amp; Remote Logs</h1></div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoPmPlanModal">New PM Plan</button>
            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#misoNetIncidentModal">Log Network Incident</button>
            <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#misoRemoteModal">Log Remote Session</button>
        </div>
    </header>
    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Maintenance Plans</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Code</th><th>Title</th><th>Freq</th><th>Next Run</th></tr></thead><tbody>
            <?php foreach (($plans ?? []) as $p): ?>
                <tr><td><?= esc($p['plan_code']); ?></td><td><?= esc($p['title']); ?></td><td><?= esc($p['frequency']); ?></td><td><?= esc($p['next_run_date']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Generated Work Orders</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>WO No.</th><th>Plan</th><th>Due</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach (($workOrders ?? []) as $w): ?>
                <tr>
                    <td><?= esc($w['work_order_no']); ?></td>
                    <td><?= esc($w['plan_title'] ?? '—'); ?></td>
                    <td><?= esc($w['due_date']); ?></td>
                    <td><span class="badge bg-<?= $w['status'] === 'completed' ? 'success' : 'info text-dark'; ?>"><?= esc($w['status']); ?></span></td>
                    <td><?php if ($w['status'] !== 'completed'): ?><button class="btn btn-sm btn-outline-success miso-complete-wo" data-id="<?= (int) $w['id']; ?>">Complete</button><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Network &amp; Infrastructure Incidents</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Code</th><th>Type</th><th>Title</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach (($incidents ?? []) as $i): ?>
                <tr>
                    <td><?= esc($i['incident_code']); ?></td>
                    <td><?= esc($i['infra_type']); ?></td>
                    <td><?= esc($i['title']); ?></td>
                    <td><span class="badge bg-<?= $i['status'] === 'resolved' ? 'success' : 'danger'; ?>"><?= esc($i['status']); ?></span></td>
                    <td><?php if ($i['status'] !== 'resolved'): ?><button class="btn btn-sm btn-outline-success miso-resolve-net" data-id="<?= (int) $i['id']; ?>">Resolve</button><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Remote Support Session Logs</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Target</th><th>Tool</th><th>Technician</th><th>Started</th></tr></thead><tbody>
            <?php foreach (($remoteSessions ?? []) as $rs): ?>
                <tr><td><?= esc($rs['target_user_name']); ?></td><td><?= esc($rs['tool_used']); ?></td><td><?= esc($rs['technician_name'] ?? '—'); ?></td><td><?= esc($rs['session_started_at']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
    </div>
</div>

<!-- PM Plan Modal (Maximized) -->
<div class="modal fade" id="misoPmPlanModal" tabindex="-1"><div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-scrollable"><form id="misoPmPlanForm" class="modal-content">
    <div class="modal-header">
        <h5 class="modal-title">New Preventive Maintenance Plan</h5>
        <div class="ms-auto d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary miso-modal-maximize" aria-pressed="false" title="Maximize modal"><i data-feather="maximize-2" aria-hidden="true"></i></button>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
    </div>
    <div class="modal-body">
        <input type="text" name="title" class="form-control mb-2" placeholder="Plan title" required>
        <div class="row g-2 mb-2">
            <div class="col-6"><select name="frequency" class="form-select"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="quarterly" selected>Quarterly</option><option value="annual">Annual</option></select></div>
            <div class="col-6"><input type="date" name="next_run_date" class="form-control" value="<?= gmdate('Y-m-d'); ?>"></div>
        </div>
        <select name="equipment_id" class="form-select mb-2"><option value="">— All / General Equipment —</option><?php foreach (($lk['equipment'] ?? []) as $e): ?><option value="<?= (int) $e['id']; ?>"><?= esc($e['asset_code'] . ' — ' . $e['equipment_name']); ?></option><?php endforeach; ?></select>
        <textarea name="checklist_tasks" class="form-control" rows="3" placeholder="Checklist tasks (one per line)"></textarea>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Create Plan</button></div>
</form></div></div>

<!-- Network Incident Modal -->
<div class="modal fade" id="misoNetIncidentModal" tabindex="-1"><div class="modal-dialog"><form id="misoNetIncidentForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Log Network / Infrastructure Incident</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="infra_type" class="form-select mb-2"><?php foreach (['LAN', 'Wi-Fi', 'ISP', 'VPN', 'Active Directory', 'Server', 'Firewall', 'VoIP/PBX'] as $t): ?><option value="<?= esc($t); ?>"><?= esc($t); ?></option><?php endforeach; ?></select>
        <input type="text" name="title" class="form-control mb-2" placeholder="Incident summary" required>
        <input type="text" name="affected_location" class="form-control mb-2" placeholder="Affected building / offices">
        <select name="severity" class="form-select"><option value="high">High</option><option value="critical">Critical</option><option value="normal">Normal</option></select>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-danger">Log Incident</button></div>
</form></div></div>

<!-- Remote Session Modal -->
<div class="modal fade" id="misoRemoteModal" tabindex="-1"><div class="modal-dialog"><form id="misoRemoteForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Log Remote Support Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="text" name="target_user_name" class="form-control mb-2" placeholder="Target employee / workstation" required>
        <input type="text" name="tool_used" class="form-control mb-2" placeholder="Tool (e.g. AnyDesk, RustDesk, Quick Assist)" required>
        <input type="text" name="authorized_by" class="form-control mb-2" placeholder="Authorized by (Employee / Dept Head)" required>
        <textarea name="diagnostic_findings" class="form-control mb-2" rows="2" placeholder="Findings"></textarea>
        <input type="text" name="outcome" class="form-control" placeholder="Session outcome">
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Session</button></div>
</form></div></div>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>window.MISO_BASE_URL = <?= json_encode(base_url()); ?>;</script>
<script src="<?= base_url('assets/miso/js/miso-helpdesk.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
$(function () {
    $('#misoPmPlanForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/maintenance-plans', this); });
    $('#misoNetIncidentForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/network-incidents', this); });
    $('#misoRemoteForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/remote-sessions', this); });
    $(document).on('click', '.miso-complete-wo', function () {
        var id = $(this).data('id'), sum = window.prompt('Completion summary:') || 'Completed';
        $.post(window.MISO_BASE_URL + 'miso/api/work-orders/' + id + '/complete', { summary: sum }, function () { window.location.reload(); });
    });
    $(document).on('click', '.miso-resolve-net', function () {
        var id = $(this).data('id'), rc = window.prompt('Root cause / resolution:') || 'Resolved';
        $.post(window.MISO_BASE_URL + 'miso/api/network-incidents/' + id + '/resolve', { root_cause: rc }, function () { window.location.reload(); });
    });
});
</script>
<?= $this->endSection(); ?>
