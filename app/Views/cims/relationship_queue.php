<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Family Registry</div>
            <h1 class="app-header__title">Relationship review</h1>
        </div>
    </header>

    <section class="app-card">
        <?php if ($relationships === []) : ?>
            <div class="app-empty">No relationships are awaiting review.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Citizen</th>
                            <th>Related person</th>
                            <th>Relationship</th>
                            <th>Effective from</th>
                            <th class="text-end actions-column">Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($relationships as $row) : ?>
                            <tr>
                                <td><?= esc($row['cid'] . ' · ' . $row['last_name'] . ', ' . $row['first_name']); ?></td>
                                <td><?= esc($row['related_cid'] . ' · ' . $row['related_last_name'] . ', ' . $row['related_first_name']); ?></td>
                                <td><?= esc($row['relationship_type']); ?></td>
                                <td><?= esc($row['effective_from']); ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= base_url('cims/relationships/' . $row['id'] . '/approve'); ?>" class="app-table-actions">
                                        <?= csrf_field(); ?>
                                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="check-circle" aria-hidden="true"></i><span>Verify</span></button>
                                        <button class="btn btn-sm btn-outline-danger" formaction="<?= base_url('cims/relationships/' . $row['id'] . '/reject'); ?>" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection(); ?>
