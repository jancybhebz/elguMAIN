<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Document Review</div>
            <h1 class="app-header__title">Private supporting documents</h1>
            <p class="app-header__subtitle">Files remain outside the public web root. A clean scan is required before review and download.</p>
        </div>
    </header>

    <section class="app-card">
        <?php if ($documents === []) : ?>
            <div class="app-empty">No documents have been submitted.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Citizen</th>
                            <th>Type</th>
                            <th>File</th>
                            <th>Size</th>
                            <th>Scan</th>
                            <th>Review</th>
                            <th class="text-end actions-column">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $document) : ?>
                            <tr>
                                <td><a href="<?= base_url('cims/citizens/' . $document['citizen_id']); ?>"><?= esc($document['cid'] . ' · ' . $document['last_name'] . ', ' . $document['first_name']); ?></a></td>
                                <td><?= esc($document['document_type']); ?></td>
                                <td><?= esc($document['original_name']); ?></td>
                                <td><?= esc(number_format((int) $document['file_size'] / 1024)); ?> KB</td>
                                <td><span class="badge text-bg-light border"><?= esc($document['scan_status']); ?></span></td>
                                <td><span class="badge text-bg-light border"><?= esc($document['review_status']); ?></span></td>
                                <td class="text-end">
                                    <div class="app-table-actions">
                                        <?php if ($canScan && $document['scan_status'] === 'pending') : ?>
                                            <form method="post" action="<?= base_url('cims/documents/' . $document['id'] . '/scan'); ?>" class="d-inline-flex flex-wrap align-items-center gap-1">
                                                <?= csrf_field(); ?>
                                                <input class="form-control form-control-sm" name="scanner" placeholder="Approved scan tool" maxlength="100" required style="max-width:160px">
                                                <input type="hidden" name="result" value="clean">
                                                <label class="form-check d-flex align-items-center gap-1 mb-0 mx-1">
                                                    <input class="form-check-input" type="checkbox" name="clean_confirmed" value="1" required>
                                                    <span class="form-check-label small">Clean</span>
                                                </label>
                                                <button class="btn btn-sm btn-outline-success" type="submit"><i data-feather="shield" aria-hidden="true"></i><span>Record</span></button>
                                            </form>
                                            <form method="post" action="<?= base_url('cims/documents/' . $document['id'] . '/scan'); ?>">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="scanner" value="Rejected by authorized scan review">
                                                <input type="hidden" name="result" value="rejected">
                                                <button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject scan</span></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($canReview && $document['scan_status'] === 'clean' && $document['review_status'] === 'pending') : ?>
                                            <form method="post" action="<?= base_url('cims/documents/' . $document['id'] . '/approve'); ?>">
                                                <?= csrf_field(); ?>
                                                <button class="btn btn-sm btn-primary" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button>
                                            </form>
                                            <form method="post" action="<?= base_url('cims/documents/' . $document['id'] . '/reject'); ?>">
                                                <?= csrf_field(); ?>
                                                <button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($document['scan_status'] === 'clean' && $document['review_status'] === 'approved') : ?>
                                            <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/documents/' . $document['id'] . '/download'); ?>">
                                                <i data-feather="download" aria-hidden="true"></i><span>Download</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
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
