<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Batch Citizen ID Cards</title>
    <style <?= csp_style_nonce() ?>>
        body { font-family: Arial, sans-serif; margin: 16px; background: #f8fafc; color: #1f2937; }
        .batch-toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px; }
        .batch-toolbar h1 { font-size: 18px; margin: 0; }
        .batch-actions { display: flex; gap: 8px; }
        .batch-btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; text-decoration: none; font-size: 13px; cursor: pointer; }
        .batch-btn--primary { background: #183b36; border-color: #183b36; color: #fff; }
        .batch-grid { display: flex; flex-wrap: wrap; gap: 8mm; align-items: flex-start; }
        .batch-card-item { break-inside: avoid; page-break-inside: avoid; }
        @media print {
            @page { margin: 8mm; }
            body { margin: 0; background: #fff; }
            .batch-toolbar { display: none !important; }
            .batch-grid { gap: 6mm; }
        }
    </style>
</head>
<body>
    <div class="batch-toolbar">
        <h1>Batch Citizen ID Cards (<?= count($citizens); ?>)</h1>
        <div class="batch-actions">
            <a class="batch-btn" href="<?= base_url('cims/citizens'); ?>">Back to registry</a>
            <button class="batch-btn batch-btn--primary" type="button" id="printBatchCards">Print ID cards</button>
        </div>
    </div>
    <div class="batch-grid">
        <?php foreach ($citizens as $citizen) : ?>
            <div class="batch-card-item">
                <?= view('cims/citizen_card', ['citizen' => $citizen, 'systemName' => $systemName]); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <script <?= csp_script_nonce() ?>>
        document.getElementById('printBatchCards')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
