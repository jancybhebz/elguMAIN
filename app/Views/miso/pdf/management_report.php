<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    @page { size: A4 portrait; margin: 15mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1e293b; }
    h1 { font-size: 14pt; margin: 0 0 4px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
    th { background: #f1f5f9; }
</style>
</head>
<body>
<?php $s = $summary ?? []; $p = $performance ?? []; ?>
<h1>MISO Service Desk — Management Performance Report</h1>
<div>Generated: <?= gmdate('Y-m-d H:i:s'); ?> UTC</div>
<table>
    <tr><th>Total Tickets</th><th>Open Requests</th><th>Overdue / Breached</th><th>SLA Compliance</th><th>Avg Rating</th><th>Total Repair Cost</th></tr>
    <tr>
        <td><?= (int) ($s['total_tickets'] ?? 0); ?></td>
        <td><?= (int) ($s['open_tickets'] ?? 0); ?></td>
        <td><?= (int) ($s['overdue_tickets'] ?? 0); ?></td>
        <td><?= number_format((float) ($s['sla_compliance'] ?? 100), 1); ?>%</td>
        <td><?= number_format((float) ($p['avg_rating'] ?? 0), 2); ?> / 5</td>
        <td>PHP <?= number_format((float) ($p['total_actual_cost'] ?? 0), 2); ?></td>
    </tr>
</table>
<h3 style="margin-top:16px;">Tickets by Office / Department</h3>
<table>
    <thead><tr><th>Office</th><th>Total</th><th>Breached</th></tr></thead>
    <tbody>
    <?php foreach (($p['by_office'] ?? []) as $row): ?>
        <tr><td><?= esc($row['office_name']); ?></td><td><?= (int) $row['total_count']; ?></td><td><?= (int) $row['breached_count']; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
