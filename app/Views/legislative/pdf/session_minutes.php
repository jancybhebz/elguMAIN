<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #111; margin: 24px 30px; }
    .header { text-align: center; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 16px; }
    h4 { margin: 14px 0 6px; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 9.5pt; }
    th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; }
    th { background: #f2f2f2; }
</style>
</head>
<body>
    <div class="header">
        <div><?= esc($settings['lgu_name'] ?? 'Municipality'); ?></div>
        <strong><?= esc($settings['sanggunian_title'] ?? 'Office of the Sangguniang Bayan'); ?></strong><br>
        <span>DRAFT MINUTES — <?= esc($session['session_no']); ?> (<?= esc($session['session_type']); ?>)</span><br>
        <small><?= esc(date('F d, Y h:i A', strtotime((string) $session['session_date']))); ?> · <?= esc($session['venue'] ?? 'SB Session Hall'); ?></small>
    </div>

    <h4>I. Attendance & Quorum (Present: <?= (int) $session['quorum_count']; ?>)</h4>
    <table>
        <thead><tr><th>Member</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($attendance as $a): ?>
            <tr><td><?= esc($a['fullname'] ?? 'Member'); ?></td><td><?= esc($a['status'] ?? 'ABSENT'); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h4>II. Order of Business & Floor Actions</h4>
    <table>
        <thead><tr><th>Section</th><th>Measure</th><th>Floor Action & Votes</th></tr></thead>
        <tbody>
        <?php foreach ($agenda as $item): ?>
            <?php $mid = (int) $item['measure_id']; ?>
            <tr>
                <td><?= esc($item['order_section']); ?></td>
                <td><strong><?= esc($item['tracking_no']); ?></strong><br><?= esc($item['title']); ?></td>
                <td>
                    <?= esc($item['floor_action_note'] ?? '—'); ?>
                    <?php if (! empty($votesByMeasure[$mid])): ?>
                        <?php foreach ($votesByMeasure[$mid] as $ctx => $vdata): ?>
                            <div style="margin-top:4px;font-size:8.5pt;">
                                <strong><?= esc($ctx); ?>:</strong>
                                AYE <?= (int) $vdata['summary']['ayes']; ?>,
                                NAY <?= (int) $vdata['summary']['nays']; ?>,
                                ABSTAIN <?= (int) $vdata['summary']['abstain']; ?>
                                (<?= $vdata['summary']['passed'] ? 'PASSED' : 'FAILED'; ?>)
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
