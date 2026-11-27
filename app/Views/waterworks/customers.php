<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?= $this->include('waterworks/_nav'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Consumer accounts</h1>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#waterworksCustomerFormModal">Register consumer</button>
    </div>
    <form class="row g-2 mb-3" method="get">
        <div class="col-sm-8 col-lg-5"><label class="visually-hidden" for="q">Search accounts</label><input class="form-control" id="q" name="q" value="<?= esc($keyword); ?>" placeholder="Account, name, or contact"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle data-table"><thead><tr><th>Account</th><th>Consumer</th><th>Barangay / Area</th><th>Connection</th><th>Meter</th><th class="actions-column">Actions</th></tr></thead><tbody>
    <?php foreach ($customers as $c): $reviewName = $c['last_name'] === 'NAME REVIEW'; ?><tr><td><?= esc($c['account_number']); ?></td><td><?= esc($reviewName ? $c['first_name'] : $c['last_name'] . ', ' . $c['first_name'] . ' ' . ($c['middle_name'] ?? '')); ?><?php if ($reviewName): ?><div class="small text-warning-emphasis">Review name</div><?php endif; ?><div class="small text-secondary"><?= esc($c['contact_number']); ?></div></td><td><?= esc($c['barangay'] . ' / ' . ($c['area'] ?: 'Area not assigned')); ?><?php if (trim((string) $c['purok']) !== '' && mb_strtolower(trim((string) $c['purok'])) !== mb_strtolower(trim((string) ($c['area'] ?? '')))): ?><div class="small text-secondary"><?= esc($c['purok']); ?></div><?php endif; ?></td><td><?= esc(ucfirst($c['connection_status'])); ?><div class="small text-secondary"><?= esc($c['connection_type']); ?></div></td><td><?= esc($c['meter_number'] ?? '—'); ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= base_url('waterworks/customers/' . rawurlencode($c['account_number'])); ?>">Open account</a></td></tr><?php endforeach; ?>
    <?php if ($customers === []): ?><tr><td colspan="6" class="text-secondary">No consumer accounts found.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?= $this->include('waterworks/_customer_form_modal'); ?>
<?= $this->endSection(); ?>
