<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Registry tools</div>
            <h1 class="app-header__title">CBMS rounds</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/citizens'); ?>">
                <i data-feather="users" aria-hidden="true"></i><span>Citizen registry</span>
            </a>
        </div>
    </header>

    <?php if ($canManage): ?>
        <section class="app-card">
            <div class="app-card__header"><h2 class="app-card__title">Create a collection round</h2></div>
            <div class="app-card__body">
                <form method="post" action="<?= base_url('cims/cbms/rounds'); ?>" class="row g-2 align-items-end">
                    <?= csrf_field(); ?>
                    <div class="col-12 col-md-2"><label class="form-label" for="round_code">Round code</label><input class="form-control" id="round_code" name="round_code" maxlength="40" required></div>
                    <div class="col-12 col-md-3"><label class="form-label" for="round_name">Name</label><input class="form-control" id="round_name" name="name" maxlength="160" required></div>
                    <div class="col-6 col-md-2"><label class="form-label" for="collection_date">Collection date</label><input class="form-control" id="collection_date" type="date" name="collection_date"></div>
                    <div class="col-6 col-md-2"><label class="form-label" for="barangay_id">Barangay</label><select class="form-select" id="barangay_id" name="barangay_id"><option value="">All barangays</option><?php foreach ($barangays as $barangay): ?><option value="<?= (int) $barangay['id']; ?>"><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-12 col-md-2"><label class="form-label" for="round_source">Source</label><input class="form-control" id="round_source" name="source" maxlength="80"></div>
                    <div class="col-12 col-md-1"><button class="btn btn-primary w-100" type="submit"><i data-feather="plus" aria-hidden="true"></i><span>Create</span></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Collection rounds</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Code</th><th>Name</th><th>Date</th><th>Barangay</th><th>Status</th><th>Observations</th><th class="text-end actions-column">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($rounds as $round): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($round['round_code']); ?></td>
                            <td><?= esc($round['name']); ?></td>
                            <td><?= esc($round['collection_date'] ?: '—'); ?></td>
                            <td><?= esc($round['barangay'] ?: 'All'); ?></td>
                            <td><span class="badge <?= $round['status'] === 'open' ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?= esc(ucfirst($round['status'])); ?></span></td>
                            <td><?= (int) $round['observation_count']; ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?= base_url('cims/cbms/' . (int) $round['id']); ?>">
                                    <i data-feather="folder" aria-hidden="true"></i><span>Open</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($rounds === []): ?><tr><td colspan="7" class="text-secondary">No CBMS rounds created.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
