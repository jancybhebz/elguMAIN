<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Overview</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-primary" href="<?= base_url('waterworks/customers/new'); ?>">
                <i data-feather="user-plus" aria-hidden="true"></i>
                <span>Register consumer</span>
            </a>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <?php
    $statCards = [
        ['Consumer accounts', $stats['customers'], 'users', '', false],
        ['Active connections', $stats['active'], 'check-circle', 'app-stat-card__icon--success', false],
        ['Open requests', $stats['open_requests'], 'inbox', 'app-stat-card__icon--info', false],
        ['Awaiting payment', $stats['pending_payment'], 'clock', 'app-stat-card__icon--warning', false],
        ['Outstanding balance', $stats['unpaid_balance'], 'dollar-sign', 'app-stat-card__icon--danger', true],
    ];
    ?>
    <div class="row g-3">
        <?php foreach ($statCards as [$label, $value, $icon, $tone, $isMoney]): ?>
            <div class="col-6 col-xl">
                <div class="app-stat-card">
                    <div class="app-stat-card__top">
                        <span class="app-stat-card__label"><?= esc($label); ?></span>
                        <span class="app-stat-card__icon <?= esc($tone, 'attr'); ?>">
                            <i data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="app-stat-card__value"><?= $isMoney ? '₱' . number_format((float) $value, 2) : number_format((int) $value); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Latest service requests</h2>
            <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('waterworks/requests'); ?>">
                <span>All requests</span>
                <i data-feather="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Consumer</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['request_number']); ?></td>
                            <td>
                                <?= esc($row['last_name'] . ', ' . $row['first_name'] . ' ' . ($row['middle_name'] ?? '')); ?>
                                <div class="small text-secondary"><?= esc($row['customer_id']); ?></div>
                            </td>
                            <td><?= esc(ucwords(str_replace('_', ' ', $row['type_of_service']))); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(ucwords(str_replace('_', ' ', $row['status']))); ?></span></td>
                            <td class="text-secondary small"><?= esc($row['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($requests === []): ?>
                        <tr><td colspan="5" class="text-secondary">No requests recorded.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
