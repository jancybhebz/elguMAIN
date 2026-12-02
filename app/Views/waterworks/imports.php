<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Waterworks consumer import</h1>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Preview the August 2024 workbook</h2>
        </div>
        <div class="app-card__body">
            <p>Run a preview first. The importer reads the 26 numbered barangay-area sheets, matches barangays from System Preferences, and creates missing numeric areas. It imports consumer profiles only; readings and billing totals are excluded.</p>
            <pre class="bg-light border rounded p-3"><code>php spark waterworks:import "C:\Users\frank\Documents\LGU OFFICE FILES\WATERWORKS SYSTEM\Agosto 2024.xlsx"
php spark waterworks:import "C:\Users\frank\Documents\LGU OFFICE FILES\WATERWORKS SYSTEM\Agosto 2024.xlsx" --apply</code></pre>
            <p class="small text-secondary mb-0">The preview reports rows needing name review, new areas, existing imported accounts, and blocking barangay or data errors. Apply imports the full valid batch in one transaction. Account IDs are generated from the source sheet and row so the same workbook can be safely rerun.</p>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Previous imports</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead><tr><th>Run</th><th>Status</th><th>Summary</th></tr></thead>
                <tbody>
                    <?php foreach ($runs as $run): ?>
                        <tr>
                            <td class="text-secondary small"><?= esc($run['created_at']); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc($run['status']); ?></span></td>
                            <td><code><?= esc($run['summary_json'] ?? ''); ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($runs === []): ?><tr><td colspan="3" class="text-secondary">No import has been applied.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
