<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #222; }
h1 { font-size: 14px; text-align: center; margin-bottom: 10px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
th { background: #f2f4f7; }
</style>
</head>
<body>
<h1><?= esc($SystemPreferences['lgu_name'] ?? 'Municipal Government of Paete'); ?> — Transaction Registry</h1>
<table>
    <thead><tr><th>Transaction No</th><th>Category</th><th>Subject</th><th>Client</th><th>Department</th><th>Status</th><th>Priority</th><th>Due</th></tr></thead>
    <tbody>
        <?php foreach ($rows as $r) : ?>
            <tr>
                <td><?= esc($r['transaction_number']); ?></td>
                <td><?= esc($r['transaction_category'] ?? ''); ?></td>
                <td><?= esc($r['subject']); ?></td>
                <td><?= esc($r['citizen_name']); ?></td>
                <td><?= esc($r['office_name'] ?? '—'); ?></td>
                <td><?= esc($r['status']); ?></td>
                <td><?= esc($r['priority']); ?></td>
                <td><?= esc($r['due_at'] ?? '—'); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
