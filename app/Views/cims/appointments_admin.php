<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Services</div>
            <h1 class="app-header__title">Appointment operations</h1>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#appointmentServiceModal">
                <i data-feather="plus" aria-hidden="true"></i><span>New service</span>
            </button>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#appointmentSlotModal">
                <i data-feather="calendar" aria-hidden="true"></i><span>Create slot</span>
            </button>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Upcoming slots</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Service</th><th>Starts</th><th>Ends</th><th>Capacity</th><th>Booked</th></tr></thead>
                <tbody>
                    <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($slot['office_name'] . ' · ' . $slot['service_name']) ?></td>
                            <td><?= esc($slot['starts_at']) ?></td>
                            <td><?= esc($slot['ends_at']) ?></td>
                            <td><?= (int) $slot['capacity'] ?></td>
                            <td><?= (int) $slot['booked_count'] ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($slots === []): ?><tr><td colspan="5" class="text-secondary">No upcoming slots.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Appointments</h2></div>
        <div class="app-card__body border-bottom">
            <form method="post" action="<?= base_url('cims/appointments/check-in') ?>" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-8 col-lg-6">
                    <label class="form-label" for="checkin">Scan or enter appointment QR token</label>
                    <input class="form-control" id="checkin" name="token" placeholder="Appointment QR token" required>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="check-circle" aria-hidden="true"></i><span>Check in</span>
                    </button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Reference</th><th>Citizen</th><th>Service</th><th>Schedule</th><th>Status</th><th class="text-end actions-column">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($appointments as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['appointment_no']) ?></td>
                            <td><?= esc($row['cid'] . ' · ' . $row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= esc($row['office_name'] . ' · ' . $row['service_name']) ?></td>
                            <td><?= esc($row['starts_at']) ?></td>
                            <td><span class="badge text-bg-light border"><?= esc($row['status']) ?></span></td>
                            <td class="text-end">
                                <div class="app-table-actions">
                                    <?php $next = ['booked' => ['confirmed', 'cancelled'], 'confirmed' => ['no_show', 'cancelled'], 'checked_in' => ['served'], 'served' => ['completed']][$row['status']] ?? []; ?>
                                    <?php foreach ($next as $status): ?>
                                        <form method="post" action="<?= base_url('cims/appointments/' . (int) $row['id'] . '/' . $status) ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-primary" type="submit"><?= esc(ucfirst(str_replace('_', ' ', $status))) ?></button>
                                        </form>
                                    <?php endforeach ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($appointments === []): ?><tr><td colspan="6" class="text-secondary">No appointments found.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal" id="appointmentServiceModal" tabindex="-1" aria-labelledby="appointmentServiceModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Appointments</div><h2 class="modal-title fs-5" id="appointmentServiceModalTitle">Create appointment service</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" action="<?= base_url('cims/appointment-services') ?>">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Service code</label><input class="form-control" name="service_code" placeholder="Service code" required></div>
                        <div class="col-md-4"><label class="form-label">Service name</label><input class="form-control" name="name" placeholder="Service name" required></div>
                        <div class="col-md-4"><label class="form-label">Office</label><input class="form-control" name="office_name" placeholder="Office" required></div>
                        <div class="col-md-6"><label class="form-label">Duration (minutes)</label><input class="form-control" type="number" name="duration_minutes" min="5" max="480" value="30"></div>
                        <div class="col-md-6"><label class="form-label">Default capacity</label><input class="form-control" type="number" name="default_capacity" min="1" max="500" value="1"></div>
                        <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" placeholder="Description"></div>
                        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="svc-active" name="active" value="1" checked><label class="form-check-label" for="svc-active">Active</label></div></div>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Create service</span></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="appointmentSlotModal" tabindex="-1" aria-labelledby="appointmentSlotModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Appointments</div><h2 class="modal-title fs-5" id="appointmentSlotModalTitle">Create appointment slot</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" action="<?= base_url('cims/appointment-slots') ?>">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Service</label><select class="form-select" name="service_id" required><option value="">Select service</option><?php foreach ($services as $service): ?><option value="<?= (int) $service['id'] ?>"><?= esc($service['office_name'] . ' · ' . $service['name']) ?></option><?php endforeach ?></select></div>
                        <div class="col-md-5"><label class="form-label">Starts (Manila time)</label><input class="form-control" type="datetime-local" name="starts_at" required></div>
                        <div class="col-md-5"><label class="form-label">Ends (Manila time)</label><input class="form-control" type="datetime-local" name="ends_at" required></div>
                        <div class="col-md-2"><label class="form-label">Capacity</label><input class="form-control" type="number" name="capacity" min="1" max="500" value="1" required></div>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Create slot</span></button></div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
