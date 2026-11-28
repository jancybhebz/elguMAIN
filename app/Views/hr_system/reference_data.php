<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="mb-3"><a href="<?= base_url('hr-system'); ?>">HR System</a></div>
<h1 class="h3 mb-3">HR reference data</h1>
<div class="row g-3">
    <aside class="col-xl-3">
        <div class="list-group">
            <?php foreach ($resources as $slug => $resource) : ?>
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= ($selected['slug'] ?? '') === $slug ? 'active' : ''; ?>" href="<?= base_url('hr-system/reference-data/' . rawurlencode($slug)); ?>">
                    <span><?= esc($resource['label']); ?></span>
                    <?php if (! $resource['available']) : ?><span class="badge text-bg-secondary"><?= esc($resource['status']); ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </aside>
    <section class="col-xl-9">
        <?php if ($error !== '') : ?>
            <div class="alert alert-warning" role="status"><?= esc($error); ?></div>
        <?php elseif ($selected === null) : ?>
            <p class="text-muted">Select a reference list.</p>
        <?php else : ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 mb-0"><?= esc($selected['label']); ?></h2>
                <a class="btn btn-primary" href="<?= base_url('hr-system/reference-data/' . rawurlencode($selected['slug']) . '/new'); ?>"><i data-feather="plus" aria-hidden="true"></i> Add record</a>
            </div>
            <form method="get" class="row g-2 mb-3" action="<?= base_url('hr-system/reference-data/' . rawurlencode($selected['slug'])); ?>">
                <div class="col-sm-8 col-lg-6"><label class="visually-hidden" for="reference-search">Search records</label><input class="form-control" id="reference-search" name="search" value="<?= esc($search, 'attr'); ?>" placeholder="Search records"></div>
                <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Search</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><?php foreach (array_slice($selected['fields'], 0, 5, true) as $name => $field) : ?><th scope="col"><?= esc($field['label']); ?></th><?php endforeach; ?><th scope="col" class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if ($rows === []) : ?><tr><td colspan="6" class="text-muted py-4">No records found.</td></tr><?php endif; ?>
                    <?php foreach ($rows as $row) : ?>
                        <tr>
                            <?php foreach (array_slice($selected['fields'], 0, 5, true) as $name => $field) : ?><td><?= esc((string) ($row[$name] ?? '')); ?></td><?php endforeach; ?>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?= base_url('hr-system/reference-data/' . rawurlencode($selected['slug']) . '/edit/' . rawurlencode((string) ($row[$selected['key']] ?? ''))); ?>" aria-label="Edit record"><i data-feather="edit-2" aria-hidden="true"></i></a>
                                <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#confirm-reference-delete" data-delete-url="<?= esc(base_url('hr-system/reference-data/' . rawurlencode($selected['slug']) . '/delete/' . rawurlencode((string) ($row[$selected['key']] ?? ''))), 'attr'); ?>" aria-label="Delete record"><i data-feather="trash-2" aria-hidden="true"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="small text-muted">Showing up to 100 records. Use search to find older entries.</p>
        <?php endif; ?>
    </section>
</div>
<?php if ($selected !== null) : ?>
<div class="modal fade" id="confirm-reference-delete" tabindex="-1" aria-labelledby="confirm-reference-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post" id="reference-delete-form" action="">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="confirm-reference-delete-title">Delete reference record?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">This action cannot be undone. Records that are still in use will be protected.</div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit">Delete</button></div>
        </form>
    </div></div>
</div>
<script <?= csp_script_nonce() ?>>
    document.getElementById('confirm-reference-delete').addEventListener('show.bs.modal', (event) => {
        document.getElementById('reference-delete-form').action = event.relatedTarget.getAttribute('data-delete-url');
    });
</script>
<?php endif; ?>
<?= $this->endSection(); ?>
