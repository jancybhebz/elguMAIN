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
                            <?php if (($citizen['record_source'] ?? '') === 'cbms') : ?>
                                <span class="badge text-bg-info">CBMS</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="citizen-profile__actions">
                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#citizenCardModal">
                        <i data-feather="credit-card" aria-hidden="true"></i><span>Print ID card</span>
                    </button>
                    <?php if ($canUpdate) : ?>
                        <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#citizenPhotoModal">
                            <i data-feather="camera" aria-hidden="true"></i><span>Update photo</span>
                        </button>
                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#cimsCitizenFormModal">
                            <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                        </button>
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
                                    <?php foreach (['Birth date'=>'birth_date','Sex'=>'sex','Civil status'=>'civil_status','Nationality'=>'nationality','Residency'=>'residency_status','Record source'=>'record_source','Occupation'=>'occupation','Education'=>'educational_attainment'] as $label => $key) : ?>
                                        <dt class="col-sm-4 text-secondary fw-normal"><?= esc($label); ?></dt><dd class="col-sm-8"><?= esc($citizen[$key] ?: '—'); ?></dd>
                                    <?php endforeach; ?>
                                </dl>
                            </section>
                            <section class="citizen-profile__section">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <h2 class="h5 mb-0">Current address</h2>
                                    <?php if ($canUpdate) : ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#citizenAddressModal">
                                            <i data-feather="map-pin" aria-hidden="true"></i><span>Edit address</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <p class="mb-0"><?= esc(implode(', ', array_filter([$citizen['house_no'], $citizen['street'], $citizen['purok'], $citizen['barangay_name'], $citizen['municipality'], $citizen['province']])) ?: 'No current address recorded'); ?></p>
                            </section>
                        </div>
                        <div class="col-12 col-xl-5">
                            <section class="citizen-profile__section">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <h2 class="h5 mb-0">Contact records</h2>
                                    <?php if ($canUpdate) : ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#citizenContactModal">
                                            <i data-feather="phone" aria-hidden="true"></i><span>Update contact</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <?php if ($citizen['contact_types'] === []) : ?><p class="text-secondary mb-0">No contact information recorded.</p><?php else : ?>
                                    <ul class="list-unstyled mb-0"><?php foreach ($citizen['contact_types'] as $contact) : ?><li class="py-1 d-flex flex-wrap align-items-center justify-content-between gap-2"><span><?= esc(ucfirst($contact['contact_type'])); ?><?= $contact['is_primary'] ? ' · Primary' : ''; ?><?= $contact['verified_at'] ? ' · Verified' : ' · Unverified'; ?><span class="ms-2 fw-semibold text-primary js-contact-value" data-contact-id="<?= (int) ($contact['id'] ?? 0); ?>"></span></span><?php if (! empty($contact['id'])) : ?><button class="btn btn-sm btn-outline-secondary js-reveal-contact" type="button" data-citizen-id="<?= (int) $citizen['id']; ?>" data-contact-id="<?= (int) $contact['id']; ?>">Reveal</button><?php endif; ?></li><?php endforeach; ?></ul>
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
                            <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Household</th><th>Relationship</th><th>Member since</th><th>Member until</th></tr></thead><tbody><?php foreach ($citizen['households'] as $membership) : ?><tr><td><a href="<?= base_url('cims/households?view=' . (int) $membership['id']); ?>"><?= esc($membership['household_no'] . ' · ' . $membership['reference_label']); ?></a></td><td><?= esc($membership['relationship_type']); ?></td><td><?= esc($membership['joined_at']); ?></td><td><?= esc($membership['left_at'] ?: 'Current'); ?></td></tr><?php endforeach; ?></tbody></table></div>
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
$cardSrcdoc = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data:; style-src \'unsafe-inline\'"><style>html,body{margin:0;padding:0;background:#f1f5f9}body{padding:16px;text-align:center}.card-preview-stage{display:inline-block;width:85.6mm;height:54mm;text-align:left;transform:scale(1.35);transform-origin:top center;margin-bottom:19mm;box-shadow:0 8px 24px rgba(15,23,42,0.12);border-radius:2.5mm}@media print{@page{margin:8mm}html,body{background:#fff;padding:0;text-align:left}.card-preview-stage{display:block;width:auto;height:auto;margin-bottom:0;transform:none;box-shadow:none}}</style></head><body><div class="card-preview-stage">' . $cardMarkup . '</div></body></html>';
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
<?php if ($canUpdate) : ?>
    <?= view('cims/citizen_form', ['embeddedModal' => true, 'title' => 'Edit Citizen', 'citizen' => $citizen, 'barangays' => $barangays ?? [], 'action' => base_url('cims/citizens/' . $citizen['id'])]); ?>

    <div class="modal fade app-form-modal" id="citizenContactModal" tabindex="-1" aria-labelledby="citizenContactModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/contacts'); ?>" class="modal-content">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <div><div class="app-eyebrow">CIMS · Citizen profile</div><h2 class="modal-title fs-5" id="citizenContactModalTitle">Update contact record</h2></div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="quick_contact_type">Contact type</label>
                        <select class="form-select" id="quick_contact_type" name="contact_type" required>
                            <option value="phone">Phone</option>
                            <option value="email">Email</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="quick_contact_value">Contact value</label>
                        <input class="form-control" id="quick_contact_value" name="contact_value" maxlength="160" autocomplete="off" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save contact</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade app-form-modal" id="citizenAddressModal" tabindex="-1" aria-labelledby="citizenAddressModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="post" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/address'); ?>" class="modal-content">
                <?= csrf_field(); ?>
                <input type="hidden" name="municipality" value="<?= esc($citizen['municipality'] ?? 'Paete', 'attr'); ?>">
                <input type="hidden" name="province" value="<?= esc($citizen['province'] ?? 'Laguna', 'attr'); ?>">
                <div class="modal-header">
                    <div><div class="app-eyebrow">CIMS · Citizen profile</div><h2 class="modal-title fs-5" id="citizenAddressModalTitle">Update current address</h2></div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="quick_barangay_id">Barangay</label>
                            <select class="form-select" id="quick_barangay_id" name="barangay_id">
                                <option value="">Select barangay</option>
                                <?php foreach (($barangays ?? []) as $barangay) : ?>
                                    <option value="<?= (int) $barangay['id']; ?>" <?= (string) ($citizen['barangay_id'] ?? '') === (string) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php foreach (['purok'=>'Purok / sitio','street'=>'Street','house_no'=>'House / building number','building'=>'Building','landmark'=>'Subdivision / landmark','postal_code'=>'Postal code'] as $field => $label) : ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="quick_<?= esc($field, 'attr'); ?>"><?= esc($label); ?></label>
                                <input class="form-control" id="quick_<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" value="<?= esc($citizen[$field] ?? '', 'attr'); ?>" maxlength="180">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save address</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade app-form-modal" id="citizenPhotoModal" tabindex="-1" aria-labelledby="citizenPhotoModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" enctype="multipart/form-data" action="<?= base_url('cims/citizens/' . $citizen['id'] . '/photo'); ?>" class="modal-content">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <div><div class="app-eyebrow">CIMS · Citizen profile</div><h2 class="modal-title fs-5" id="citizenPhotoModalTitle">Update photo ID</h2></div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="quick_photo_id">Philippine passport-size portrait (JPEG or PNG, max 5 MB)</label>
                        <input class="form-control" type="file" id="quick_photo_id" name="photo_id" accept="image/jpeg,image/png" required>
                        <div class="form-text">Automatically center-cropped and resized to 35 × 45 mm (413 × 531 px at 300 dpi) when saved.</div>
                    </div>
                    <div class="border rounded p-2 bg-light text-center">
                        <video id="citizenPhotoVideo" class="w-100 rounded d-none mb-2" style="max-height:220px" autoplay playsinline></video>
                        <canvas id="citizenPhotoCanvas" class="d-none"></canvas>
                        <div class="d-flex justify-content-center gap-2">
                            <button class="btn btn-sm btn-outline-secondary" type="button" id="startCitizenCamera">Use camera</button>
                            <button class="btn btn-sm btn-outline-primary d-none" type="button" id="captureCitizenCamera">Capture photo</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save photo</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const modalEl = document.getElementById('citizenCardModal');
    const frame = document.getElementById('citizen-card-frame');
    const resizeFrame = function () {
        if (!frame || !frame.contentDocument || !frame.contentDocument.body) return;
        const stage = frame.contentDocument.querySelector('.card-preview-stage');
        const rect = stage ? stage.getBoundingClientRect() : null;
        const contentHeight = rect && rect.height > 0 ? Math.ceil(rect.height) + 36 : (frame.contentDocument.documentElement.scrollHeight || frame.contentDocument.body.scrollHeight);
        if (contentHeight > 0) {
            frame.style.height = contentHeight + 'px';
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

    document.querySelectorAll('.js-reveal-contact').forEach(function (button) {
        button.addEventListener('click', async function () {
            const citizenId = button.dataset.citizenId;
            const contactId = button.dataset.contactId;
            const target = document.querySelector('.js-contact-value[data-contact-id="' + contactId + '"]');
            if (!citizenId || !contactId || !target) return;
            button.disabled = true;
            try {
                const res = await fetch('<?= base_url('cims/citizens'); ?>/' + encodeURIComponent(citizenId) + '/contacts/' + encodeURIComponent(contactId) + '/reveal', {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();
                if (!res.ok || !payload.success) throw new Error(payload.message || 'Unable to reveal contact.');
                target.textContent = payload.data.value;
                button.remove();
            } catch (err) {
                target.textContent = err.message || 'Unavailable';
                button.disabled = false;
            }
        });
    });

    const photoModalEl = document.getElementById('citizenPhotoModal');
    const videoEl = document.getElementById('citizenPhotoVideo');
    const canvasEl = document.getElementById('citizenPhotoCanvas');
    const startCamBtn = document.getElementById('startCitizenCamera');
    const captureCamBtn = document.getElementById('captureCitizenCamera');
    const fileInput = document.getElementById('quick_photo_id');
    let camStream = null;

    const stopCam = function () {
        if (camStream) {
            camStream.getTracks().forEach((t) => t.stop());
            camStream = null;
        }
        videoEl?.classList.add('d-none');
        captureCamBtn?.classList.add('d-none');
    };

    startCamBtn?.addEventListener('click', async function () {
        if (!navigator.mediaDevices?.getUserMedia || !videoEl) return;
        try {
            camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            videoEl.srcObject = camStream;
            videoEl.classList.remove('d-none');
            captureCamBtn?.classList.remove('d-none');
        } catch (err) {
            alert('Camera access unavailable.');
        }
    });

    captureCamBtn?.addEventListener('click', function () {
        if (!videoEl || !canvasEl || !fileInput) return;
        canvasEl.width = videoEl.videoWidth || 413;
        canvasEl.height = videoEl.videoHeight || 531;
        canvasEl.getContext('2d').drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);
        canvasEl.toBlob(function (blob) {
            if (!blob) return;
            const dt = new DataTransfer();
            dt.items.add(new File([blob], 'citizen-capture.jpg', { type: 'image/jpeg' }));
            fileInput.files = dt.files;
            stopCam();
        }, 'image/jpeg', 0.92);
    });

    photoModalEl?.addEventListener('hidden.bs.modal', stopCam);
})();
</script>
<?= $this->endSection(); ?>
