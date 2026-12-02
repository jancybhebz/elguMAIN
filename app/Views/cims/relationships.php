<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Family Registry</div>
            <h1 class="app-header__title">Citizen relationships</h1>
            <p class="app-header__subtitle"><?= esc($citizen['cid'] . ' · ' . $citizen['last_name'] . ', ' . $citizen['first_name']); ?></p>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/citizens/' . $citizen['id']); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i><span>Back to profile</span>
            </a>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Record a relationship</h2></div>
        <div class="app-card__body">
            <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/relationships'); ?>" class="row g-2 align-items-end">
                <?= csrf_field(); ?>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="related_citizen_id">Related citizen</label>
                    <select class="form-select" id="related_citizen_id" name="related_citizen_id" required>
                        <option value="">Select a citizen</option>
                        <?php foreach ($citizens as $person) : ?>
                            <?php if ((int) $person['id'] !== (int) $citizen['id']) : ?>
                                <option value="<?= esc($person['id'], 'attr'); ?>"><?= esc($person['cid'] . ' · ' . $person['last_name'] . ', ' . $person['first_name']); ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="relationship_type">Relationship of selected person</label>
                    <select class="form-select" id="relationship_type" name="relationship_type">
                        <option value="parent">Parent</option><option value="child">Child</option><option value="spouse">Spouse</option><option value="sibling">Sibling</option><option value="guardian">Guardian</option><option value="dependent">Dependent</option><option value="other">Other</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="evidence_document_id">Approved evidence</label>
                    <select class="form-select" id="evidence_document_id" name="evidence_document_id">
                        <option value="">No evidence attached</option>
                        <?php foreach ($documents as $document) : ?>
                            <?php if ($document['scan_status'] === 'clean' && $document['review_status'] === 'approved') : ?>
                                <option value="<?= esc($document['id'], 'attr'); ?>"><?= esc($document['document_type'] . ' · ' . $document['original_name']); ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary" type="submit"><i data-feather="plus" aria-hidden="true"></i><span>Add relationship</span></button>
                </div>
            </form>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Relationship history</h2></div>
        <?php if ($relationships === []) : ?>
            <div class="app-empty">No relationship records.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Related person</th><th>Relationship</th><th>Evidence status</th><th>Effective dates</th></tr></thead>
                    <tbody>
                        <?php foreach ($relationships as $relationship) : ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($relationship['related_cid'] . ' · ' . $relationship['related_last_name'] . ', ' . $relationship['related_first_name']); ?></td>
                                <td><?= esc($relationship['relationship_type']); ?></td>
                                <td><span class="badge text-bg-light border"><?= esc($relationship['verification_status']); ?></span></td>
                                <td><?= esc($relationship['effective_from'] . ' – ' . ($relationship['effective_to'] ?: 'Current')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection(); ?>
