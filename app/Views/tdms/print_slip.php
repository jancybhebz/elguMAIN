<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; }
.header { text-align: center; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 12px; }
.title { font-size: 14px; font-weight: bold; text-transform: uppercase; margin-top: 4px; }
table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
th, td { border: 1px solid #bbb; padding: 5px 7px; text-align: left; }
th { background: #f2f4f7; width: 24%; }
</style>
</head>
<body>
<div class="header">
    <div><strong><?= esc($SystemPreferences['lgu_name'] ?? 'Municipal Government of Paete'); ?></strong></div>
    <div>Paete, Laguna</div>
    <div class="title"><?= $slipType === 'routing' ? 'Transaction Routing Slip' : 'Transaction Acknowledgement Slip'; ?></div>
</div>
<table>
    <tr><th>Transaction No.</th><td><strong><?= esc($record['transaction_number']); ?></strong></td><th>Status</th><td><?= esc(ucwords(str_replace('_', ' ', (string) $record['status']))); ?></td></tr>
    <tr><th>Category</th><td><?= esc($record['transaction_category'] ?? '—'); ?></td><th>Request Type</th><td><?= esc($record['request_type']); ?></td></tr>
    <tr><th>Client</th><td><?= esc($record['citizen_name']); ?></td><th>Priority</th><td><?= esc(strtoupper((string) $record['priority'])); ?></td></tr>
    <tr><th>Subject</th><td colspan="3"><?= esc($record['subject']); ?></td></tr>
    <tr><th>Assigned Office</th><td><?= esc($record['office_name'] ?? 'Unassigned'); ?></td><th>SLA Due</th><td><?= esc($record['due_at'] ?? '—'); ?></td></tr>
</table>
<?php if (! empty($record['history'])) : ?>
<div style="font-weight:bold;margin-bottom:4px;">Activity &amp; Routing History</div>
<table>
    <thead><tr><th>Date</th><th>Event</th><th>Status</th><th>Remarks</th></tr></thead>
    <tbody>
        <?php foreach ($record['history'] as $h) : ?>
            <tr>
                <td><?= esc($h['created_at']); ?></td>
                <td><?= esc($h['event_type'] ?? 'updated'); ?></td>
                <td><?= esc($h['status']); ?></td>
                <td><?= esc($h['remarks'] ?? ''); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</body>
</html>
