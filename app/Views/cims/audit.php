<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Governance</div>
            <h1 class="app-header__title">Audit Log</h1>
        </div>
    </header>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Time (UTC)</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log) : ?>
                        <tr>
                            <td class="text-secondary small"><?= esc($log['created_at']); ?></td>
                            <td class="fw-semibold"><?= esc($log['actor_name'] ?: 'System'); ?></td>
                            <td><code><?= esc($log['action']); ?></code></td>
                            <td><?= esc($log['subject_type']); ?></td>
                            <td><?= esc($log['subject_id'] ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
