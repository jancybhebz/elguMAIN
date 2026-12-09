<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Budget Management Manual - FY <?= (int) ($activeFy['fiscal_year'] ?? date('Y')); ?></title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        h1 { font-size: 16px; margin-bottom: 4px; color: #0f172a; }
        h2 { font-size: 13px; margin-top: 16px; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid #cbd5e1; color: #1e3a8a; }
        .subtitle { font-size: 10px; color: #64748b; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .faq-q { font-weight: bold; margin-top: 8px; }
        .faq-a { margin-bottom: 6px; color: #334155; }
    </style>
</head>
<body>
    <h1>Municipal Budget Management System — User Manual &amp; Reference</h1>
    <div class="subtitle">
        <?= esc($activeFy['municipality_name'] ?? 'Municipality of Paete'); ?> • Fiscal Year <?= (int) ($activeFy['fiscal_year'] ?? date('Y')); ?> • RA 7160, DBM BOM &amp; COA CAFOA Compliant
    </div>

    <h2>1. Module &amp; Route Directory</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 24%;">Module</th>
                <th style="width: 18%;">Route</th>
                <th style="width: 58%;">Description</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($moduleCatalog as $mod): ?>
                <tr>
                    <td><strong><?= esc($mod['name']); ?></strong></td>
                    <td>/<?= esc($mod['route']); ?></td>
                    <td><?= esc($mod['description']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>2. 9 Statutory Caps &amp; Mandatory Floors</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 24%;">Statutory Rule</th>
                <th style="width: 22%;">Legal Basis</th>
                <th style="width: 12%;">Type</th>
                <th style="width: 42%;">Rule</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($statutoryCaps as $cap): ?>
                <tr>
                    <td><strong><?= esc($cap['name']); ?></strong></td>
                    <td><?= esc($cap['basis']); ?></td>
                    <td><?= esc($cap['type']); ?></td>
                    <td><?= esc($cap['rule']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>3. Frequently Asked Questions</h2>
    <?php foreach ($faqItems as $faq): ?>
        <div class="faq-q">Q: <?= esc($faq['q']); ?></div>
        <div class="faq-a">A: <?= esc($faq['a']); ?></div>
    <?php endforeach; ?>

    <h2>4. Knowledge Base &amp; Glossary</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 28%;">Term</th>
                <th style="width: 72%;">Definition</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($glossaryItems as $item): ?>
                <tr>
                    <td><strong><?= esc($item['term']); ?></strong></td>
                    <td><?= esc($item['definition']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
