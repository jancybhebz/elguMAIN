<?php if (empty($embeddedModal)) { $this->extend('layouts/main'); $this->section('content'); } ?>
<?php $c = $citizen ?? []; $value = static fn ($key, $default = '') => old($key, $c[$key] ?? $default); ?>
<div class="modal fade app-form-modal" id="cimsCitizenFormModal" tabindex="-1" aria-labelledby="cimsCitizenFormTitle" aria-hidden="true" <?= empty($embeddedModal) || old('first_name') !== null ? 'data-open-on-load="true"' : ''; ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">CIMS · Citizens</div>
                    <h1 class="modal-title fs-5" id="cimsCitizenFormTitle"><?= esc($title); ?></h1>
                    <?php if ($citizen !== null) : ?><div class="small text-secondary">Citizen ID: <?= esc($citizen['cid']); ?></div><?php endif; ?>
                </div>
                <?php if (! empty($embeddedModal)): ?>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                <?php else: ?>
                    <a class="btn-close" href="<?= base_url('cims/citizens'); ?>" aria-label="Close"></a>
                <?php endif; ?>
            </div>
            <form id="cimsCitizenForm" method="post" enctype="multipart/form-data" action="<?= esc($action, 'attr'); ?>" class="needs-validation" novalidate>
                <div class="modal-body">
                    <?= csrf_field(); ?>
                    <?php if ($citizen !== null) : ?><input type="hidden" name="version" value="<?= esc($citizen['version'], 'attr'); ?>"><?php endif; ?>
                    <section class="app-modal-section">
                        <h2 class="app-modal-section__title">Personal information</h2>
                        <div class="row g-3">
                            <?php foreach (['first_name'=>'First name','middle_name'=>'Middle name','last_name'=>'Last name','suffix'=>'Suffix','preferred_name'=>'Preferred name'] as $field => $label) : ?>
                                <div class="col-12 col-md-6 col-xl-4">
                                    <label class="form-label" for="<?= esc($field, 'attr'); ?>"><?= esc($label); ?><?= in_array($field, ['first_name','last_name'], true) ? ' *' : ''; ?></label>
                                    <input class="form-control" id="<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" value="<?= esc($value($field), 'attr'); ?>" maxlength="100" <?= in_array($field, ['first_name','last_name'], true) ? 'required' : ''; ?>>
                                </div>
                            <?php endforeach; ?>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="birth_date">Birth date</label><input class="form-control" type="date" id="birth_date" name="birth_date" value="<?= esc($value('birth_date'), 'attr'); ?>" max="<?= date('Y-m-d'); ?>"></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="birth_place">Birthplace</label><input class="form-control" id="birth_place" name="birth_place" value="<?= esc($value('birth_place'), 'attr'); ?>" maxlength="180"></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="sex">Sex</label><select class="form-select" id="sex" name="sex"><option value="">Select</option><?php foreach (['Female','Male','Prefer not to say'] as $option) : ?><option <?= $value('sex') === $option ? 'selected' : ''; ?>><?= esc($option); ?></option><?php endforeach; ?></select></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="civil_status">Civil status</label><select class="form-select" id="civil_status" name="civil_status"><option value="">Select</option><?php foreach (['Single','Married','Widowed','Separated'] as $option) : ?><option <?= $value('civil_status') === $option ? 'selected' : ''; ?>><?= esc($option); ?></option><?php endforeach; ?></select></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="nationality">Nationality</label><input class="form-control" id="nationality" name="nationality" value="<?= esc($value('nationality', 'Filipino'), 'attr'); ?>" maxlength="80"></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="residency_status">Residency status</label><select class="form-select" id="residency_status" name="residency_status"><?php foreach (['permanent'=>'Permanent','temporary'=>'Temporary','non_resident'=>'Non-resident'] as $key=>$label) : ?><option value="<?= esc($key, 'attr'); ?>" <?= $value('residency_status', 'permanent') === $key ? 'selected' : ''; ?>><?= esc($label); ?></option><?php endforeach; ?></select></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="occupation">Occupation</label><input class="form-control" id="occupation" name="occupation" value="<?= esc($value('occupation'), 'attr'); ?>" maxlength="120"></div>
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="educational_attainment">Educational attainment</label><input class="form-control" id="educational_attainment" name="educational_attainment" value="<?= esc($value('educational_attainment'), 'attr'); ?>" maxlength="120"></div>
                        </div>
                    </section>
                    <section class="app-modal-section">
                        <h2 class="app-modal-section__title">Photo ID</h2>
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-4 col-xl-3">
                                <?php if (! empty($c['photo_id'])) : ?>
                                    <img class="img-thumbnail" style="width:140px;aspect-ratio:413/531;object-fit:cover" src="data:image/jpeg;base64,<?= base64_encode($c['photo_id']); ?>" alt="Current citizen photo">
                                <?php else : ?>
                                    <div class="border rounded bg-light text-secondary d-flex align-items-center justify-content-center" style="width:140px;aspect-ratio:413/531">No photo</div>
                                <?php endif; ?>
                            </div>
                            <div class="col-12 col-md-8 col-xl-9">
                                <label class="form-label" for="photo_id">Philippine passport-size portrait (JPEG or PNG, up to 5 MB)</label>
                                <input class="form-control" type="file" id="photo_id" name="photo_id" accept="image/jpeg,image/png">
                                <div class="form-text">Automatically center-cropped and resized to 35 × 45 mm (413 × 531 px at 300 dpi) when saved.</div>
                            </div>
                        </div>
                    </section>
                    <section class="app-modal-section">
                        <h2 class="app-modal-section__title">Contact</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-4"><label class="form-label" for="contact_type">Contact type</label><select class="form-select" id="contact_type" name="contact_type"><option value="phone">Phone</option><option value="email">Email</option></select></div>
                            <div class="col-12 col-md-8"><label class="form-label" for="contact_value">Phone or email</label><input class="form-control" id="contact_value" name="contact_value" value="<?= esc(old('contact_value'), 'attr'); ?>" maxlength="255" autocomplete="off"></div>
                        </div>
                    </section>
                    <section class="app-modal-section">
                        <h2 class="app-modal-section__title">Current address</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="barangay_id">Barangay</label><select class="form-select" id="barangay_id" name="barangay_id" required><option value="">Select barangay</option><?php foreach ($barangays as $barangay) : ?><option value="<?= esc($barangay['id'], 'attr'); ?>" <?= (string) $value('barangay_id', $c['barangay_id'] ?? '') === (string) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
                            <?php foreach (['purok'=>'Purok / sitio','street'=>'Street','house_no'=>'House / building number','building'=>'Building','landmark'=>'Subdivision / landmark','postal_code'=>'Postal code'] as $field=>$label) : ?><div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="<?= esc($field, 'attr'); ?>"><?= esc($label); ?></label><input class="form-control" id="<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" value="<?= esc($value($field), 'attr'); ?>" maxlength="180"></div><?php endforeach; ?>
                            <input type="hidden" name="municipality" value="Paete"><input type="hidden" name="province" value="Laguna">
                        </div>
                    </section>
                </div>
            </form>
            <div class="modal-footer">
                <?php if (! empty($embeddedModal)): ?>
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                <?php else: ?>
                    <a class="btn btn-outline-secondary" href="<?= base_url('cims/citizens'); ?>">Cancel</a>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit" form="cimsCitizenForm">
                    <i data-feather="save" aria-hidden="true"></i><span>Save citizen</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php if (empty($embeddedModal)) { $this->endSection(); } ?>
