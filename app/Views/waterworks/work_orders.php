<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Work orders</h1>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Account</th>
                        <th>Consumer</th>
                        <th>Service</th>
                        <th>Schedule</th>
                        <th class="text-end actions-column">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($r['request_number']); ?></td>
                            <td><?= esc($r['customer_id']); ?></td>
                            <td><?= esc($r['last_name'] . ', ' . $r['first_name']); ?></td>
                            <td><?= esc(ucwords(str_replace('_', ' ', $r['type_of_service']))); ?></td>
                            <td><?= esc($r['work_schedule'] ?? 'Unscheduled'); ?></td>
                            <td class="text-end">
                                <div class="app-table-actions">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('waterworks/work-orders/' . $r['id']); ?>" target="_blank" rel="noopener">
                                        <i data-feather="printer" aria-hidden="true"></i>
                                        <span>Print order</span>
                                    </a>
                                    <form class="d-inline-flex gap-1" method="post" action="<?= base_url('waterworks/work-orders/' . $r['id']); ?>">
                                        <?= csrf_field(); ?>
                                        <input class="form-control form-control-sm" name="work_schedule" type="date" min="<?= date('Y-m-d'); ?>" value="<?= esc($r['work_schedule'] ?? ''); ?>" aria-label="Work schedule">
                                        <button class="btn btn-sm btn-outline-primary" type="submit">
                                            <i data-feather="calendar" aria-hidden="true"></i>
                                            <span>Schedule</span>
                                        </button>
                                        <button class="btn btn-sm btn-primary" type="submit" name="work_schedule" value="">
                                            <i data-feather="check-circle" aria-hidden="true"></i>
                                            <span>Complete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($requests === []): ?>
                        <tr><td colspan="6" class="text-secondary">No paid requests are ready for scheduling.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
