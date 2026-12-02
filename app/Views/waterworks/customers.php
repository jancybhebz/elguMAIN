<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Consumer accounts</h1>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#waterworksCustomerFormModal">
                <i data-feather="user-plus" aria-hidden="true"></i>
                <span>Register consumer</span>
            </button>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <form class="app-filter-bar" method="get">
        <div class="flex-grow-1" style="max-width:420px">
            <label class="visually-hidden" for="q">Search accounts</label>
            <input class="form-control" id="q" name="q" value="<?= esc($keyword); ?>" placeholder="Search account, name, or contact">
        </div>
        <button class="btn btn-outline-primary" type="submit">
            <i data-feather="search" aria-hidden="true"></i>
            <span>Search</span>
        </button>
    </form>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Consumer</th>
                        <th>Barangay / Area</th>
                        <th>Connection</th>
                        <th>Meter</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): $reviewName = $c['last_name'] === 'NAME REVIEW'; ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($c['account_number']); ?></td>
                            <td>
                                <?= esc($reviewName ? $c['first_name'] : $c['last_name'] . ', ' . $c['first_name'] . ' ' . ($c['middle_name'] ?? '')); ?>
                                <?php if ($reviewName): ?><span class="badge text-bg-warning ms-1">Review name</span><?php endif; ?>
                                <div class="small text-secondary"><?= esc($c['contact_number']); ?></div>
                            </td>
                            <td>
                                <?= esc($c['barangay'] . ' / ' . ($c['area'] ?: 'Area not assigned')); ?>
                                <?php if (trim((string) $c['purok']) !== '' && mb_strtolower(trim((string) $c['purok'])) !== mb_strtolower(trim((string) ($c['area'] ?? '')))): ?>
                                    <div class="small text-secondary"><?= esc($c['purok']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $c['connection_status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?= esc(ucfirst($c['connection_status'])); ?></span>
                                <div class="small text-secondary"><?= esc($c['connection_type']); ?></div>
                            </td>
                            <td><?= esc($c['meter_number'] ?? '—'); ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?= base_url('waterworks/customers/' . rawurlencode($c['account_number'])); ?>">
                                    <i data-feather="folder" aria-hidden="true"></i>
                                    <span>Open account</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($customers === []): ?>
                        <tr><td colspan="6" class="text-secondary">No consumer accounts found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->include('waterworks/_customer_form_modal'); ?>
<?= $this->endSection(); ?>
