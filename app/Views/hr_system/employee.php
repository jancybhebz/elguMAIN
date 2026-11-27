<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="mb-3"><a href="<?= base_url('hr-system/employees'); ?>">Employee directory</a></div>
<h1 class="h3 mb-1"><?= esc(trim(($employee['surname'] ?? '').', '.($employee['firstname'] ?? '').' '.($employee['middleInitial'] ?? '').' '.($employee['nameExtension'] ?? ''))); ?></h1>
<p class="text-muted mb-4">Employee no. <?= esc($employee['empNumber']); ?></p>
<section class="border-top pt-3"><h2 class="h5">Employment</h2><dl class="row mb-0"><dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= esc($employee['statusOfAppointment'] ?: 'Unspecified'); ?></dd><dt class="col-sm-3">Position</dt><dd class="col-sm-9"><?= esc($employee['positionDesc'] ?? ''); ?></dd><dt class="col-sm-3">Appointment</dt><dd class="col-sm-9"><?= esc($employee['appointmentDesc'] ?? ''); ?></dd><dt class="col-sm-3">Department code</dt><dd class="col-sm-9"><?= esc($employee['group5'] ?: $employee['officeCode'] ?: 'Unassigned'); ?></dd></dl></section>
<section class="border-top pt-3 mt-3"><h2 class="h5">Contact</h2><dl class="row mb-0"><dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= esc($employee['email'] ?? ''); ?></dd><dt class="col-sm-3">Mobile</dt><dd class="col-sm-9"><?= esc($employee['Mobile'] ?? ''); ?></dd><dt class="col-sm-3">Telephone</dt><dd class="col-sm-9"><?= esc(trim(($employee['telephone1'] ?? '').' '.($employee['telephone2'] ?? ''))); ?></dd></dl></section>
<?= $this->endSection(); ?>
