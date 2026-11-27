<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h3 mb-1">Employee directory</h1><a href="<?= base_url('hr-system'); ?>">HR System</a></div></div>
<?php if (! $schemaReady) : ?>
    <div class="alert alert-warning" role="status">Employee data is not available yet. Import the HRMIS employee tables to enable this directory.</div>
<?php else : ?>
<form class="row g-2 align-items-end mb-3" method="get" action="<?= base_url('hr-system/employees'); ?>">
    <div class="col-sm-5"><label for="employee-search" class="form-label">Search employees</label><input id="employee-search" name="search" class="form-control" value="<?= esc($search); ?>" placeholder="Name, employee number or position"></div>
    <div class="col-sm-3"><label for="employee-status" class="form-label">Status</label><select id="employee-status" name="status" class="form-select"><option value="active" <?= $status === 'active' ? 'selected' : ''; ?>>In service</option><option value="all" <?= $status === 'all' ? 'selected' : ''; ?>>All statuses</option></select></div>
    <div class="col-sm-3"><label for="employee-department" class="form-label">Department code</label><select id="employee-department" name="department" class="form-select"><option value="">All departments</option><?php foreach ($departments as $row) : ?><option value="<?= esc($row['code']); ?>" <?= $department === $row['code'] ? 'selected' : ''; ?>><?= esc($row['code']); ?></option><?php endforeach; ?></select></div>
    <div class="col-sm-1 d-grid"><button class="btn btn-primary" type="submit" aria-label="Apply filters">Apply</button></div>
</form>
<div class="table-responsive"><table class="table table-striped align-middle data-table"><thead><tr><th>Employee</th><th>Department</th><th>Position</th><th>Appointment</th><th>Status</th><th class="actions-column">Record</th></tr></thead><tbody>
<?php foreach ($employees as $employee) : $fullName = trim(($employee['surname'] ?? '').', '.($employee['firstname'] ?? '').' '.($employee['middleInitial'] ?? '').' '.($employee['nameExtension'] ?? '')); ?>
<tr><td><strong><?= esc($fullName); ?></strong><small class="d-block text-muted"><?= esc($employee['empNumber']); ?></small></td><td><?= esc($employee['group5'] ?: $employee['officeCode'] ?: 'Unassigned'); ?></td><td><?= esc($employee['positionDesc'] ?? ''); ?></td><td><?= esc($employee['appointmentDesc'] ?? ''); ?></td><td><?= esc($employee['statusOfAppointment'] ?: 'Unspecified'); ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= base_url('hr-system/employees/'.rawurlencode((string) $employee['empNumber'])); ?>" aria-label="View <?= esc($fullName, 'attr'); ?>">View</a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($employees === []) : ?><p class="text-muted">No employee records match these filters.</p><?php endif; ?>
<?php endif; ?>
<?= $this->endSection(); ?>
