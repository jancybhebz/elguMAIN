<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Import preview</div>
            <h1 class="app-header__title"><?= esc($batch['original_name']); ?></h1>
            <p class="app-header__subtitle"><?= (int) $batch['row_count']; ?> rows · <?= (int) $batch['valid_count']; ?> valid · <?= (int) $batch['invalid_count']; ?> invalid · <?= esc(ucfirst($batch['status'])); ?></p>
        </div>
        <div class="app-header__actions">
            <?php if ($canImport && $batch['status'] === 'staged'): ?>
                <form method="post" action="<?= base_url('cims/imports/' . (int) $batch['id'] . '/post'); ?>" data-confirm="Post the valid citizen rows from this batch?">
                    <?= csrf_field(); ?>
                    <button class="btn btn-primary" type="submit" <?= (int) $batch['valid_count'] === 0 ? 'disabled' : ''; ?>>
                        <i data-feather="check-circle" aria-hidden="true"></i><span>Post valid rows</span>
                    </button>
                </form>
                <form method="post" action="<?= base_url('cims/imports/' . (int) $batch['id'] . '/cancel'); ?>" data-confirm="Cancel this staged import?">
                    <?= csrf_field(); ?>
                    <button class="btn btn-outline-danger" type="submit">
                        <i data-feather="x-circle" aria-hidden="true"></i><span>Cancel batch</span>
                    </button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/imports'); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i><span>Back to batches</span>
            </a>
        </div>
    </header>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Row</th>
                        <th>Status</th>
                        <th>First name</th>
                        <th>Middle name</th>
                        <th>Last name</th>
                        <th>Birth date</th>
                        <th>Barangay</th>
                        <th>Issue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($batch['rows'] as $row): ?>
                        <tr>
                            <td><?= (int) $row['row_number']; ?></td>
                            <td><span class="badge <?= $row['status'] === 'valid' ? 'text-bg-success' : 'text-bg-danger'; ?>"><?= esc(ucfirst($row['status'])); ?></span></td>
                            <td><?= esc($row['data']['first_name'] ?? ''); ?></td>
                            <td><?= esc($row['data']['middle_name'] ?? ''); ?></td>
                            <td><?= esc($row['data']['last_name'] ?? ''); ?></td>
                            <td><?= esc($row['data']['birth_date'] ?? ''); ?></td>
                            <td><?= esc($row['data']['barangay'] ?? ''); ?></td>
                            <td class="text-danger small"><?= esc($row['error_message'] ?? ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
