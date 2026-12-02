<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Consumer Account · <?= esc($customer['account_number']); ?></div>
            <h1 class="app-header__title">
                <?= esc($customer['last_name'] === 'NAME REVIEW' ? $customer['first_name'] : $customer['last_name'] . ', ' . $customer['first_name'] . ' ' . ($customer['middle_name'] ?? '')); ?>
                <?php if ($customer['last_name'] === 'NAME REVIEW'): ?><span class="badge text-bg-warning ms-1">Review name</span><?php endif; ?>
            </h1>
            <p class="app-header__subtitle">
                <?= esc($customer['barangay'] . ' · ' . ($customer['area'] ?: 'Area not assigned')); ?> · <?= esc($customer['contact_number']); ?>
                <?php if (trim((string) $customer['purok']) !== '' && mb_strtolower(trim((string) $customer['purok'])) !== mb_strtolower(trim((string) ($customer['area'] ?? '')))): ?>
                    · Address: <?= esc($customer['purok']); ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-primary" href="<?= base_url('waterworks/customers/' . rawurlencode($customer['account_number']) . '/edit'); ?>">
                <i data-feather="edit-2" aria-hidden="true"></i>
                <span>Edit account</span>
            </a>
            <a class="btn btn-primary" href="<?= base_url('waterworks/ledger?account_number=' . rawurlencode($customer['account_number'])); ?>">
                <i data-feather="file-text" aria-hidden="true"></i>
                <span>Billing ledger</span>
            </a>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Verified citizen account link</h2>
                <p class="app-card__subtitle">Linking requires review before the account is available in citizen self-service.</p>
            </div>
        </div>
        <div class="app-card__body">
            <form class="row g-2 align-items-center" method="post" action="<?= base_url('waterworks/links'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="account_number" value="<?= esc($customer['account_number']); ?>">
                <div class="col-md-6">
                    <label class="visually-hidden" for="citizen_id">CIMS citizen</label>
                    <select class="form-select" id="citizen_id" name="citizen_id" required>
                        <option value="">Select CIMS citizen</option>
                        <?php foreach ($citizens as $citizen): ?>
                            <option value="<?= (int) $citizen['id']; ?>"><?= esc($citizen['last_name'] . ', ' . $citizen['first_name'] . ' · ' . $citizen['cid']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary" type="submit">
                        <i data-feather="link" aria-hidden="true"></i>
                        <span>Submit link for review</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Service history</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customer['services'] as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($s['request_number']); ?></td>
                            <td><?= esc(ucwords(str_replace('_', ' ', $s['type_of_service']))); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(ucwords(str_replace('_', ' ', $s['status']))); ?></span></td>
                            <td class="text-secondary small"><?= esc($s['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($customer['services'] === []): ?>
                        <tr><td colspan="4" class="text-secondary">No service history.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
