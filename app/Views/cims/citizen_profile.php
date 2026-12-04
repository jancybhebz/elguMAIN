<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$fullName = trim(implode(' ', array_filter([$citizen['first_name'], $citizen['middle_name'], $citizen['last_name'], $citizen['suffix']])));
$photoSrc = ! empty($citizen['photo_id']) ? 'data:image/jpeg;base64,' . base64_encode($citizen['photo_id']) : null;
$canSeeIdentityTab = $canAddIdentification || $canViewIdentification || $canManageQr;
$canSeeDocumentsTab = $canViewDocuments || $canUploadDocument;
$canSeeClassificationsTab = $canViewClassifications || $canClassify;
?>
<div class="app-page citizen-profile">
    <section class="app-card">
        <div class="app-card__body">
            <header class="citizen-profile__header border-0 pb-0">
                <div class="citizen-profile__identity">
                    <?php if ($photoSrc !== null) : ?>
                        <img class="citizen-profile__photo" src="<?= esc($photoSrc, 'attr'); ?>" alt="<?= esc($fullName, 'attr'); ?> photo">
                    <?php else : ?>
                        <div class="citizen-profile__photo citizen-profile__photo--empty" aria-label="No photo ID recorded">No photo</div>
                    <?php endif; ?>
                    <div class="citizen-profile__heading">
                        <div class="app-eyebrow">CIMS · Citizen profile</div>
                        <h1 class="h3 mb-2"><?= esc($fullName); ?></h1>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="citizen-profile__cid"><?= esc($citizen['cid']); ?></span>
                            <span class="badge text-bg-light border"><?= esc(ucfirst($citizen['verification_status'])); ?></span>
                            <span class="badge text-bg-light border"><?= esc(ucfirst($citizen['record_status'])); ?></span>
                        </div>
                    </div>
                </div>
                <div class="citizen-profile__actions">
                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#citizenCardModal">
                        <i data-feather="credit-card" aria-hidden="true"></i><span>Print ID card</span>
                    </button>
                    <?php if ($canUpdate) : ?>
                        <a class="btn btn-outline-primary" href="<?= base_url('cims/citizens/' . $citizen['id'] . '/edit'); ?>">
                            <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($canArchive) : ?>
                        <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/archive'); ?>" data-confirm="Archive this citizen record?">
                            <?= csrf_field(); ?>
                            <button class="btn btn-outline-danger" type="submit">
                                <i data-feather="archive" aria-hidden="true"></i><span>Archive</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </header>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header pb-0 border-bottom-0">
            <nav class="citizen-profile__tabs w-100 mt-0" aria-label="Citizen profile sections">
                <div class="nav nav-tabs flex-nowrap overflow-auto" role="tablist">
                    <button class="nav-link active" id="citizen-overview-tab" data-bs-toggle="tab" data-bs-target="#citizen-overview" type="button" role="tab" aria-controls="citizen-overview" aria-selected="true">Overview</button>
                    <button class="nav-link" id="citizen-household-tab" data-bs-toggle="tab" data-bs-target="#citizen-household" type="button" role="tab" aria-controls="citizen-household" aria-selected="false">Household</button>
                    <?php if ($canSeeIdentityTab) : ?><button class="nav-link" id="citizen-identity-tab" data-bs-toggle="tab" data-bs-target="#citizen-identity" type="button" role="tab" aria-controls="citizen-identity" aria-selected="false">Identity</button><?php endif; ?>
                    <?php if ($canSeeDocumentsTab) : ?><button class="nav-link" id="citizen-documents-tab" data-bs-toggle="tab" data-bs-target="#citizen-documents" type="button" role="tab" aria-controls="citizen-documents" aria-selected="false">Documents</button><?php endif; ?>
                    <?php if ($canSeeClassificationsTab) : ?><button class="nav-link" id="citizen-classifications-tab" data-bs-toggle="tab" data-bs-target="#citizen-classifications" type="button" role="tab" aria-controls="citizen-classifications" aria-selected="false">Classifications</button><?php endif; ?>
                    <button class="nav-link" id="citizen-history-tab" data-bs-toggle="tab" data-bs-target="#citizen-history" type="button" role="tab" aria-controls="citizen-history" aria-selected="false">History</button>
                </div>
            </nav>
        </div>

        <div class="app-card__body">
            <div class="tab-content citizen-profile__content pt-0">
                <section class="tab-pane fade show active" id="citizen-overview" role="tabpanel" aria-labelledby="citizen-overview-tab" tabindex="0">
                    <div class="row g-4">
                        <div class="col-12 col-xl-7">
                            <section class="citizen-profile__section">
                                <h2 class="h5">Personal information</h2>
                                <dl class="row mb-0 citizen-profile__details">
                                    <?php foreach (['Birth date'=>'birth_date','Sex'=>'sex','Civil status'=>'civil_status','Nationality'=>'nationality','Residency'=>'residency_status','Occupation'=>'occupation','Education'=>'educational_attainment'] as $label => $key) : ?>
                                        <dt class="col-sm-4 text-secondary fw-normal"><?= esc($label); ?></dt><dd class="col-sm-8"><?= esc($citizen[$key] ?: '—'); ?></dd>
                                    <?php endforeach; ?>
                                </dl>
                            </section>
                            <section class="citizen-profile__section">
                                <h2 class="h5">Current address</h2>
                                <p class="mb-0"><?= esc(implode(', ', array_filter([$citizen['house_no'], $citizen['street'], $citizen['purok'], $citizen['barangay_name'], $citizen['municipality'], $citizen['province']])) ?: 'No current address recorded'); ?></p>
                            </section>
                        </div>
                        <div class="col-12 col-xl-5">
                            <section class="citizen-profile__section">
                                <h2 class="h5">Contact records</h2>
                                <?php if ($citizen['contact_types'] === []) : ?><p class="text-secondary mb-0">No contact information recorded.</p><?php else : ?>
                                    <ul class="list-unstyled mb-0"><?php foreach ($citizen['contact_types'] as $contact) : ?><li class="py-1"><?= esc(ucfirst($contact['contact_type'])); ?><?= $contact['is_primary'] ? ' · Primary' : ''; ?><?= $contact['verified_at'] ? ' · Verified' : ' · Unverified'; ?></li><?php endforeach; ?></ul>
                                <?php endif; ?>
                            </section>
                            <section class="citizen-profile__section">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2"><div><h2 class="h5 mb-1">Identity verification</h2><p class="text-secondary mb-0">Current status: <?= esc($citizen['verification_status']); ?></p></div></div>
                                <?php if ($citizen['verification_status'] !== 'verified') : ?>
                                    <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/verification-request'); ?>" class="row g-2 mt-2">
                                        <?= csrf_field(); ?>
                                        <div class="col"><label class="visually-hidden" for="verification-remarks">Verification note</label><input class="form-control" id="verification-remarks" name="remarks" maxlength="500" placeholder="Verification note"></div>
                                        <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i data-feather="check-circle" aria-hidden="true"></i><span>Submit for review</span></button></div>
                                    </form>
                                <?php endif; ?>
                            </section>
                        </div>
                    </div>
                </section>

                <section class="tab-pane fade" id="citizen-household" role="tabpanel" aria-labelledby="citizen-household-tab" tabindex="0">
                    <section class="citizen-profile__section">
                        <h2 class="h5">Household history</h2>
                        <?php if ($citizen['households'] === []) : ?><p class="text-secondary mb-0">No household membership recorded.</p><?php else : ?>
                            <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Household</th><th>Relationship</th><th>Member since</th><th>Member until</th></tr></thead><tbody><?php foreach ($citizen['households'] as $membership) : ?><tr><td><a href="<?= base_url('cims/households/' . $membership['id']); ?>"><?= esc($membership['household_no'] . ' · ' . $membership['reference_label']); ?></a></td><td><?= esc($membership['relationship_type']); ?></td><td><?= esc($membership['joined_at']); ?></td><td><?= esc($membership['left_at'] ?: 'Current'); ?></td></tr><?php endforeach; ?></tbody></table></div>
                        <?php endif; ?>
                    </section>
                    <?php if ($canViewRelationships) : ?>
                        <section class="citizen-profile__section">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <h2 class="h5 mb-0">Family relationships</h2>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/citizens/' . $citizen['id'] . '/relationships'); ?>">
                                    <i data-feather="users" aria-hidden="true"></i><span>Manage relationships</span>
                                </a>
                            </div>
                        </section>
                    <?php endif; ?>
                </section>

                <?php if ($canSeeIdentityTab) : ?>
                    <section class="tab-pane fade" id="citizen-identity" role="tabpanel" aria-labelledby="citizen-identity-tab" tabindex="0">
                        <?php if ($canAddIdentification || $canViewIdentification) : ?>
                            <section class="citizen-profile__section">
                                <h2 class="h5">Identification references</h2>
                                <?php if ($canAddIdentification) : ?>
                                    <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/identifications'); ?>" class="row g-2 align-items-end">
                                        <?= csrf_field(); ?>
                                        <div class="col-12 col-md-4"><label class="form-label" for="id_type">Reference type</label><select class="form-select" id="id_type" name="id_type"><option value="government_id_reference">Government ID reference</option><option value="passport_reference">Passport reference</option><option value="birth_certificate_reference">Birth certificate reference</option><option value="other_reference">Other approved reference</option></select></div>
                                        <div class="col-12 col-md-5"><label class="form-label" for="identifier">Reference value</label><input class="form-control" id="identifier" name="identifier" maxlength="120" autocomplete="off" required></div>
                                        <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Store reference</span></button></div>
                                    </form>
                                <?php endif; ?>
                                <?php if ($identifications !== []) : ?><ul class="list-unstyled mt-3 mb-0"><?php foreach ($identifications as $identifier) : ?><li class="border-bottom py-2"><?= esc(str_replace('_', ' ', $identifier['id_type'])); ?> · <?= esc($identifier['verification_status']); ?> · Stored <?= esc($identifier['created_at']); ?></li><?php endforeach; ?></ul><?php elseif ($canViewIdentification) : ?><p class="text-secondary mt-3 mb-0">No identification references are recorded.</p><?php endif; ?>
                            </section>
                        <?php endif; ?>
                        <?php if ($canManageQr) : ?>
                            <section class="citizen-profile__section">
                                <h2 class="h5">CIMS QR card</h2>
                                <?php if ($qrCredential !== null) : ?>
                                    <p class="text-secondary">Issued <?= esc($qrCredential['issued_at']); ?><?= $qrCredential['expires_at'] ? ' · Expires ' . esc($qrCredential['expires_at']) : ''; ?></p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/qr/' . $qrCredential['id'] . '/card'); ?>"><i data-feather="download" aria-hidden="true"></i><span>Download card PDF</span></a>
                                        <form method="post" action="<?= base_url('cims/qr/' . $qrCredential['id'] . '/revoke'); ?>" data-confirm="Revoke this QR credential?"><?= csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="slash" aria-hidden="true"></i><span>Revoke</span></button></form>
                                    </div>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/qr'); ?>" class="row g-2 align-items-end mt-2">
                                    <?= csrf_field(); ?>
                                    <div class="col-12 col-sm-6"><label class="form-label" for="valid_days">Validity in days, blank for no expiry</label><input class="form-control" type="number" min="1" max="1825" id="valid_days" name="valid_days"></div>
                                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i data-feather="refresh-cw" aria-hidden="true"></i><span>Issue or reissue</span></button></div>
                                </form>
                                <p class="small text-secondary mt-2 mb-0">Municipal CIMS credential; not a PhilSys National ID or substitute for government-issued identification.</p>
                            </section>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if ($canSeeDocumentsTab) : ?>
                    <section class="tab-pane fade" id="citizen-documents" role="tabpanel" aria-labelledby="citizen-documents-tab" tabindex="0">
                        <?php if ($canViewDocuments) : ?>
                            <section class="citizen-profile__section">
                                <h2 class="h5">Supporting documents</h2>
                                <?php if ($documents === []) : ?><p class="text-secondary mb-0">No supporting documents.</p><?php else : ?>
                                    <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Type</th><th>File</th><th>Scan</th><th>Review</th><th class="text-end">Action</th></tr></thead><tbody><?php foreach ($documents as $document) : ?><tr><td><?= esc($document['document_type']); ?></td><td><?= esc($document['original_name']); ?></td><td><?= esc($document['scan_status']); ?></td><td><?= esc($document['review_status']); ?></td><td class="text-end"><?php if ($document['scan_status'] === 'clean' && $document['review_status'] === 'approved') : ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/documents/' . $document['id'] . '/download'); ?>"><i data-feather="download" aria-hidden="true"></i><span>Download</span></a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                        <?php if ($canUploadDocument) : ?>
                            <section class="citizen-profile__section">
                                <h2 class="h5">Upload supporting document</h2>
                                <form method="post" enctype="multipart/form-data" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/documents'); ?>" class="row g-3 align-items-end">
                                    <?= csrf_field(); ?>
                                    <div class="col-12 col-md-5"><label class="form-label" for="document_type">Document type</label><select class="form-select" id="document_type" name="document_type" required><option value="birth_certificate">Birth certificate</option><option value="residency_evidence">Residency evidence</option><option value="government_id_reference">Government ID reference</option><option value="senior_evidence">Senior citizen evidence</option><option value="pwd_evidence">PWD evidence</option><option value="solo_parent_evidence">Solo parent evidence</option><option value="authorization">Authorization</option><option value="other">Other</option></select></div>
                                    <div class="col-12 col-md-5"><label class="form-label" for="document">PDF, JPEG, or PNG</label><input class="form-control" type="file" id="document" name="document" accept="application/pdf,image/jpeg,image/png" required></div>
                                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i data-feather="upload" aria-hidden="true"></i><span>Upload to private review queue</span></button></div>
                                </form>
                            </section>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if ($canSeeClassificationsTab) : ?>
                    <section class="tab-pane fade" id="citizen-classifications" role="tabpanel" aria-labelledby="citizen-classifications-tab" tabindex="0">
                        <section class="citizen-profile__section">
                            <h2 class="h5">Classifications</h2>
                            <?php if ($citizen['classifications'] === []) : ?><p class="text-secondary mb-0">No classification assigned.</p><?php else : ?>
                                <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Group</th><th>Classification</th><th>Status</th></tr></thead><tbody><?php foreach ($citizen['classifications'] as $classification) : ?><tr><td><?= esc($classification['group_name']); ?></td><td><?= esc($classification['classification_name']); ?></td><td><?= esc($classification['verification_status']); ?></td></tr><?php endforeach; ?></tbody></table></div>
                            <?php endif; ?>
                            <?php if ($canClassify && $classifications !== []) : ?>
                                <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/classifications'); ?>" class="row g-2 align-items-end mt-2">
                                    <?= csrf_field(); ?>
                                    <div class="col-12 col-md-8"><label class="form-label" for="classification_id">Classification</label><select class="form-select" id="classification_id" name="classification_id" required><option value="">Select classification</option><?php foreach ($classifications as $classification) : ?><option value="<?= esc($classification['id'], 'attr'); ?>"><?= esc($classification['group_name'] . ' · ' . $classification['name']); ?></option><?php endforeach; ?></select></div>
                                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i data-feather="plus" aria-hidden="true"></i><span>Assign</span></button></div>
                                </form>
                            <?php endif; ?>
                        </section>
                    </section>
                <?php endif; ?>

                <section class="tab-pane fade" id="citizen-history" role="tabpanel" aria-labelledby="citizen-history-tab" tabindex="0">
                    <section class="citizen-profile__section">
                        <h2 class="h5">Record history</h2>
                        <?php if ($citizen['history'] === []) : ?><p class="text-secondary mb-0">No changes have been logged.</p><?php else : ?>
                            <ul class="list-unstyled mb-0"><?php foreach ($citizen['history'] as $event) : ?><li class="border-bottom py-2"><span class="d-block"><?= esc(str_replace('.', ' · ', $event['action'])); ?></span><small class="text-secondary"><?= esc($event['created_at']); ?></small></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                    </section>
                </section>
            </div>
        </div>
    </section>
</div>

<?php
$cardMarkup = view('cims/citizen_card', [
    'citizen' => $citizen,
    'qrCredential' => $qrCredential ?? null,
    'systemName' => $SystemPreferences['application_name'] ?? 'Municipal Government',
]);
$cardSrcdoc = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data:; style-src \'unsafe-inline\'"><style>body{margin:0;padding:16px;background:#f8fafc;display:flex;justify-content:center;align-items:flex-start}@media print{@page{margin:8mm}body{padding:0;background:#fff;display:block}}</style></head><body>' . $cardMarkup . '</body></html>';
?>
<div class="modal fade" id="citizenCardModal" tabindex="-1" aria-labelledby="citizenCardModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="citizenCardModalTitle">Citizen ID card</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <iframe id="citizen-card-frame" title="Citizen ID card preview" class="w-100 border-0" style="min-height: 260px;" srcdoc="<?= esc($cardSrcdoc, 'attr'); ?>"></iframe>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-primary" type="button" id="printCitizenIdCard">
                    <i data-feather="printer" aria-hidden="true"></i><span>Print citizen ID</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const modalEl = document.getElementById('citizenCardModal');
    const frame = document.getElementById('citizen-card-frame');
    const resizeFrame = function () {
        if (!frame || !frame.contentDocument || !frame.contentDocument.body) return;
        const height = frame.contentDocument.documentElement.scrollHeight || frame.contentDocument.body.scrollHeight;
        if (height > 0) {
            frame.style.height = (height + 8) + 'px';
        }
    };
    frame?.addEventListener('load', resizeFrame);
    modalEl?.addEventListener('shown.bs.modal', resizeFrame);
    document.getElementById('printCitizenIdCard')?.addEventListener('click', function () {
        if (frame?.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
            return;
        }
        window.print();
    });
})();
</script>
<?= $this->endSection(); ?>
