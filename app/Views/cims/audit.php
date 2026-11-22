<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="mb-3"><div class="text-uppercase small text-secondary">CIMS · Governance</div><h1 class="h3 mb-0">Audit Log</h1></div>
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Time (UTC)</th><th>Actor</th><th>Action</th><th>Record</th><th>Reference</th></tr></thead><tbody>
        <?php foreach ($logs as $log) : ?><tr><td><?= esc($log['created_at']); ?></td><td><?= esc($log['actor_name'] ?: 'System'); ?></td><td><?= esc($log['action']); ?></td><td><?= esc($log['subject_type']); ?></td><td><?= esc($log['subject_id'] ?? '—'); ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?= $this->endSection(); ?>
