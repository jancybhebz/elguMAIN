<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page miso-shell">
    <header class="app-header"><div><div class="app-eyebrow">Supervisory Controls</div><h1 class="app-header__title">Approval Queue</h1></div></header>
    <?= $this->include('miso/partials/nav'); ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <table class="table table-hover data-table">
            <thead><tr><th>Ticket</th><th>Type</th><th>Title</th><th>Est. Amount</th><th>Requested By</th><th>Status</th><th class="actions-column">Action</th></tr></thead>
            <tbody>
            <?php foreach (($approvals ?? []) as $a): ?>
                <tr>
                    <td><a href="<?= base_url('miso/tickets/' . (int) $a['ticket_id']); ?>"><?= esc($a['ticket_number']); ?></a></td>
                    <td><?= esc(str_replace('_', ' ', $a['request_type'])); ?></td>
                    <td><?= esc($a['title']); ?></td>
                    <td>PHP <?= number_format((float) $a['estimated_amount'], 2); ?></td>
                    <td><?= esc($a['requester_name'] ?? '—'); ?></td>
                    <td><span class="badge bg-<?= $a['status'] === 'approved' ? 'success' : ($a['status'] === 'rejected' ? 'danger' : 'warning'); ?>"><?= esc($a['status']); ?></span></td>
                    <td>
                        <?php if ($a['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-success miso-decide-btn" data-id="<?= (int) $a['id']; ?>" data-decision="approved">Approve</button>
                            <button class="btn btn-sm btn-danger miso-decide-btn" data-id="<?= (int) $a['id']; ?>" data-decision="rejected">Reject</button>
                        <?php else: ?>
                            <span class="text-muted small"><?= esc($a['decided_at'] ?? ''); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>
$(function () {
    $(document).on('click', '.miso-decide-btn', function () {
        var id = $(this).data('id'), dec = $(this).data('decision');
        var remarks = window.prompt('Remarks for ' + dec + ':') || '';
        $.post(<?= json_encode(base_url('miso/api/approvals/')); ?> + id + '/decision', { decision: dec, remarks: remarks }, function () {
            window.location.reload();
        });
    });
});
</script>
<?= $this->endSection(); ?>
